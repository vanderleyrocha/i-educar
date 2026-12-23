<?php

use App\Models\LegacyRegistration;
use iEducar\Modules\EvaluationRules\Actions\ResolveRegistrationStatus;
use iEducar\Modules\EvaluationRules\Actions\ResolveStudentSituation;
use iEducar\Modules\EvaluationRules\Data\StudentSituation;
use iEducar\Modules\EvaluationRules\Enums\ProgressionType;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

uses(UnitBaseTest::class);

/**
 * Entradas das regras, no lugar do banco e da regra de avaliação. As duas
 * classes abaixo usam as mesmas.
 */
trait EntradasDaSituacao
{
    public function __construct(private array $entradas) {}

    public function hasRegraAvaliacaoMediaRecuperacao()
    {
        return $this->entradas['temMediaRecuperacao'];
    }

    public function getRegraAvaliacaoTipoNota()
    {
        return $this->entradas['tipoNota'];
    }

    public function getRegraAvaliacaoTipoProgressao()
    {
        return $this->entradas['tipoProgressao'];
    }

    public function getRegraAvaliacaoAprovarPelaFrequenciaAposExame()
    {
        return $this->entradas['aprovaPelaFrequencia'];
    }

    public function getSituacaoAluno()
    {
        return $this->entradas['situacaoAluno'];
    }

    public function getOption($key)
    {
        return ['aprovado' => $this->entradas['situacaoMatricula'] ?? null, 'matricula' => 0, 'usuario' => 1][$key];
    }

    protected function reloadComponentes() {}

    protected function _updateMatricula($matricula, $usuario, $promover)
    {
        return ['nova' => $promover];
    }
}

/**
 * Oráculo: a decisão de situação como era antes da extração. Código copiado
 * literalmente do branch 2.12; não altere.
 */
class BoletimSituacaoOraculo
{
    use EntradasDaSituacao;

    /**
     * @return stdClass
     */
    public function getSituacaoNotaFalta($flagSituacaoNota, $flagSituacaoFalta)
    {
        $situacao = $this->montaObjetoSituacao();

        $situacao = $this->processaSituacaoDaNota($flagSituacaoNota, $situacao);

        $situacao = $this->processaSituacaoFalta($flagSituacaoFalta, $flagSituacaoNota, $situacao);

        return $this->verificaSituacao($situacao);
    }

    /**
     * @return stdClass
     */
    private function montaObjetoSituacao()
    {
        $situacao = new stdClass;
        $situacao->situacao = App_Model_MatriculaSituacao::EM_ANDAMENTO;
        $situacao->aprovado = true;
        $situacao->andamento = false;
        $situacao->recuperacao = false;
        $situacao->aprovadoComDependencia = false;
        $situacao->retidoFalta = false;

        return $situacao;
    }

    /**
     * @return stdClass
     */
    private function verificaSituacao($situacao)
    {
        // seta situacao geral
        if ($situacao->andamento === true &&
            $situacao->recuperacao === true
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::EM_EXAME;

            return $situacao;
        }

        if ($situacao->andamento === false &&
            $situacao->aprovado === false
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::REPROVADO;

            return $situacao;
        }

        if ($situacao->andamento === false &&
            $situacao->retidoFalta === true
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::REPROVADO_POR_FALTAS;

            return $situacao;
        }

        if ($situacao->andamento === false &&
            $situacao->aprovado === true &&
            $situacao->recuperacao === true
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::APROVADO_APOS_EXAME;

            return $situacao;
        }

        if ($situacao->andamento === false &&
            $situacao->aprovado === true &&
            $situacao->aprovadoComDependencia === true
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::APROVADO_COM_DEPENDENCIA;

            return $situacao;
        }

        if ($situacao->andamento === false &&
            $situacao->aprovado === true
        ) {
            $situacao->situacao = App_Model_MatriculaSituacao::APROVADO;

            return $situacao;
        }

        return $situacao;
    }

    /**
     * @return stdClass
     */
    private function processaSituacaoDaNota($flagSituacaoNota, $situacao)
    {
        if ($flagSituacaoNota === App_Model_MatriculaSituacao::EM_ANDAMENTO) {
            $situacao->aprovado = false;
            $situacao->andamento = true;

            return $situacao;
        }

        if ($flagSituacaoNota === App_Model_MatriculaSituacao::APROVADO_APOS_EXAME) {
            $situacao->andamento = false;
            $situacao->recuperacao = true;

            return $situacao;
        }

        if ($flagSituacaoNota === App_Model_MatriculaSituacao::APROVADO_COM_DEPENDENCIA) {
            $situacao->aprovadoComDependencia = true;

            return $situacao;
        }

        if ($flagSituacaoNota === App_Model_MatriculaSituacao::EM_EXAME) {
            $situacao->aprovado = false;
            $situacao->andamento = true;
            $situacao->recuperacao = true;

            return $situacao;
        }

        if ($flagSituacaoNota === App_Model_MatriculaSituacao::REPROVADO) {
            $situacao->aprovado = false;

            return $situacao;
        }

        return $situacao;
    }

    /**
     * @return stdClass
     */
    private function processaSituacaoFalta($flagSituacaoFalta, $flagSituacaoNota, $situacao)
    {
        if ($flagSituacaoFalta === App_Model_MatriculaSituacao::EM_ANDAMENTO) {
            $situacao->aprovado = false;
            $situacao->andamento = true;

            return $situacao;
        }

        if ($flagSituacaoFalta === App_Model_MatriculaSituacao::REPROVADO) {
            $situacao->retidoFalta = true;
            $andamento = false;

            // Permite o lançamento de nota de exame final, mesmo que o aluno
            // esteja retido por falta, apenas quando a regra de avaliação possuir
            // uma média para recuperação (exame final).

            if ($this->hasRegraAvaliacaoMediaRecuperacao()) {
                if ($this->getRegraAvaliacaoTipoNota() != RegraAvaliacao_Model_Nota_TipoValor::NENHUM) {

                    // Mesmo se reprovado por falta, só da a situação final após o lançamento de todas as notas
                    $situacoesFinais = App_Model_MatriculaSituacao::getSituacoesFinais();

                    $andamento = in_array($flagSituacaoNota, $situacoesFinais, true) === false;
                }

                if ($flagSituacaoNota === App_Model_MatriculaSituacao::EM_EXAME) {
                    $andamento = true;
                }
            }

            $situacao->andamento = $andamento;

            return $situacao;
        }

        if ($flagSituacaoFalta === App_Model_MatriculaSituacao::APROVADO) {
            $situacao->retidoFalta = false;

            return $situacao;
        }

        $situacao->andamento = true;

        return $situacao;
    }

    public function promover($novaSituacaoMatricula = null)
    {
        // Essa função é necessária para promoção pois precisamos considerar a
        // situação de todas as disciplinas e não só da que está sendo lançada
        $this->reloadComponentes();
        $tipoProgressao = $this->getRegraAvaliacaoTipoProgressao();

        $situacaoMatricula = $this->getOption('aprovado');
        $situacaoBoletim = $this->getSituacaoAluno();
        $exceptionMsg = '';
        $matriculaId = $this->getOption('matricula');

        $legacyRegistration = LegacyRegistration::query()->find($matriculaId);
        if ($legacyRegistration instanceof LegacyRegistration && $legacyRegistration->isLockedToChangeStatus() === true) {
            return true;
        }

        if ($situacaoMatricula == App_Model_MatriculaSituacao::TRANSFERIDO) {
            $novaSituacaoMatricula = App_Model_MatriculaSituacao::TRANSFERIDO;
        } else {
            if ($situacaoBoletim->andamento) {
                $novaSituacaoMatricula = App_Model_MatriculaSituacao::EM_ANDAMENTO;
            } else {
                switch ($tipoProgressao) {
                    case RegraAvaliacao_Model_TipoProgressao::CONTINUADA:
                        $novaSituacaoMatricula = App_Model_MatriculaSituacao::APROVADO;
                        break;
                    case RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_MEDIA_PRESENCA:
                        if ($situacaoBoletim->aprovado && !$situacaoBoletim->retidoFalta && $situacaoBoletim->aprovadoComDependencia) {
                            $novaSituacaoMatricula = App_Model_MatriculaSituacao::APROVADO_COM_DEPENDENCIA;
                        } else {
                            if ($situacaoBoletim->aprovado && !$situacaoBoletim->retidoFalta) {
                                $novaSituacaoMatricula = App_Model_MatriculaSituacao::APROVADO;
                            } else {
                                if ($situacaoBoletim->retidoFalta) {
                                    if (!$situacaoBoletim->aprovado) {
                                        $novaSituacaoMatricula = App_Model_MatriculaSituacao::REPROVADO;
                                    } else {
                                        $novaSituacaoMatricula = App_Model_MatriculaSituacao::REPROVADO_POR_FALTAS;
                                    }
                                } else {
                                    $novaSituacaoMatricula = $this->getRegraAvaliacaoAprovarPelaFrequenciaAposExame() ? App_Model_MatriculaSituacao::APROVADO : App_Model_MatriculaSituacao::REPROVADO;
                                }
                            }
                        }
                        break;

                    case RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_SOMENTE_MEDIA || RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_MANUAL || RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_MANUAL_CICLO:
                        if ($situacaoBoletim->aprovado && $situacaoBoletim->aprovadoComDependencia && !$situacaoBoletim->retidoFalta) {
                            $novaSituacaoMatricula = App_Model_MatriculaSituacao::APROVADO_COM_DEPENDENCIA;
                        } else {
                            if ($situacaoBoletim->retidoFalta) {
                                if (!$situacaoBoletim->aprovado) {
                                    $novaSituacaoMatricula = App_Model_MatriculaSituacao::REPROVADO;
                                } else {
                                    $novaSituacaoMatricula = App_Model_MatriculaSituacao::REPROVADO_POR_FALTAS;
                                }
                            } else {
                                if (!$situacaoBoletim->aprovado) {
                                    $novaSituacaoMatricula = $this->getRegraAvaliacaoAprovarPelaFrequenciaAposExame() ? App_Model_MatriculaSituacao::APROVADO : App_Model_MatriculaSituacao::REPROVADO;
                                } else {
                                    $novaSituacaoMatricula = App_Model_MatriculaSituacao::APROVADO;
                                }
                            }
                        }

                        break;

                    case is_null($novaSituacaoMatricula):
                        $tipoProgressaoInstance = RegraAvaliacao_Model_TipoProgressao::getInstance();
                        $exceptionMsg = sprintf(
                            'Para atualizar a matrícula em uma regra %s é '
                            . 'necessário passar o valor do argumento "$novaSituacaoMatricula".',
                            $tipoProgressaoInstance->getValue($tipoProgressao)
                        );
                        break;
                }
            }
        }

        if ($novaSituacaoMatricula == $situacaoMatricula) {
            $exceptionMsg = "Matrícula ({$this->getOption('matricula')}) não precisou ser promovida, " .
                "pois a nova situação continua a mesma da anterior ($novaSituacaoMatricula)";
        }

        if ($exceptionMsg) {
            throw new CoreExt_Service_Exception($exceptionMsg);
        }

        return $this->_updateMatricula($matriculaId, $this->getOption('usuario'), $novaSituacaoMatricula);
    }
}

/**
 * O Boletim de verdade, que agora delega para as Actions.
 */
class BoletimSituacaoAtual extends Avaliacao_Service_Boletim
{
    use EntradasDaSituacao;
}

/** Todas as situações, mais as que o legado não reconhece. */
const SITUACOES_DE_ENTRADA = [null, 0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, '1', '2', '3', '7'];

/**
 * @return array{0: mixed, 1: mixed} resultado do oráculo e o atual
 */
function compararSituacao(array $entradas, callable $chamada): array
{
    return array_map(function (string $classe) use ($entradas, $chamada) {
        try {
            return $chamada(new $classe($entradas));
        } catch (Throwable $erro) {
            return $erro::class . ': ' . $erro->getMessage();
        }
    }, [BoletimSituacaoOraculo::class, BoletimSituacaoAtual::class]);
}

test('junta notas e faltas como o legado em todas as entradas possíveis', function () {
    $diferencas = [];
    $casos = 0;

    foreach (SITUACOES_DE_ENTRADA as $nota) {
        foreach (SITUACOES_DE_ENTRADA as $falta) {
            foreach ([true, false] as $temMediaRecuperacao) {
                foreach ([null, 0, 1, 2, 3, '0', '1'] as $tipoNota) {
                    $casos++;
                    [$esperado, $obtido] = compararSituacao(
                        compact('temMediaRecuperacao', 'tipoNota'),
                        fn ($boletim) => (array) $boletim->getSituacaoNotaFalta($nota, $falta),
                    );

                    if ($esperado !== $obtido) {
                        $diferencas[] = compact('nota', 'falta', 'temMediaRecuperacao', 'tipoNota', 'esperado', 'obtido');
                    }
                }
            }
        }
    }

    expect(array_slice($diferencas, 0, 3))->toBe([])
        ->and($casos)->toBe(21 * 21 * 2 * 7);
});

test('decide a situação da matrícula como o legado em todas as entradas possíveis', function () {
    $diferencas = [];
    $casos = 0;

    // 0 é regra sem tipo e 6 é tipo desconhecido; os dois têm tratamento no legado.
    foreach ([0, 1, 2, 3, 4, 5, 6] as $tipoProgressao) {
        for ($bits = 0; $bits < 32; $bits++) {
            $situacaoAluno = (object) [
                'aprovado' => (bool) ($bits & 1),
                'andamento' => (bool) ($bits & 2),
                'recuperacao' => (bool) ($bits & 4),
                'aprovadoComDependencia' => (bool) ($bits & 8),
                'retidoFalta' => (bool) ($bits & 16),
            ];

            foreach ([true, false] as $aprovaPelaFrequencia) {
                foreach ([1, 2, 3, 4, 12, 14] as $situacaoMatricula) {
                    foreach ([null, 2] as $argumento) {
                        $casos++;
                        [$esperado, $obtido] = compararSituacao(
                            compact('tipoProgressao', 'situacaoAluno', 'aprovaPelaFrequencia', 'situacaoMatricula'),
                            fn ($boletim) => $boletim->promover($argumento),
                        );

                        if ($esperado !== $obtido) {
                            $diferencas[] = compact('tipoProgressao', 'situacaoAluno', 'aprovaPelaFrequencia', 'situacaoMatricula', 'argumento', 'esperado', 'obtido');
                        }
                    }
                }
            }
        }
    }

    expect(array_slice($diferencas, 0, 3))->toEqual([])
        ->and($casos)->toBe(7 * 32 * 2 * 6 * 2);
});

test('os enums têm os mesmos valores do legado', function () {
    $legado = (new ReflectionClass(App_Model_MatriculaSituacao::class))->getConstants();
    $finais = array_filter(StudentStatus::cases(), fn (StudentStatus $status) => $status->isFinal());

    expect(array_column(StudentStatus::cases(), 'value'))->toEqualCanonicalizing(array_values($legado))
        ->and(array_column($finais, 'value'))->toEqualCanonicalizing(App_Model_MatriculaSituacao::getSituacoesFinais());

    foreach (ProgressionType::cases() as $tipo) {
        expect($tipo->label())->toBe(RegraAvaliacao_Model_TipoProgressao::getInstance()->getValue($tipo->value));
    }
});

test('resume notas e faltas na situação do aluno', function (?StudentStatus $nota, ?StudentStatus $falta, bool $temExame, StudentStatus $esperado) {
    $situacao = (new ResolveStudentSituation)($nota, $falta, hasExamAverage: $temExame, usesScore: true);

    expect($situacao->status())->toBe($esperado);
})->with([
    'aprovado nas duas' => [StudentStatus::Approved, StudentStatus::Approved, true, StudentStatus::Approved],
    'reprovado na média' => [StudentStatus::Failed, StudentStatus::Approved, true, StudentStatus::Failed],
    'só faltou demais' => [StudentStatus::Approved, StudentStatus::Failed, true, StudentStatus::FailedByAbsence],
    'média e falta: vale a média' => [StudentStatus::Failed, StudentStatus::Failed, true, StudentStatus::Failed],
    'retido por falta, exame pendente' => [StudentStatus::InExam, StudentStatus::Failed, true, StudentStatus::InExam],
    'retido por falta, notas pendentes, com exame' => [StudentStatus::Ongoing, StudentStatus::Failed, true, StudentStatus::Ongoing],
    'retido por falta, notas pendentes, sem exame' => [StudentStatus::Ongoing, StudentStatus::Failed, false, StudentStatus::Failed],
    'passou no exame' => [StudentStatus::ApprovedAfterExam, StudentStatus::Approved, true, StudentStatus::ApprovedAfterExam],
    'com dependência' => [StudentStatus::ApprovedWithDependency, StudentStatus::Approved, true, StudentStatus::ApprovedWithDependency],
    'faltas ainda não lançadas' => [StudentStatus::Approved, null, true, StudentStatus::Ongoing],
]);

test('decide a situação da matrícula', function (ProgressionType $tipo, StudentSituation $situacao, bool $pelaFrequencia, StudentStatus $esperado) {
    expect((new ResolveRegistrationStatus)($tipo, $situacao, $pelaFrequencia))->toBe($esperado);
})->with([
    'em andamento não muda' => [ProgressionType::Continued, new StudentSituation(ongoing: true), false, StudentStatus::Ongoing],
    'continuada sempre aprova' => [ProgressionType::Continued, new StudentSituation(approved: false, failedByAbsence: true), false, StudentStatus::Approved],
    'reprovado na média' => [ProgressionType::AverageOnly, new StudentSituation(approved: false), false, StudentStatus::Failed],
    'aprovado pela frequência após o exame' => [ProgressionType::AverageOnly, new StudentSituation(approved: false), true, StudentStatus::Approved],
    'a frequência não salva quem faltou' => [ProgressionType::AverageAndAttendance, new StudentSituation(approved: false, failedByAbsence: true), true, StudentStatus::Failed],
    'reprovado por faltas' => [ProgressionType::Manual, new StudentSituation(failedByAbsence: true), false, StudentStatus::FailedByAbsence],
    'com dependência' => [ProgressionType::ManualCycle, new StudentSituation(approvedWithDependency: true), false, StudentStatus::ApprovedWithDependency],
]);
