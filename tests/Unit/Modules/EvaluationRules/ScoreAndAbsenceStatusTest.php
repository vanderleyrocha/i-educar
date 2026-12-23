<?php

use iEducar\Modules\EvaluationRules\Actions\ResolveAbsenceStatus;
use iEducar\Modules\EvaluationRules\Actions\ResolveOverallScoreStatus;
use iEducar\Modules\EvaluationRules\Actions\ResolveScoreStatus;
use iEducar\Modules\EvaluationRules\Data\DisciplineScoreStatus;
use iEducar\Modules\EvaluationRules\Data\ScoreCoverage;
use iEducar\Modules\EvaluationRules\Data\ScoreEntry;
use iEducar\Modules\EvaluationRules\Data\ScoreRule;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;
use Random\Engine\Mt19937;
use Random\Randomizer;

uses(UnitBaseTest::class);

/**
 * Dados do cenário no lugar do banco. O oráculo e o Boletim atual usam os
 * mesmos, então só a regra é comparada.
 */
trait CenarioDoBoletim
{
    public function __construct(private array $cenario) {}

    public function getRegraAvaliacao()
    {
        return new class($this->cenario['regra'])
        {
            public function __construct(private array $dados) {}

            public function get(string $atributo)
            {
                return $this->dados[$atributo] ?? null;
            }

            public function __get(string $atributo)
            {
                return $this->get($atributo);
            }

            public function __isset(string $atributo): bool
            {
                return isset($this->dados[$atributo]);
            }
        };
    }

    public function getOption($key)
    {
        return $this->cenario['opcoes'][$key] ?? null;
    }

    protected function _loadMedias()
    {
        return $this;
    }

    public function getMediasComponentes()
    {
        return $this->cenario['medias'];
    }

    public function getMediaGeral()
    {
        return $this->cenario['mediaGeral'];
    }

    public function getComponentes()
    {
        return $this->cenario['componentes'];
    }

    public function getQtdComponentes($ignorarDispensasParciais = false, $disciplinasNaoReprovativas = [])
    {
        return $this->cenario['qtdComponentes'] - count($disciplinasNaoReprovativas);
    }

    public function preverNotaRecuperacao($id)
    {
        return $this->cenario['previsao'][$id];
    }

    protected function componentesDaMatricula($matriculaId)
    {
        return $this->cenario['componentesMatricula'];
    }

    protected function disciplinaDispensadaDaTurma($turmaId)
    {
        return $this->cenario['dispensada'];
    }

    protected function contaNotasDoComponente($matriculaId, $id)
    {
        return $this->cenario['quantidadeNotas'][$id];
    }

    protected function getLastStage($enrollmentId, $classroomId, $disciplineId)
    {
        return $this->cenario['ultimaEtapa'][(int) $disciplineId];
    }

    protected function _loadFalta($loadCyclicRegimeData = false)
    {
        return $this;
    }

    public function getFaltasGerais()
    {
        return $this->cenario['faltasGerais'];
    }

    public function getFaltasGeraisCiclo()
    {
        return array_values($this->cenario['faltasGerais']);
    }

    public function getFaltasComponentes()
    {
        return $this->cenario['faltasComponentes'];
    }

    public function getFaltasComponentesCiclo()
    {
        return $this->comChaveDoCiclo($this->cenario['faltasComponentes']);
    }

    protected function getComponentesRegimeCiclico($matricula)
    {
        return $this->comChaveDoCiclo($this->cenario['componentes']);
    }

    protected function matriculaDaFalta($faltaAlunoId)
    {
        return 99;
    }

    protected function getCargaHoraria($registration, $ignorarSeriesCiclo)
    {
        return $this->cenario['cargaHoraria'];
    }

    protected function getDiasLetivos($registration, $ignorarSeriesCiclo)
    {
        return 200;
    }

    protected function getHoraFalta(array $registration, int $disciplineId)
    {
        return $this->cenario['horaFalta'];
    }

    private function comChaveDoCiclo(array $itens): array
    {
        return array_combine(array_map(fn ($id) => $id . '||99', array_keys($itens)), $itens);
    }
}

/**
 * Oráculo: getSituacaoNotas() e getSituacaoFaltas() como eram antes da
 * extração, copiadas do branch 2.12. A única mudança é que as consultas
 * estáticas ao banco passam pelos métodos do cenário. Não altere.
 */
class BoletimNotasFaltasOraculo extends Avaliacao_Service_Boletim
{
    use CenarioDoBoletim;

    /**
     * Prioridade da situação da matrícula, usado para definir a situação
     * das notas e faltas.
     *
     * @var array
     */
    protected $_situacaoPrioridade = [
        App_Model_MatriculaSituacao::EM_ANDAMENTO => 1,
        App_Model_MatriculaSituacao::EM_EXAME => 2,
        App_Model_MatriculaSituacao::REPROVADO => 3,
        App_Model_MatriculaSituacao::APROVADO_APOS_EXAME => 4,
        App_Model_MatriculaSituacao::APROVADO => 5,
    ];

    /**
     * Verifica se uma determinada situação tem prioridade sobre a outra.
     *
     * @param int $item1
     * @param int $item2
     * @return bool
     */
    protected function _situacaoPrioritaria($item1, $item2)
    {
        return $this->_situacaoPrioridade[$item1] <= $this->_situacaoPrioridade[$item2];
    }

    public function getSituacaoNotas($calcularSituacaoAluno = false)
    {
        $situacao = new stdClass;
        $situacao->situacao = 0;
        $situacao->componentesCurriculares = [];

        $infosMatricula = $this->getOption('matriculaData');
        $matriculaId = $infosMatricula['cod_matricula'];

        // Carrega as médias pois este método pode ser chamado após a chamada a saveNotas()
        $mediasComponentes = $this->_loadMedias()->getMediasComponentes();

        // Mantém apenas lançamentos para componentes da matrícula
        $componentesMatricula = $this->componentesDaMatricula($matriculaId);
        $mediasComponentes = array_intersect_key($mediasComponentes, $componentesMatricula);

        $componentes = null;
        if (!$calcularSituacaoAluno) {
            $componentes = $this->getComponentes();
            $calculaComponenteAgrupado = !empty(array_intersect_key(array_flip($this->codigoDisciplinasAglutinadas()), $componentes));
            if (!$calculaComponenteAgrupado) {
                $mediasComponentes = array_intersect_key($mediasComponentes, $componentes);
            }
        }

        $disciplinaDispensadaTurma = $this->disciplinaDispensadaDaTurma($this->getOption('ref_cod_turma'));
        $disciplinasNaoReprovativas = array_filter($componentesMatricula, function ($componente) {
            return $componente->desconsidera_para_progressao;
        });
        $disciplinasNaoReprovativas = array_map(function ($disciplina) {
            return $disciplina->id;
        }, $disciplinasNaoReprovativas);

        // A situação é "aprovado" por padrão
        $situacaoGeral = App_Model_MatriculaSituacao::APROVADO;

        if ($this->getRegraAvaliacaoTipoNota() == RegraAvaliacao_Model_Nota_TipoValor::NENHUM) {
            $situacao->situacao = App_Model_MatriculaSituacao::APROVADO;

            return $situacao;
        }

        if ($this->getRegraAvaliacaoNotaGeralPorEtapa() == '1') {
            $mediaGeral = $this->getMediaGeral();

            if ($this->getRegraAvaliacaoTipoNota() == RegraAvaliacao_Model_Nota_TipoValor::NUMERICA) {
                $media = $mediaGeral->mediaArredondada;
            } else {
                $media = $mediaGeral->media;
            }

            $etapa = $mediaGeral->etapa;

            if ($etapa == $this->getOption('etapas') && $media < $this->getRegraAvaliacaoMedia() && $this->hasRegraAvaliacaoFormulaRecuperacao()) {
                $situacaoGeral = App_Model_MatriculaSituacao::EM_EXAME;
            } elseif ($etapa == $this->getOption('etapas') && $media < $this->getRegraAvaliacaoMedia()) {
                $situacaoGeral = App_Model_MatriculaSituacao::REPROVADO;
            } elseif ($etapa == 'Rc' && $media < $this->getRegraAvaliacaoMediaRecuperacao()) {
                $situacaoGeral = $this->getRegraAvaliacaoAprovarPelaFrequenciaAposExame() ? App_Model_MatriculaSituacao::APROVADO_APOS_EXAME : App_Model_MatriculaSituacao::REPROVADO;
            } elseif ($etapa == 'Rc' && $media >= $this->getRegraAvaliacaoMediaRecuperacao() && $this->hasRegraAvaliacaoFormulaRecuperacao()) {
                $situacaoGeral = App_Model_MatriculaSituacao::APROVADO_APOS_EXAME;
            } elseif ($etapa < $this->getOption('etapas') && $etapa != 'Rc') {
                $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
            } else {
                $situacaoGeral = App_Model_MatriculaSituacao::APROVADO;
            }

            foreach ($mediasComponentes as $id => $mediaComponente) {
                $situacao->componentesCurriculares[$id] = new stdClass;
                $situacao->componentesCurriculares[$id]->situacao = $situacaoGeral;
            }

            $situacao->situacao = $situacaoGeral;

            return $situacao;
        }

        if (is_numeric($disciplinaDispensadaTurma)) {
            if (is_array($componentes)) {
                unset($componentes[$disciplinaDispensadaTurma]);
            }

            unset($mediasComponentes[$disciplinaDispensadaTurma]);
        }

        $mediasComponenentesTotal = $mediasComponentes;

        foreach ($disciplinasNaoReprovativas as $d) {
            unset($mediasComponenentesTotal[$d]);
        }

        $totalComponentes = $this->getQtdComponentes($calcularSituacaoAluno, $disciplinasNaoReprovativas);

        if (empty($mediasComponenentesTotal) && count($componentesMatricula)) {
            $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
        }

        if (!$calcularSituacaoAluno) {
            // Se não tiver nenhuma média ou a quantidade for diferente dos componentes
            // curriculares da matrícula, ainda está em andamento
            if ((count($mediasComponentes) == 0 || count($mediasComponentes) != count($componentes))
                && $this->getRegraAvaliacaoDefinirComponentePorEtapa() != '1') {
                $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
            }
        } elseif ($calcularSituacaoAluno && count($mediasComponenentesTotal) < $totalComponentes) {
            $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
        }

        if ((count($mediasComponentes) == 0 || count($mediasComponenentesTotal) < $totalComponentes)
            && $this->getRegraAvaliacaoDefinirComponentePorEtapa() == '1') {
            $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
        }

        $qtdComponenteReprovado = 0;
        $qtdComponentes = 0;
        $somaMedias = 0;
        $media = 0;
        $turmaId = $this->getOption('ref_cod_turma');
        $codigosAglutinados = $this->codigoDisciplinasAglutinadas();
        $componentesEmExame = 0;

        foreach ($mediasComponentes as $id => $mediaComponente) {
            $mediaComponente = $mediaComponente[0];
            $etapa = $mediaComponente->etapa;
            $qtdComponentes++;
            $media = $this->valorMediaSituacao($mediaComponente);
            $somaMedias += $media;

            $lastStage = $this->getLastStage($matriculaId, $turmaId, $id);

            if (empty($situacao->componentesCurriculares[$id])) {
                $situacao->componentesCurriculares[$id] = new stdClass;
            }

            if ($this->getRegraAvaliacaoTipoProgressao() == RegraAvaliacao_Model_TipoProgressao::CONTINUADA) {
                $getCountNotaCC = [['cc' => $this->contaNotasDoComponente($matriculaId, $id)]];

                if ($getCountNotaCC[0]['cc'] == 0) {
                    $etapa = 0;
                }

                if ($etapa < $lastStage && (string) $etapa != 'Rc') {
                    $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::EM_ANDAMENTO;
                    $situacaoGeral = App_Model_MatriculaSituacao::EM_ANDAMENTO;
                } else {
                    $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::APROVADO;
                    $situacaoGeral = App_Model_MatriculaSituacao::APROVADO;
                }

                continue;
            }

            $situacaoAtualComponente = $mediaComponente->situacao;
            $permiteSituacaoEmExame = true;

            if ($situacaoAtualComponente == App_Model_MatriculaSituacao::REPROVADO ||
                $situacaoAtualComponente == App_Model_MatriculaSituacao::APROVADO) {
                $permiteSituacaoEmExame = false;
            }

            if ($etapa == $lastStage && $media < $this->getRegraAvaliacaoMedia() && $this->hasRegraAvaliacaoFormulaRecuperacao() && $permiteSituacaoEmExame) {
                // lets make some changes here >:)
                $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::EM_EXAME;
                $componentesEmExame++;

                if ($this->hasRegraAvaliacaoReprovacaoAutomatica()) {
                    $previsaoRecuperacao = $this->preverNotaRecuperacao($id);
                    if (is_numeric($previsaoRecuperacao) && ($previsaoRecuperacao == '+' . $this->getRegraAvaliacaoNotaMaximaExameFinal())) {
                        $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::REPROVADO;
                        if ($this->exibeSituacao($id)) {
                            $qtdComponenteReprovado++;
                        }
                    }
                }
            } elseif ($etapa == $lastStage && $media < $this->getRegraAvaliacaoMedia()) {
                if ($this->exibeSituacao($id)) {
                    $qtdComponenteReprovado++;
                }
                $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::REPROVADO;
            } elseif ((string) $etapa == 'Rc' && $media < $this->getRegraAvaliacaoMediaRecuperacao()) {
                if ($this->exibeSituacao($id)) {
                    $qtdComponenteReprovado++;
                }
                $situacao->componentesCurriculares[$id]->situacao = $this->getRegraAvaliacaoAprovarPelaFrequenciaAposExame() ? App_Model_MatriculaSituacao::APROVADO_APOS_EXAME : App_Model_MatriculaSituacao::REPROVADO;
            } elseif (
                (string) $etapa == 'Rc' &&
                $media >= $this->getRegraAvaliacaoMediaRecuperacao()
                && $this->hasRegraAvaliacaoFormulaRecuperacao()
            ) {
                $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::APROVADO_APOS_EXAME;
            } elseif ($etapa < $lastStage && (string) $etapa != 'Rc' && !in_array($id, $disciplinasNaoReprovativas)) {
                $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::EM_ANDAMENTO;
            } else {
                $situacao->componentesCurriculares[$id]->situacao = App_Model_MatriculaSituacao::APROVADO;
            }

            if (in_array($id, $disciplinasNaoReprovativas) && $situacao->componentesCurriculares[$id]->situacao == App_Model_MatriculaSituacao::REPROVADO) {
                continue;
            }

            if ($this->_situacaoPrioritaria(
                $situacao->componentesCurriculares[$id]->situacao,
                $situacaoGeral
            )) {
                $situacaoGeral = $situacao->componentesCurriculares[$id]->situacao;
            }
        }

        // Copia situação da primeira disciplina para o restante
        foreach ($codigosAglutinados as $id) {
            $situacao->componentesCurriculares[$id]->situacao = $situacao->componentesCurriculares[$codigosAglutinados[0]]->situacao;
        }

        if ($situacaoGeral == App_Model_MatriculaSituacao::REPROVADO
            && $this->hasRegraAvaliacaoAprovaMediaDisciplina()
            && ($somaMedias / $qtdComponentes) >= $this->getRegraAvaliacaoMediaRecuperacao()) {
            $situacaoGeral = App_Model_MatriculaSituacao::APROVADO;
        }

        if (
            $this->hasReprovarAutomaticamenteAposDependencias() &&
            $componentesEmExame >= $this->getQtdeReprovarAutomaticamenteAposDependencias()
        ) {
            $situacaoGeral = App_Model_MatriculaSituacao::REPROVADO;
        }

        // Situação geral
        $situacao->situacao = $situacaoGeral;

        return $situacao;
    }

    public function getSituacaoFaltas($ignorarSeriesCiclo = false)
    {
        $presenca = new stdClass;
        $presenca->totalFaltas = 0;
        $presenca->horasFaltas = 0;
        $presenca->porcentagemFalta = 0;
        $presenca->porcentagemPresenca = 0;
        $presenca->porcentagemPresencaRegra = $this->getRegraAvaliacaoPorcentagemPresenca();

        $presenca->tipoFalta = $this->getRegraAvaliacaoTipoPresenca();
        $presenca->cargaHoraria = $this->getCargaHoraria($this->getOption('matricula'), $ignorarSeriesCiclo);
        $presenca->diasLetivos = $this->getDiasLetivos($this->getOption('matricula'), $ignorarSeriesCiclo);

        $presenca->cursoHoraFalta = $this->getOption('cursoHoraFalta');
        $presenca->componentesCurriculares = [];
        $presenca->situacao = App_Model_MatriculaSituacao::EM_ANDAMENTO;

        $etapa = 0;
        $faltasComponentes = [];

        $enrollmentData = $this->getOption('matriculaData');
        $enrollmentId = $enrollmentData['cod_matricula'];
        $classroomId = $this->getOption('ref_cod_turma');

        $componentes = $this->getComponentes();

        $disciplinaDispensadaTurma = $this->disciplinaDispensadaDaTurma($classroomId);

        if (is_numeric($disciplinaDispensadaTurma)) {
            unset($componentes[$disciplinaDispensadaTurma]);
        }

        // Carrega faltas lançadas (persistidas)
        // O parametro true força o carregamento de faltas do regime ciclico (faltas de todas as series do curso), caso a regra de avaliaçao tenha essa configuraçao
        $this->_loadFalta(($this->isCyclicRegime() && !$ignorarSeriesCiclo));

        $tipoFaltaGeral = $presenca->tipoFalta == RegraAvaliacao_Model_TipoPresenca::GERAL;
        $tipoFaltaPorComponente = $presenca->tipoFalta == RegraAvaliacao_Model_TipoPresenca::POR_COMPONENTE;

        if ($tipoFaltaGeral) {
            $faltas = $this->getFaltasGerais();
            if (($this->isCyclicRegime() && !$ignorarSeriesCiclo)) {
                $faltas = $this->getFaltasGeraisCiclo();
            }

            if (count($faltas) == 0) {
                $total = 0;
                $etapa = 0;
            } else {
                $total = array_sum(CoreExt_Entity::entityFilterAttr($faltas, 'id', 'quantidade'));
                $etapa = array_pop($faltas)->etapa;
            }
        } elseif ($tipoFaltaPorComponente) {
            $faltas = $this->getFaltasComponentes();

            if (($this->isCyclicRegime() && !$ignorarSeriesCiclo)) {
                $faltas = $this->getFaltasComponentesCiclo();
                $componentes = $this->getComponentesRegimeCiclico($enrollmentId);
            }

            $faltas = array_intersect_key($faltas, $componentes);
            $total = 0;
            $etapasComponentes = [];
            $faltasComponentes = [];

            $disciplinasNaoReprovativas = array_filter($componentes, static function ($componente) {
                return $componente->desconsidera_para_progressao;
            });
            $disciplinasNaoReprovativas = array_map(static function ($disciplina) {
                return $disciplina->id;
            }, $disciplinasNaoReprovativas);

            $totalHorasFaltaComponentes = 0;
            foreach ($faltas as $key => $falta) {
                // Total de faltas do componente
                $componenteTotal = array_sum(CoreExt_Entity::entityFilterAttr(
                    $falta,
                    'id',
                    'quantidade'
                ));

                // Pega o id de ComponenteCurricular_Model_Componente da última etapa do array
                $componenteEtapa = array_pop($falta);

                $id = $componenteEtapa->get('componenteCurricular');
                if (($this->isCyclicRegime() && !$ignorarSeriesCiclo)) {
                    $studentAbsence = (object) ['matricula_id' => $this->matriculaDaFalta($componenteEtapa->get('faltaAluno'))];
                    $id = $componenteEtapa->get('componenteCurricular') . '||' . $studentAbsence->matricula_id;
                }

                $etapa = $componenteEtapa->etapa;

                // Usa stdClass como interface de acesso
                $faltasComponentes[$id] = new stdClass;
                $faltasComponentes[$id]->situacao = App_Model_MatriculaSituacao::EM_ANDAMENTO;
                $faltasComponentes[$id]->horasFaltas = null;
                $faltasComponentes[$id]->porcentagemFalta = null;
                $faltasComponentes[$id]->porcentagemPresenca = null;
                $faltasComponentes[$id]->total = $componenteTotal;

                $componenteHoraFalta = $this->getHoraFalta($enrollmentData, (int) $id);

                // Calcula a quantidade de horas/faltas no componente
                $quantidadeHoraFaltaDoComponente = $this->_calculateHoraFalta($componenteTotal, $componenteHoraFalta);

                $faltasComponentes[$id]->horasFaltas = $quantidadeHoraFaltaDoComponente;

                // Calcula a porcentagem de falta no componente
                $faltasComponentes[$id]->porcentagemFalta =
                    $this->_calculatePorcentagem(
                        $componentes[$id]->cargaHoraria,
                        $faltasComponentes[$id]->horasFaltas,
                        false
                    );

                // Calcula a porcentagem de presença no componente
                $faltasComponentes[$id]->porcentagemPresenca =
                    100 - $faltasComponentes[$id]->porcentagemFalta;

                // Na última etapa seta situação presença como aprovado ou reprovado.
                $lastStage = $this->getLastStage($enrollmentId, $classroomId, $id);
                if ($etapa == $lastStage || $etapa == 'Rc') {
                    $aprovado = ($faltasComponentes[$id]->porcentagemPresenca >= $this->getRegraAvaliacaoPorcentagemPresenca());
                    $faltasComponentes[$id]->situacao = $aprovado ? App_Model_MatriculaSituacao::APROVADO :
                        App_Model_MatriculaSituacao::REPROVADO;
                    // Se etapa = quantidade de etapas dessa disciplina, vamos assumir que é a última etapa
                    // já que essa variável só tem o intuito de dizer que todas etapas da disciplina estão lançadas
                    $etapasComponentes[$this->getOption('etapas')] = $this->getOption('etapas');
                } elseif (in_array($id, $disciplinasNaoReprovativas)) {
                    /**
                     * Seta última etapa para componentes não reprovativos
                     * para que o aluno possa progredir mesmo sem todos os lançamentos
                     */
                    $etapasComponentes[$this->getOption('etapas')] = $this->getOption('etapas');
                } else {
                    $etapasComponentes[$etapa] = $etapa;
                }

                // Sempre que a regra de avaliação ter o checkbox desconsiderar
                // lançamento de frequência marcado irá aprovar independente
                // da frequência real

                if ($this->getRegraAvaliacaoDesconsiderarLancamentoFrequencia()) {
                    $faltasComponentes[$id]->situacao = App_Model_MatriculaSituacao::APROVADO;
                }

                if (!in_array($id, $disciplinasNaoReprovativas)) {
                    // Adiciona a quantidade de falta do componente ao total geral de faltas
                    $total += $componenteTotal;

                    // Faz somas de todas as horas faltas por compomente
                    $totalHorasFaltaComponentes += $quantidadeHoraFaltaDoComponente;
                }
            }

            $faltasComponentesTotal = $faltasComponentes;
            $componentesTotal = $componentes;

            foreach ($disciplinasNaoReprovativas as $d) {
                unset($faltasComponentesTotal[$d]);
                unset($componentesTotal[$d]);
            }

            if (count($faltasComponentes) == 0 ||
                count($faltasComponentesTotal) != count($componentesTotal)) {
                $etapa = 1;
            } else {
                $etapa = min($etapasComponentes);
            }
        } // fim if por_componente

        $presenca->totalFaltas = $total;

        if ($tipoFaltaGeral) {
            // Quando é tipoFaltaGeral a carga horária é do curso
            $presenca->horasFaltas = $this->_calculateHoraFalta($total, $presenca->cursoHoraFalta);
            $presenca->porcentagemFalta = $this->_calculatePorcentagem(
                $presenca->diasLetivos,
                $presenca->totalFaltas,
                false
            );
        }

        if ($tipoFaltaPorComponente) {
            // Quando é $tipoFaltaPorComponente a carga horária é a soma da quantidade de horas faltas dos componentes reprovativos $totalHorasFaltaComponentes
            $presenca->horasFaltas = $totalHorasFaltaComponentes;
            $presenca->porcentagemFalta = $this->_calculatePorcentagem(
                $presenca->cargaHoraria,
                $totalHorasFaltaComponentes,
                false
            );
        }

        $presenca->porcentagemPresenca = 100 - $presenca->porcentagemFalta;
        $presenca->componentesCurriculares = $faltasComponentes;

        // Na última etapa seta situação presença como aprovado ou reprovado.
        if ($etapa == $this->getOption('etapas') || $etapa === 'Rc') {

            // Um aluno terá a situação de aprovado referente a frequência quando:
            // - Atingir o percentual mínimo de presença
            // - A regra de avaliação ser do tipo "continuada" ou "somente média"
            // - Ter o checkbox desconsiderar lançamento de frequência marcado
            //   na regra de avaliação

            $aprovado = $presenca->porcentagemPresenca >= $this->getRegraAvaliacaoPorcentagemPresenca()
                || $this->regraNaoPermiteReprovarFalta()
                || $this->getRegraAvaliacaoDesconsiderarLancamentoFrequencia();

            $presenca->situacao = $aprovado
                ? App_Model_MatriculaSituacao::APROVADO
                : App_Model_MatriculaSituacao::REPROVADO;
        }

        if ($this->getRegraAvaliacaoDesconsiderarLancamentoFrequencia()) {
            $presenca->situacao = App_Model_MatriculaSituacao::APROVADO;
        }

        return $presenca;
    }

    private function valorMediaSituacao(Avaliacao_Model_NotaComponenteMedia $mediaComponente)
    {
        $regraNotaNumerica = $this->getRegraAvaliacaoTipoNota() == RegraAvaliacao_Model_Nota_TipoValor::NUMERICA;
        $media = $regraNotaNumerica ? $mediaComponente->mediaArredondada : $mediaComponente->media;

        return (float) $media;
    }

    private function regraNaoPermiteReprovarFalta()
    {
        return $this->getRegraAvaliacaoTipoProgressao() == RegraAvaliacao_Model_TipoProgressao::CONTINUADA ||
            $this->getRegraAvaliacaoTipoProgressao() == RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_SOMENTE_MEDIA;
    }
}

/**
 * O Boletim de verdade, que agora delega para as Actions.
 */
class BoletimNotasFaltasAtual extends Avaliacao_Service_Boletim
{
    use CenarioDoBoletim;
}

function sortearCenario(Randomizer $sorteio): array
{
    $um = fn (array $opcoes) => $opcoes[$sorteio->getInt(0, count($opcoes) - 1)];
    $chance = fn (int $porcento) => $sorteio->getInt(1, 100) <= $porcento;

    $etapas = $um([1, 2, 4, 4, '4']);
    $notas = [0, 3, 4.9, 5, 5.5, 6, 7, 10, '6.0', null];
    $cenario = [
        'regra' => [
            'tipoNota' => $um([0, 1, 1, 1, 2, 3]),
            'tipoProgressao' => $um([1, 2, 2, 3, 4, 5]),
            'tipoPresenca' => $um([1, 2, 2]),
            'media' => $um([6, 6, 5.5, '6.0', null, 0]),
            'mediaRecuperacao' => $um([5, 5, '5.0', null, 0]),
            'formulaRecuperacao' => $um([null, 1, 1]),
            'notaGeralPorEtapa' => $um(['0', '0', '0', '1', null]),
            'definirComponentePorEtapa' => $um(['0', '0', '1', null]),
            'aprovarPelaFrequenciaAposExame' => $chance(30),
            'reprovacaoAutomatica' => $chance(40),
            'notaMaximaExameFinal' => 10,
            'aprovaMediaDisciplina' => $chance(40),
            'reprovarAutomaticamenteAposDependencias' => $um([null, 0, 0, 1, 2]),
            'porcentagemPresenca' => $um([75, 75, '75.0', 60, null]),
            'desconsiderarLancamentoFrequencia' => $chance(15),
        ],
        'opcoes' => ['matriculaData' => ['cod_matricula' => 1], 'matricula' => 1, 'etapas' => $etapas, 'ref_cod_turma' => 1, 'cursoHoraFalta' => $um([0.75, 1])],
        'dispensada' => $um([null, null, null, 2]),
        'cargaHoraria' => $um([800, 160, 0]),
        'horaFalta' => $um([0.75, 1, null]),
        'componentes' => [], 'componentesMatricula' => [], 'medias' => [], 'previsao' => [],
        'quantidadeNotas' => [], 'ultimaEtapa' => [], 'faltasGerais' => [], 'faltasComponentes' => [],
    ];

    for ($id = 1, $total = $sorteio->getInt(0, 4); $id <= $total; $id++) {
        $componente = (object) ['id' => $id, 'desconsidera_para_progressao' => $chance(20), 'cargaHoraria' => $um([80, 40, 0])];
        $cenario['componentesMatricula'][$id] = $componente;

        if ($chance(90)) {
            $cenario['componentes'][$id] = $componente;
        }

        $cenario['ultimaEtapa'][$id] = $um([(int) $etapas, (int) $etapas, (int) $etapas, 2, null]);
        $cenario['quantidadeNotas'][$id] = $um([0, 3, 4]);
        $cenario['previsao'][$id] = $um(['+10', 10, 7.5, null]);

        if ($chance(88)) {
            $cenario['medias'][$id] = [new Avaliacao_Model_NotaComponenteMedia([
                'componenteCurricular' => $id,
                'media' => $um($notas),
                'mediaArredondada' => $um($notas),
                'etapa' => $um([$etapas, $etapas, $etapas, 1, 3, 'Rc', 'Rc', null]),
                'situacao' => $um([null, null, 1, 2, 3, 7, 8]),
            ])];
        }

        for ($etapa = 1, $lancadas = $um([0, 1, (int) $etapas, (int) $etapas, (int) $etapas]); $etapa <= $lancadas; $etapa++) {
            $cenario['faltasComponentes'][$id][] = new Avaliacao_Model_FaltaComponente([
                'id' => $id * 10 + $etapa,
                'componenteCurricular' => $id,
                'quantidade' => $um([0, 1, 5, 12]),
                'etapa' => $etapa === $lancadas && $chance(15) ? 'Rc' : $etapa,
            ]);
        }
    }

    $cenario['qtdComponentes'] = $total + $um([0, 0, 0, 1]);
    $cenario['mediaGeral'] = new Avaliacao_Model_MediaGeral([
        'media' => $um($notas), 'mediaArredondada' => $um($notas), 'etapa' => $um([$etapas, $etapas, 1, 'Rc']),
    ]);

    // Disciplinas aglutinadas: a situação da primeira vale para todas
    if (count($cenario['medias']) > 1 && $chance(15)) {
        $cenario['regra']['disciplinasAglutinadas'] = implode(',', array_keys($cenario['medias']));
    }

    for ($etapa = 1, $lancadas = $sorteio->getInt(0, (int) $etapas); $etapa <= $lancadas; $etapa++) {
        $cenario['faltasGerais'][$etapa] = new Avaliacao_Model_FaltaGeral(['id' => $etapa, 'quantidade' => $um([0, 5, 20]), 'etapa' => $um([$etapa, $etapa, $etapa, 'Rc'])]);
    }

    return $cenario;
}

/**
 * @return array{0: string, 1: string} resultado do oráculo e o atual, com os tipos
 */
function compararNotasEFaltas(array $cenario, string $metodo, bool $argumento): array
{
    return array_map(function (string $classe) use ($cenario, $metodo, $argumento) {
        try {
            return var_export((new $classe($cenario))->$metodo($argumento), true);
        } catch (Throwable $erro) {
            return $erro::class . ': ' . $erro->getMessage();
        }
    }, [BoletimNotasFaltasOraculo::class, BoletimNotasFaltasAtual::class]);
}

test('dá a mesma situação do legado em cenários sorteados', function (string $metodo) {
    $sorteio = new Randomizer(new Mt19937(20261223));
    $diferencas = $situacoes = [];
    $erros = 0;

    for ($caso = 0; $caso < 6000; $caso++) {
        $cenario = sortearCenario($sorteio);

        foreach ([true, false] as $argumento) {
            [$esperado, $obtido] = compararNotasEFaltas($cenario, $metodo, $argumento);

            if ($esperado !== $obtido) {
                $diferencas[] = compact('caso', 'argumento', 'esperado', 'obtido') + ['regra' => $cenario['regra']];
            }

            if (preg_match("/^\s+'situacao' => (\d+),$/m", $esperado, $situacao)) {
                $situacoes[$situacao[1]] = true;
            } else {
                $erros++;
            }
        }
    }

    expect(array_slice($diferencas, 0, 2))->toBe([])
        // Garante que o sorteio não ficou preso em erros nem numa situação só
        ->and($erros)->toBeLessThan(1200)
        ->and(count($situacoes))->toBe($metodo === 'getSituacaoNotas' ? 5 : 3);
})->with(['getSituacaoNotas', 'getSituacaoFaltas']);

test('situação de uma média', function (ScoreEntry $lancamento, StudentStatus $esperado, bool $temExame = true, bool $pelaFrequencia = false) {
    $regra = new ScoreRule(average: 6, examAverage: 5, hasExamFormula: $temExame, approvesByAttendanceAfterExam: $pelaFrequencia);

    expect((new ResolveScoreStatus)($regra, $lancamento))->toBe($esperado);
})->with([
    'atingiu a média' => [new ScoreEntry(6.0, 4, 4), StudentStatus::Approved],
    'abaixo da média vai a exame' => [new ScoreEntry(5.9, 4, 4), StudentStatus::InExam],
    'abaixo da média sem exame' => [new ScoreEntry(5.9, 4, 4), StudentStatus::Failed, false],
    'abaixo da média com situação já gravada' => [new ScoreEntry(5.9, 4, 4, examAllowed: false), StudentStatus::Failed],
    'passou no exame' => [new ScoreEntry(5.0, 'Rc', 4), StudentStatus::ApprovedAfterExam],
    'não passou no exame' => [new ScoreEntry(4.9, 'Rc', 4), StudentStatus::Failed],
    'não passou no exame, mas aprova pela frequência' => [new ScoreEntry(4.9, 'Rc', 4), StudentStatus::ApprovedAfterExam, true, true],
    'faltam etapas' => [new ScoreEntry(9.0, 3, 4), StudentStatus::Ongoing],
    'faltam etapas numa disciplina que não conta' => [new ScoreEntry(2.0, 3, 4, required: false), StudentStatus::Approved],
]);

test('situação geral das notas', function (array $disciplinas, StudentStatus $esperado, array $regra = [], bool $incompleto = false) {
    $total = count($disciplinas);
    $cobertura = new ScoreCoverage($total, $total, $total + (int) $incompleto, $total, null, false);

    expect((new ResolveOverallScoreStatus)(new ScoreRule(...['average' => 6, 'examAverage' => 5] + $regra), $cobertura, $disciplinas))->toBe($esperado);
})->with(function () {
    $aprovada = new DisciplineScoreStatus(StudentStatus::Approved, 9.0);
    $reprovada = new DisciplineScoreStatus(StudentStatus::Failed, 3.0);
    $emExame = new DisciplineScoreStatus(StudentStatus::InExam, 5.0, reachedExam: true);

    return [
        'todas aprovadas' => [[$aprovada, $aprovada], StudentStatus::Approved],
        'uma reprovada' => [[$aprovada, $reprovada], StudentStatus::Failed],
        'exame vem antes de reprovada' => [[$reprovada, $emExame], StudentStatus::InExam],
        'falta disciplina' => [[$aprovada], StudentStatus::Ongoing, [], true],
        'reprovada que não conta' => [[$aprovada, new DisciplineScoreStatus(StudentStatus::Failed, 3.0, required: false)], StudentStatus::Approved],
        'aprova pela média entre as disciplinas' => [[$aprovada, $reprovada], StudentStatus::Approved, ['approvesByOverallAverage' => true]],
        'exames demais reprovam' => [[$emExame, $emExame], StudentStatus::Failed, ['examsToFail' => 2]],
        'continuada fica com a última disciplina' => [[new DisciplineScoreStatus(StudentStatus::Ongoing, 0.0), $aprovada], StudentStatus::Approved, ['continued' => true]],
    ];
});

test('situação das faltas', function (float $presenca, bool $completo, StudentStatus $esperado, bool $desconsidera = false, bool $reprovaPorFalta = true) {
    expect((new ResolveAbsenceStatus)($presenca, 75, $completo, $desconsidera, $reprovaPorFalta))->toBe($esperado);
})->with([
    'presença mínima exata' => [75.0, true, StudentStatus::Approved],
    'abaixo da mínima' => [74.9, true, StudentStatus::Failed],
    'abaixo da mínima com etapas a lançar' => [74.9, false, StudentStatus::Ongoing],
    'a regra desconsidera a frequência' => [0.0, false, StudentStatus::Approved, true],
    'a progressão não reprova por falta' => [0.0, true, StudentStatus::Approved, false, false],
]);
