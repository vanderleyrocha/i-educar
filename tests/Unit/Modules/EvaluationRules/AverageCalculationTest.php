<?php

use iEducar\Modules\EvaluationRules\Actions\PredictExamScore;
use iEducar\Modules\EvaluationRules\Data\AverageFormula;
use iEducar\Modules\EvaluationRules\Data\SpecificRecovery;
use iEducar\Modules\EvaluationRules\Support\FormulaValues;
use Random\Engine\Mt19937;
use Random\Randomizer;

uses(UnitBaseTest::class);

/**
 * Guarda o que seria gravado, em vez de gravar.
 */
trait CapturaMedias
{
    public array $gravado = [];

    public function recalculaMedias(): array
    {
        $this->_updateNotaComponenteMedia();

        return $this->gravado;
    }

    protected function removeMediaDoComponente($notaAlunoId, $id)
    {
        $this->gravado[] = ['removida', $id];
    }

    protected function deleteNotaComponenteCurricularMediaWithoutNotas($notaAlunoId) {}

    protected function getCurricularComponentSituation($id)
    {
        return null;
    }

    protected function _calculaMedia(array $values)
    {
        $this->gravado[] = ['valores', $values];

        return parent::_calculaMedia($values);
    }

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

            public function findRegraRecuperacao(): array
            {
                return $this->dados['recuperacoes'];
            }
        };
    }

    public function getOption($key)
    {
        return $this->cenario['opcoes'][$key] ?? null;
    }

    public function getNotasComponentes()
    {
        return $this->cenario['notas'];
    }

    public function getNotasGerais()
    {
        return $this->cenario['notasGerais'];
    }

    protected function _loadNotas($loadMedias = true)
    {
        return $this;
    }

    protected function _getNotaAluno()
    {
        return (object) ['id' => 1];
    }

    public function getCurrentComponenteCurricular()
    {
        return $this->cenario['componenteAtual'];
    }

    public function arredondaMedia($media, $componenteId = null)
    {
        return $media;
    }

    protected function etapasDoComponente($turmaId, $id)
    {
        return $this->cenario['etapasEspecificas'][$id];
    }

    protected function quantidadeEtapasDoComponente($turmaId, $id, $alunoId)
    {
        return $this->cenario['etapasEspecificas'][$id] ? count($this->cenario['etapasEspecificas'][$id]) : null;
    }

    protected function etapasDispensadas($matriculaId, $serieId, $escolaId, $id)
    {
        return $this->cenario['dispensas'][$id];
    }

    public function getNotaComponenteMediaDataMapper()
    {
        return $this->mapeador('media');
    }

    public function getMediaGeralDataMapper()
    {
        return $this->mapeador('mediaGeral');
    }

    private function mapeador(string $tipo): object
    {
        return new class($tipo, $this->gravado)
        {
            public function __construct(private string $tipo, private array &$gravado) {}

            public function find($chave): never
            {
                throw new Exception('Sem média gravada.');
            }

            public function save($entidade): bool
            {
                $this->gravado[] = [$this->tipo, $this->tipo === 'media' ? $entidade->get('componenteCurricular') : null, $entidade->media, $entidade->etapa];

                return true;
            }
        };
    }
}

/**
 * Oráculo: o cálculo das médias como era antes da extração, copiado do branch
 * 2.12. A única mudança é que as consultas estáticas ao banco passam pelos
 * métodos do cenário. Não altere.
 */
class BoletimMediaOraculo extends Avaliacao_Service_Boletim
{
    use CapturaMedias;

    public function preverNotaRecuperacao($id)
    {
        $turmaId = $this->getOption('ref_cod_turma');
        $infosMatricula = $this->getOption('matriculaData');
        $matriculaId = $infosMatricula['cod_matricula'];
        $serieId = $infosMatricula['ref_ref_cod_serie'];
        $escolaId = $infosMatricula['ref_ref_cod_escola'];

        $notasComponentes = $this->getNotasComponentes();

        if (is_null($this->getRegraAvaliacaoFormulaRecuperacao()) || !isset($notasComponentes[$id])) {
            return null;
        }

        $etapaNotas = $this->calculaEtapaNotasAglutinada($id, $notasComponentes);

        $qtdeEtapas = $this->getOption('etapas');

        if ($this->getRegraAvaliacaoDefinirComponentePorEtapa() == '1') {
            $qtdeEtapaEspecifica = $this->quantidadeEtapasDoComponente($turmaId, $id, $infosMatricula['ref_cod_aluno']);

            $qtdeEtapas = ($qtdeEtapaEspecifica ? $qtdeEtapaEspecifica : $qtdeEtapas);
        }
        $verificaDispensa = $this->etapasDispensadas($matriculaId, $serieId, $escolaId, $id);
        $consideraEtapas = [];

        for ($i = 1; $i <= $qtdeEtapas; $i++) {
            $consideraEtapas['C' . $i] = in_array($i, $verificaDispensa) ? 0 : 1;

            if (in_array($i, $verificaDispensa)) {
                $consideraEtapas['E' . $i] = 0;
            }
        }

        $somaEtapas = array_sum($etapaNotas);

        $data = [
            'Se' => $somaEtapas,
            'Et' => $this->getOption('etapas'),
            'Rc' => null,
        ];

        $data = array_merge($data, $consideraEtapas);

        foreach ($etapaNotas as $etapa => $nota) {
            $data['E' . $etapa] = $nota;
        }

        $data = $this->_calculateNotasRecuperacoesEspecificas($id, $data);

        $increment = 0.1;
        $notaMax = $this->getRegraAvaliacaoNotaMaximaExameFinal();

        if ($this->getRegraAvaliacaoQtdCasasDecimais() == 0) {
            $increment = 1;
        }

        // Definida varíavel de incremento e nota máxima, vai testando notas de Recuperação até que o resultado
        // da média seja superior a média de aprovação de recuperação
        for ($i = $increment; $i <= $notaMax; $i = round($i + $increment, 1)) {
            $data['Rc'] = $i;

            if ($this->getRegraAvaliacaoFormulaRecuperacao()->execFormulaMedia($data) >= $this->getRegraAvaliacaoMediaRecuperacao()) {
                return $i;
            }
        }

        return "+{$notaMax}";
    }

    protected function _calculateNotasRecuperacoesEspecificas($id, $data = [])
    {
        // Verifica regras de recuperações (Recuperações específicas por etapa)
        $regrasRecuperacoes = $this->getRegrasRecuperacao();

        $cont = 0;

        if (count($regrasRecuperacoes)) {
            $data['Se'] = 0;
        }

        foreach ($regrasRecuperacoes as $key => $_regraRecuperacao) {
            $cont++;
            $notaRecuperacao = $this->getNotaComponente($id, $_regraRecuperacao->getLastEtapa());

            if ($notaRecuperacao && is_numeric($notaRecuperacao->notaRecuperacaoEspecifica)) {
                // Caso tenha nota de recuperação para regra atual, atribuí variável RE+N
                $substituiMenorNota = (bool) $_regraRecuperacao->substituiMenorNota;
                $data['RSP' . $cont] = $notaRecuperacao->notaRecuperacaoEspecifica;

                $somaEtapasRecuperacao = 0;
                $countEtapasRecuperacao = 0;

                foreach ($_regraRecuperacao->getEtapas() as $__etapa) {
                    // Etapa da regra ainda sem nota lançada entra como zero na soma
                    $somaEtapasRecuperacao += $data['E' . $__etapa] ?? 0;
                    $countEtapasRecuperacao++;
                }

                $mediaEtapasRecuperacao = $somaEtapasRecuperacao / $countEtapasRecuperacao;
                $mediaEtapasRecuperacaoComRecuperacao = ($mediaEtapasRecuperacao + $notaRecuperacao->notaRecuperacaoEspecifica) / 2;

                if (!$substituiMenorNota) {
                    $data['Se'] += $data['RSP' . $cont] ?? $somaEtapasRecuperacao;
                } else {
                    $data['Se'] += $data['RSP' . $cont] > $mediaEtapasRecuperacao ? $data['RSP' . $cont] * $countEtapasRecuperacao : $somaEtapasRecuperacao;
                }

                // Caso média com recuperação seja maior que média das somas das etapas sem recuperação, atribuí variável MRE+N
                if (!$substituiMenorNota || $mediaEtapasRecuperacaoComRecuperacao > $mediaEtapasRecuperacao) {
                    $data['RSPM' . $cont] = $mediaEtapasRecuperacaoComRecuperacao;
                } else {
                    $data['RSPM' . $cont] = $mediaEtapasRecuperacao;
                }

                // Caso nota de recuperação seja maior que soma das etapas, atribuí variável SRE+N
                if (!$substituiMenorNota || $notaRecuperacao->notaRecuperacaoEspecifica > $somaEtapasRecuperacao) {
                    $data['RSPS' . $cont] = $notaRecuperacao->notaRecuperacaoEspecifica;
                } else {
                    $data['RSPS' . $cont] = $somaEtapasRecuperacao;
                }
            } else {
                // Caso tenha nota de recuperação para regra atual, atribuí variaveis RSPM+N E RSPS+N
                // considerando apenas soma das etapas
                $somaEtapasRecuperacao = 0;
                $countEtapasRecuperacao = 0;

                foreach ($_regraRecuperacao->getEtapas() as $__etapa) {
                    // Etapa da regra ainda sem nota lançada entra como zero na soma
                    $somaEtapasRecuperacao += $data['E' . $__etapa] ?? 0;
                    $countEtapasRecuperacao++;
                }

                $data['Se'] += $somaEtapasRecuperacao;
                $data['RSPM' . $cont] = $somaEtapasRecuperacao / $countEtapasRecuperacao;
                $data['RSPS' . $cont] = $somaEtapasRecuperacao;
            }
        }

        return $data;
    }

    protected function _updateNotaComponenteMedia()
    {
        $this->_loadNotas(false);

        $etapa = 1;

        if ($this->getRegraAvaliacaoNotaGeralPorEtapa() == '1') {
            $notasGerais = ['Se' => 0, 'Et' => $this->getOption('etapas')];

            foreach ($this->getNotasGerais() as $id => $notaGeral) {
                $etapasNotas = CoreExt_Entity::entityFilterAttr($notaGeral, 'etapa', 'nota');

                // Cria o array formatado para o cálculo da fórmula da média
                foreach ($etapasNotas as $etapa => $nota) {
                    if (is_numeric($etapa)) {
                        $notasGerais['E' . $etapa] = $nota;
                        $notasGerais['Se'] += $nota;

                        continue;
                    }
                    $notasGerais[$etapa] = $nota;
                }
            }

            // Calcula a média geral
            $mediaGeral = $this->_calculaMedia($notasGerais);

            // Cria uma nova instância de média, já com a nota arredondada e a etapa
            $mediaGeralEtapa = new Avaliacao_Model_MediaGeral([
                'notaAluno' => $this->_getNotaAluno()->id,
                'media' => $mediaGeral,
                'mediaArredondada' => $this->arredondaMedia($mediaGeral),
                'etapa' => $etapa,
            ]);

            try {
                // Se existir, marca como "old" para possibilitar a atualização
                $this->getMediaGeralDataMapper()->find([
                    $mediaGeralEtapa->get('notaAluno'),
                ]);

                $mediaGeralEtapa->markOld();
            } catch (Exception $e) {
                // Prossegue, sem problemas.
            }

            // Salva a média
            $this->getMediaGeralDataMapper()->save($mediaGeralEtapa);
        } else {
            $turmaId = $this->getOption('ref_cod_turma');
            $infosMatricula = $this->getOption('matriculaData');
            $matriculaId = $infosMatricula['cod_matricula'];
            $serieId = $infosMatricula['ref_ref_cod_serie'];
            $escolaId = $infosMatricula['ref_ref_cod_escola'];
            $notaAlunoId = $this->_getNotaAluno()->id;

            foreach ($this->getNotasComponentes() as $id => $notasComponentes) {
                // busca última nota lançada e somente atualiza a média e situação da nota do mesmo componente curricular
                // pois atualizar todas as médias de todos os componentes pode deixar o sistema com perda de performance e excesso de processamento

                $currentComponenteCurricular = $this->getCurrentComponenteCurricular();

                if (!isset($currentComponenteCurricular) || $currentComponenteCurricular == $id || (in_array($id, $this->codigoDisciplinasAglutinadas()) && in_array($currentComponenteCurricular, $this->codigoDisciplinasAglutinadas()))) {
                    // Cria um array onde o índice é a etapa
                    $etapasNotas = $this->calculaEtapaNotasAglutinada($id, $this->getNotasComponentes());

                    $qtdeEtapas = $this->getOption('etapas');
                    // Etapas que o componente cursa: as do calendário ou, com etapas específicas, as definidas para o componente.
                    $etapasComponente = $qtdeEtapas > 0 ? range(1, $qtdeEtapas) : [];

                    if ($this->getRegraAvaliacaoDefinirComponentePorEtapa() == '1') {
                        $etapasEspecificas = $this->etapasDoComponente($turmaId, $id);

                        if ($etapasEspecificas) {
                            $etapasComponente = $etapasEspecificas;
                            $qtdeEtapas = count($etapasEspecificas);
                        }
                    }

                    $verificaDispensa = $this->etapasDispensadas($matriculaId, $serieId, $escolaId, $id);
                    $consideraEtapas = [];

                    for ($i = 1; $i <= $qtdeEtapas; $i++) {
                        $consideraEtapas['C' . $i] = in_array($i, $verificaDispensa) ? 0 : 1;

                        if (in_array($i, $verificaDispensa)) {
                            $consideraEtapas['E' . $i] = 0;
                        }
                    }

                    // A dispensa pode ter etapas que o componente não cursa; só as que ele cursa saem do divisor.
                    $qtdeEtapas -= count(array_intersect($etapasComponente, $verificaDispensa));

                    // Componente dispensado em todas as etapas que cursa não tem média; a bloqueada é mantida.
                    if ($qtdeEtapas <= 0) {
                        $this->removeMediaDoComponente($notaAlunoId, $id);

                        continue;
                    }

                    $notas = array_merge(['Se' => 0, 'Et' => $qtdeEtapas], $consideraEtapas);

                    // Cria o array formatado para o cálculo da fórmula da média
                    foreach ($etapasNotas as $etapa => $nota) {
                        if (is_numeric($etapa)) {
                            $notas['E' . $etapa] = $nota;
                            $notas['Se'] += $nota;

                            continue;
                        }
                        $notas[$etapa] = $nota;
                    }

                    $notas = $this->_calculateNotasRecuperacoesEspecificas($id, $notas);

                    // Calcula a média por componente curricular
                    $media = $this->_calculaMedia($notas);
                    $locked = false;

                    try {
                        $notaComponenteCurricularMedia = $this->getNotaComponenteMediaDataMapper()->find([
                            'notaAluno' => $this->_getNotaAluno()->id,
                            'componenteCurricular' => $id,
                        ]);

                        $locked = (bool) $notaComponenteCurricularMedia->bloqueada;

                        // A média pode estar bloqueada caso tenha sido alterada manualmente.
                        // Neste caso não acontece a atualização da mesma por aqui e é necessário
                        // desbloqueá-la antes.
                        if (!$locked) {
                            $notaComponenteCurricularMedia->media = $media;
                            $notaComponenteCurricularMedia->mediaArredondada = $this->arredondaMedia($media, $id);
                        }

                        $notaComponenteCurricularMedia->etapa = $etapa;
                        $notaComponenteCurricularMedia->situacao = null;

                        $notaComponenteCurricularMedia->markOld();
                    } catch (Exception) {
                        $notaComponenteCurricularMedia = new Avaliacao_Model_NotaComponenteMedia([
                            'notaAluno' => $this->_getNotaAluno()->id,
                            'componenteCurricular' => $id,
                            'media' => $media,
                            'mediaArredondada' => $this->arredondaMedia($media, $id),
                            'etapa' => $etapa,
                            'bloqueada' => 'f',
                        ]);
                    }

                    // Salva a média
                    $this->getNotaComponenteMediaDataMapper()->save($notaComponenteCurricularMedia);

                    // Recalcula nota_arredondada de todas as etapas do componente
                    if ($this->isUpdateScore() && !$locked) {
                        $scores = LegacyDisciplineScore::query()
                            ->where('nota_aluno_id', $this->_getNotaAluno()->id)
                            ->where('componente_curricular_id', $id)
                            ->get();

                        foreach ($scores as $score) {
                            if ($this->usaTabelaArredondamentoConceitual($id)) {
                                $notaArredondada = $this->getRegraAvaliacaoTabelaArredondamentoConceitual()->round($score->nota, 1);
                            } else {
                                $notaArredondada = $this->getRegraAvaliacaoTabelaArredondamento()->round($score->nota, 1, $this->getRegraAvaliacaoQtdCasasDecimais());
                            }

                            $score->update(['nota_arredondada' => $notaArredondada]);
                        }
                    }

                    // Atualiza a situação de acordo com o que foi inserido na média anteriormente
                    $notaComponenteCurricularMedia->markOld();
                    $notaComponenteCurricularMedia->situacao = $this->getCurricularComponentSituation($id);

                    $this->getNotaComponenteMediaDataMapper()->save($notaComponenteCurricularMedia);
                }
            }

            $this->deleteNotaComponenteCurricularMediaWithoutNotas($notaAlunoId);
        }
    }

    private function calculaEtapaNotasAglutinada(int $componenteCurricularId, array $notasComponentes): array
    {
        $codigos = $this->codigoDisciplinasAglutinadas();
        if (empty($codigos) || !in_array($componenteCurricularId, $codigos)) {
            return CoreExt_Entity::entityFilterAttr($notasComponentes[$componenteCurricularId], 'etapa', 'nota');
        }

        $somaEtapaNotas = [];
        foreach ($codigos as $codigo) {
            if (!isset($notasComponentes[$codigo])) {
                continue;
            }

            $etapaNotas = CoreExt_Entity::entityFilterAttr($notasComponentes[$codigo], 'etapa', 'nota');
            foreach ($etapaNotas as $etapa => $nota) {
                $somaEtapaNotas[$etapa] = ($somaEtapaNotas[$etapa] ?? 0) + $nota;
            }
        }

        return $somaEtapaNotas;
    }
}

/**
 * O Boletim de verdade, que agora delega para FormulaValues e PredictExamScore.
 */
class BoletimMediaAtual extends Avaliacao_Service_Boletim
{
    use CapturaMedias;
}

function sortearCenarioDeMedia(Randomizer $sorteio): array
{
    $um = fn (array $opcoes) => $opcoes[$sorteio->getInt(0, count($opcoes) - 1)];
    $chance = fn (int $porcento) => $sorteio->getInt(1, 100) <= $porcento;
    $nota = fn () => $um([0, 2, 3.5, 4.9, 6, 7.25, 8, 10, null]);
    $formula = fn (array $opcoes, int $tipo) => new FormulaMedia_Model_Formula([
        'formulaMedia' => $um($opcoes), 'tipoFormula' => $tipo, 'substituiMenorNotaRc' => $chance(15),
    ]);

    $etapas = $um([1, 2, 4, 4, 4, 10]);
    $recuperacoes = [];
    if ($chance(50)) {
        foreach (array_chunk(range(1, $etapas), $um([1, 2, 2])) as $grupo) {
            $recuperacoes[] = new RegraAvaliacao_Model_RegraRecuperacao([
                'etapasRecuperadas' => implode(';', $grupo), 'substituiMenorNota' => $chance(50),
            ]);
        }
    }

    $cenario = [
        'regra' => [
            'formulaMedia' => $formula(['Se / Et', '(E1 + E2 + E3 + E4) / Et', 'E1 + E10', '(C1 * E1 + C2 * E2) / (C1 + C2)', 'RSPM1 + RSP1', '(RSPS1 + RSPS2) / 4'], 1),
            'formulaRecuperacao' => $chance(85) ? $formula(['(Se / Et * 0.6) + (Rc * 0.4)', '(Se + Rc) / (Et + 1)', 'Rc > Se / Et ? Rc : Se / Et', '((RSPM1 + RSPM2) / 2 + Rc) / 2'], 2) : null,
            'mediaRecuperacao' => $um([5, 6, '5.0', null]),
            'notaMaximaExameFinal' => $um([10, 10, 5, null]),
            'qtdCasasDecimais' => $um([0, 1, 1, 2, null]),
            'notaGeralPorEtapa' => $chance(15) ? '1' : '0',
            'definirComponentePorEtapa' => $chance(30) ? '1' : '0',
            'recuperacoes' => $recuperacoes,
        ],
        'opcoes' => [
            'etapas' => $etapas, 'ref_cod_turma' => 1,
            'matriculaData' => ['cod_matricula' => 1, 'ref_ref_cod_serie' => 1, 'ref_ref_cod_escola' => 1, 'ref_cod_aluno' => 1],
        ],
        'componenteAtual' => $um([null, null, 1]),
        'notas' => [], 'notasGerais' => [], 'etapasEspecificas' => [], 'dispensas' => [],
    ];

    $lancar = function (int $id, string $classe) use ($sorteio, $etapas, $chance, $um, $nota): array {
        // A nota geral não tem componente nem recuperação específica
        $doComponente = fn (array $dados) => $classe === Avaliacao_Model_NotaGeral::class ? [] : ['componenteCurricular' => $id] + $dados;
        $notas = [];
        for ($etapa = 1, $ultima = $sorteio->getInt(1, $etapas); $etapa <= $ultima; $etapa++) {
            if ($chance(92)) {
                $notas[] = new $classe($doComponente(['notaRecuperacaoEspecifica' => $um([null, 0, 5, 7.5, 10])]) + ['id' => count($notas) + 1, 'etapa' => $etapa, 'nota' => $nota()]);
            }
        }
        if ($notas === [] || $chance(25)) {
            $notas[] = new $classe($doComponente([]) + ['id' => 99, 'etapa' => 'Rc', 'nota' => $nota()]);
        }

        return $notas;
    };

    for ($id = 1, $total = $sorteio->getInt(1, 3); $id <= $total; $id++) {
        $cenario['notas'][$id] = $lancar($id, Avaliacao_Model_NotaComponente::class);
        $cenario['etapasEspecificas'][$id] = $um([[], ['1', '2'], ['2']]);
        $cenario['dispensas'][$id] = $um([[], [], [], ['1'], ['1', '2'], range(1, $etapas)]);
    }

    if ($chance(80)) {
        $cenario['notasGerais'][1] = $lancar(1, Avaliacao_Model_NotaGeral::class);
    }

    if ($total > 1 && $chance(20)) {
        $cenario['regra']['disciplinasAglutinadas'] = '1,2';
    }

    return $cenario;
}

test('calcula as mesmas médias e previsões do legado em cenários sorteados', function (string $metodo, array $argumentos) {
    $sorteio = new Randomizer(new Mt19937(20261224));
    $diferencas = [];
    $resultados = [];
    $erros = 0;

    for ($caso = 0; $caso < 5000; $caso++) {
        $cenario = sortearCenarioDeMedia($sorteio);

        [$esperado, $obtido] = array_map(function (string $classe) use ($cenario, $metodo, $argumentos) {
            try {
                return var_export((new $classe($cenario))->$metodo(...$argumentos), true);
            } catch (Throwable $erro) {
                return 'erro ' . $erro::class . ': ' . $erro->getMessage();
            }
        }, [BoletimMediaOraculo::class, BoletimMediaAtual::class]);

        if ($esperado !== $obtido) {
            $diferencas[] = compact('caso', 'esperado', 'obtido');
        }

        $erros += (int) str_starts_with($esperado, 'erro ');
        $resultados[$esperado] = true;
    }

    expect(array_slice($diferencas, 0, 2))->toBe([])
        // Garante que o sorteio não ficou preso em erros nem num resultado só
        ->and($erros)->toBeLessThan(1000)
        ->and(count($resultados))->toBeGreaterThan(40);
})->with([
    'médias gravadas' => ['recalculaMedias', []],
    'previsão do exame' => ['preverNotaRecuperacao', [1]],
]);

test('valores da média: dispensa sai do divisor e o exame não entra na soma', function () {
    expect(FormulaValues::forAverage([1 => 6, 2 => 8, 'Rc' => 5], stages: 3, divisor: 2, exemptedStages: ['3']))
        ->toBe(['Se' => 14, 'Et' => 2, 'C1' => 1, 'C2' => 1, 'C3' => 0, 'E3' => 0, 'E1' => 6, 'E2' => 8, 'Rc' => 5]);
});

test('recuperação específica', function (SpecificRecovery $recuperacao, array $esperado) {
    $valores = FormulaValues::withSpecificRecoveries(['Se' => 10, 'E1' => 4, 'E2' => 6], [$recuperacao]);

    expect(array_diff_key($valores, ['E1' => 0, 'E2' => 0]))->toEqual($esperado);
})->with([
    'não lançada' => [new SpecificRecovery(['1', '2'], null, true), ['Se' => 10, 'RSPM1' => 5, 'RSPS1' => 10]],
    'melhor que as etapas' => [new SpecificRecovery(['1', '2'], 8, true), ['Se' => 16, 'RSP1' => 8, 'RSPM1' => 6.5, 'RSPS1' => 10]],
    'pior que as etapas não conta' => [new SpecificRecovery(['1', '2'], 3, true), ['Se' => 10, 'RSP1' => 3, 'RSPM1' => 5, 'RSPS1' => 10]],
    'pior, mas a regra sempre aplica' => [new SpecificRecovery(['1', '2'], 3, false), ['Se' => 3, 'RSP1' => 3, 'RSPM1' => 4, 'RSPS1' => 3]],
]);

test('previsão da nota do exame', function (int $soma, bool $inteira, int|float|string $esperado) {
    $formula = new AverageFormula('(Se / Et * 0.6) + (Rc * 0.4)');

    expect((new PredictExamScore)($formula, ['Se' => $soma, 'Et' => 4], 10, 5, $inteira))->toBe($esperado);
})->with([
    'com uma casa decimal' => [18, false, 5.8],
    'só notas inteiras' => [18, true, 6.0],
    'nem a nota máxima alcança' => [4, false, '+10'],
]);
