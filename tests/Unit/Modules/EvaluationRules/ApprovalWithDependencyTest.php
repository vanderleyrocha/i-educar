<?php

use App\Models\LegacyInstitution;
use iEducar\Modules\EvaluationRules\Actions\AllowApprovalWithDependency;
use iEducar\Modules\EvaluationRules\Actions\ResolveOverallScoreStatus;
use iEducar\Modules\EvaluationRules\Data\DisciplineScoreStatus;
use iEducar\Modules\EvaluationRules\Data\ScoreCoverage;
use iEducar\Modules\EvaluationRules\Data\ScoreRule;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

uses(UnitBaseTest::class);

/**
 * Entradas da decisão, no lugar do banco.
 */
trait CenarioDaDependencia
{
    public function __construct(private array $cenario) {}

    public function getSituacaoNotas($calcularSituacaoAluno = false)
    {
        return (object) ['situacao' => $this->cenario['situacaoNotas']];
    }

    public function getSituacaoFaltas($ignorarSeriesCiclo = false)
    {
        return (object) ['situacao' => App_Model_MatriculaSituacao::APROVADO];
    }

    public function getOption($key)
    {
        return ['matriculaData' => ['ref_ref_cod_serie' => 1, 'dependencia' => $this->cenario['dependencia']]][$key];
    }

    protected function serieConcluinte($serieId): bool
    {
        return $this->cenario['concluinte'];
    }

    protected function _loadMedias()
    {
        return $this;
    }

    public function getMediasComponentes()
    {
        return array_map(
            fn ($situacao) => [new Avaliacao_Model_NotaComponenteMedia(['situacao' => $situacao])],
            $this->cenario['situacoes'],
        );
    }

    public function codigoDisciplinasAglutinadas()
    {
        return $this->cenario['aglutinadas'];
    }

    public function getRegraAvaliacaoQtdDisciplinasDependencia()
    {
        return $this->cenario['limite'];
    }

    public function hasRegraAvaliacaoMediaRecuperacao()
    {
        return true;
    }

    public function getRegraAvaliacaoTipoNota()
    {
        return RegraAvaliacao_Model_Nota_TipoValor::NUMERICA;
    }
}

/**
 * Oráculo: a decisão como era antes da extração, copiada do branch 2.12. A
 * única mudança é que a série vem do cenário. Não altere.
 */
class BoletimDependenciaOraculo extends Avaliacao_Service_Boletim
{
    use CenarioDaDependencia;

    public function getSituacaoAluno()
    {
        $situacaoNotas = $this->getSituacaoNotas(true);
        $situacaoFaltas = $this->getSituacaoFaltas();

        if ($this->allowsApproveWithDependence($situacaoNotas->situacao)) {
            $situacaoNotas->situacao = App_Model_MatriculaSituacao::APROVADO_COM_DEPENDENCIA;
        }

        $situacao = $this->getSituacaoNotaFalta($situacaoNotas->situacao, $situacaoFaltas->situacao);
        $situacao->nota = $situacaoNotas;
        $situacao->falta = $situacaoFaltas;

        return $situacao;
    }

    private function allowsApproveWithDependence($newRegistrationStatus)
    {
        $matricula = $this->getOption('matriculaData');
        $serie = (object) ['concluinte' => $this->serieConcluinte($matricula['ref_ref_cod_serie']) ? 2 : 1];
        $instituicao = app(LegacyInstitution::class);

        $concluding = ($serie->concluinte == 2);
        $reprovesConcluding = $instituicao->reprova_dependencia_ano_concluinte;

        if ($concluding && $reprovesConcluding) {
            return false;
        }

        if ($matricula['dependencia']) {
            return false;
        }

        if ($newRegistrationStatus != App_Model_MatriculaSituacao::REPROVADO) {
            return false;
        }

        $disciplineAverages = $this->_loadMedias()->getMediasComponentes();
        $qtdDisciplinasDependencia = $this->getRegraAvaliacaoQtdDisciplinasDependencia();

        if ($qtdDisciplinasDependencia === 0) {
            return false;
        }

        $amountReproved = 0;
        foreach ($disciplineAverages as $disciplineId => $disciplineAverage) {
            $disciplineAverage = $disciplineAverage[0];

            if (!$this->exibeSituacao($disciplineId)) {
                continue;
            }

            if ($disciplineAverage->situacao == App_Model_MatriculaSituacao::REPROVADO) {
                $amountReproved++;
            }
        }

        return $amountReproved <= $qtdDisciplinasDependencia;
    }
}

/**
 * O Boletim de verdade, que agora delega para AllowApprovalWithDependency.
 */
class BoletimDependenciaAtual extends Avaliacao_Service_Boletim
{
    use CenarioDaDependencia;
}

test('aprova com dependência nos mesmos casos do legado', function () {
    $diferencas = [];
    $aprovadosComDependencia = $casos = 0;

    // Chave é o componente; 1 e 2 podem ser aglutinados
    $situacoesPorComponente = [[], [1 => 1], [1 => 2], [1 => 2, 2 => 2], [1 => 2, 2 => 2, 3 => 2], [1 => 1, 2 => 2, 3 => 2], [1 => 7, 2 => 7], [1 => null, 2 => 2]];

    foreach ([true, false, null] as $reprovaConcluinte) {
        app()->instance(LegacyInstitution::class, (new LegacyInstitution)->forceFill(['reprova_dependencia_ano_concluinte' => $reprovaConcluinte]));

        foreach ([0, 1, 2, 3, 7, 8, '2'] as $situacaoNotas) {
            foreach ([true, false, null] as $dependencia) {
                foreach ([true, false] as $concluinte) {
                    foreach ([0, 1, 2, 5] as $limite) {
                        foreach ([[], ['1', '2']] as $aglutinadas) {
                            foreach ($situacoesPorComponente as $situacoes) {
                                $casos++;
                                $cenario = compact('situacaoNotas', 'dependencia', 'concluinte', 'limite', 'aglutinadas', 'situacoes');
                                [$esperado, $obtido] = array_map(
                                    fn (string $classe) => var_export((new $classe($cenario))->getSituacaoAluno(), true),
                                    [BoletimDependenciaOraculo::class, BoletimDependenciaAtual::class],
                                );

                                $aprovadosComDependencia += (int) str_contains($esperado, "'aprovadoComDependencia' => true");

                                if ($esperado !== $obtido) {
                                    $diferencas[] = $cenario + compact('reprovaConcluinte', 'esperado', 'obtido');
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    expect(array_slice($diferencas, 0, 2))->toBe([])
        ->and($casos)->toBe(3 * 7 * 3 * 2 * 4 * 2 * 8)
        ->and($aprovadosComDependencia)->toBeGreaterThan(100);
});

test('aprovação com dependência', function (array $mudanca, bool $esperado) {
    $entradas = $mudanca + [
        'scoreStatus' => StudentStatus::Failed,
        'countFailedDisciplines' => fn () => 2,
        'maximumDependencies' => 2,
        'isDependency' => false,
        'isFinalGrade' => false,
        'failsInFinalGrade' => true,
    ];

    expect((new AllowApprovalWithDependency)(...$entradas))->toBe($esperado);
})->with([
    'reprovado dentro do limite' => [[], true],
    'acima do limite' => [['countFailedDisciplines' => fn () => 3], false],
    'a regra não permite dependência' => [['maximumDependencies' => 0], false],
    'não está reprovado' => [['scoreStatus' => StudentStatus::InExam], false],
    'a matrícula já é de dependência' => [['isDependency' => true], false],
    'série concluinte' => [['isFinalGrade' => true], false],
    'série concluinte, mas a instituição permite' => [['isFinalGrade' => true, 'failsInFinalGrade' => false], true],
]);

/**
 * Registra um comportamento do legado que parece erro: as duas regras juntas
 * se anulam. Se a decisão for corrigir, este teste muda junto.
 */
test('quem reprova por excesso de disciplinas em exame passa com dependência', function () {
    $emExame = new DisciplineScoreStatus(StudentStatus::InExam, 4.0, reachedExam: true);
    $situacao = (new ResolveOverallScoreStatus)(
        new ScoreRule(average: 6, examAverage: 5, hasExamFormula: true, examsToFail: 3),
        new ScoreCoverage(3, 3, 3, 3, null, false),
        [$emExame, $emExame, $emExame],
    );

    expect($situacao)->toBe(StudentStatus::Failed)
        ->and((new AllowApprovalWithDependency)($situacao, countFailedDisciplines: fn () => 0, maximumDependencies: 2, isDependency: false, isFinalGrade: false, failsInFinalGrade: false))->toBeTrue();
});

test('só conta as disciplinas reprovadas quando o resto permite', function () {
    $contagem = fn () => throw new LogicException('Não deveria contar.');

    expect((new AllowApprovalWithDependency)(StudentStatus::Failed, $contagem, 2, isDependency: true, isFinalGrade: false, failsInFinalGrade: false))->toBeFalse()
        ->and((new AllowApprovalWithDependency)(StudentStatus::Approved, $contagem, 2, isDependency: false, isFinalGrade: false, failsInFinalGrade: false))->toBeFalse();
});
