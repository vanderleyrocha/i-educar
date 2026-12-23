<?php

use iEducar\Modules\EvaluationRules\Actions\RoundScore;
use iEducar\Modules\EvaluationRules\Data\RoundingRow;
use iEducar\Modules\EvaluationRules\Data\RoundingTable;
use iEducar\Modules\EvaluationRules\Enums\GradeType;
use iEducar\Modules\EvaluationRules\Enums\RoundingAction;
use iEducar\Modules\EvaluationRules\Enums\ScoreKind;

/*
 * Arredondamento de notas (iEducar\Modules\EvaluationRules\Actions\RoundScore).
 *
 * A Action substituiu o corpo de TabelaArredondamento_Model_Tabela::round().
 * O teste diferencial compara a tabela legada (que agora delega para a
 * Action) com o ORÁCULO abaixo: o corpo original de round(), copiado sem
 * nenhuma mudança da versão 2.12 (commit e0c53f5a3). Não edite o oráculo:
 * ele é a definição do comportamento que precisa ser mantido.
 */

class TabelaArredondamentoOraculo extends TabelaArredondamento_Model_Tabela
{
    public function round($value, $tipoNota, $limitDecimalRound = 1, $qtdeEtapas = null)
    {
        // carrega tabela de arredondamento, caso ainda não tenha sido carregada.
        if (count($this->_tabelaValores) == 0) {
            $this->_tabelaValores = $this->getDataMapper()->findTabelaValor($this);
        }

        $return = Portabilis_Utils_Float::limitDecimal($value, ['limit' => $limitDecimalRound ?? 1]);

        // Se não houver tabela com valores de arredondamento irá retornar o valor
        if (!count($this->_tabelaValores) > 0) {
            return $return;
        }

        // Se o tipo de nota não for uma média final e o tipo de nota for
        // numérica retorna o valor (não arredonda).  Porém caso o campo
        // "Arredondar nota da etapa" seja "Sim", irá arredondar notas da etapa
        // também.

        if (
            $this->get('tipoNota') == RegraAvaliacao_Model_Nota_TipoValor::NUMERICA
            && $tipoNota == 1
            && empty($this->get('arredondarNota'))
        ) {
            return $return;
        }

        if ($this->get('tipoNota') == RegraAvaliacao_Model_Nota_TipoValor::CONCEITUAL) {
            // Normaliza a média dividindo pela quantidade de etapas
            // tipoNota: 1 = nota de etapa, 2 = média
            if ($tipoNota == 2
                && $this->get('normalizarMedia') == 1
                && $qtdeEtapas > 0) {
                $value = $value / $qtdeEtapas;
                $value = Portabilis_Utils_Float::limitDecimal($value, ['limit' => $limitDecimalRound ?? 1]);
            }

            // Multiplicador para transformar os números em uma escala inteira.
            $scale = pow(10, $this->_precision);

            // Escala o valor para se tornar comparável
            $value = floatval($value) * $scale;
            $value = floor($value);

            $return = 0;

            foreach ($this->_tabelaValores as $tabelaValor) {
                $min = $tabelaValor->valorMinimo * $scale;
                $max = $tabelaValor->valorMaximo * $scale;

                if ($value >= $min && $value <= $max) {
                    $return = $tabelaValor->nome;
                    break;
                }

                $return = $tabelaValor->nome;
            }
        } elseif ($this->get('tipoNota') == RegraAvaliacao_Model_Nota_TipoValor::NUMERICA) {
            foreach ($this->_tabelaValores as $tabelaValor) {
                $notaString = explode('.', (string) ($return));

                $notaInteira = $notaString[0];
                if (array_key_exists(1, $notaString)) {
                    $casaDecimalNota = $notaString[1];
                } else {
                    $casaDecimalNota = 0;
                }

                if ($casaDecimalNota == $tabelaValor->nome) {
                    switch ($tabelaValor->get('acao')) {
                        case TabelaArredondamento_Model_TipoArredondamentoMedia::ARREDONDAR_PARA_NOTA_INFERIOR:
                            $return = floor($return);
                            break;

                        case TabelaArredondamento_Model_TipoArredondamentoMedia::ARREDONDAR_PARA_NOTA_SUPERIOR:
                            $return = ceil($return);
                            break;

                        case TabelaArredondamento_Model_TipoArredondamentoMedia::ARREDONDAR_PARA_NOTA_ESPECIFICA:
                            $casaDecimalExata = strval($tabelaValor->get('casaDecimalExata'));
                            $return = floatval($notaInteira . '.' . $casaDecimalExata);
                            break;
                    }
                }
            }
        }

        return $return;
    }
}

function tabelaDeArredondamento(string $classe, $tipoNota, $arredondarNota, $normalizarMedia, array $faixas): TabelaArredondamento_Model_Tabela
{
    $tabela = new $classe([
        'tipoNota' => $tipoNota,
        'arredondarNota' => $arredondarNota,
        'normalizarMedia' => $normalizarMedia,
    ]);
    $valores = array_map(fn (array $faixa) => new TabelaArredondamento_Model_TabelaValor($faixa), $faixas);
    (fn () => $this->_tabelaValores = $valores)->call($tabela);

    // Sem faixas, round() tenta carregá-las do banco: o teste devolve as mesmas
    // faixas (nenhuma) sem banco.
    $tabela->setDataMapper(new class($valores) extends TabelaArredondamento_Model_TabelaDataMapper
    {
        public function __construct(private array $valores) {}

        public function findTabelaValor(TabelaArredondamento_Model_Tabela $instance)
        {
            return $this->valores;
        }
    });

    return $tabela;
}

const FAIXAS_DE_ARREDONDAMENTO = [
    'numérica típica' => [
        ['nome' => '0', 'acao' => 0],
        ['nome' => '25', 'acao' => 3, 'casaDecimalExata' => '5'],
        ['nome' => '5', 'acao' => 2],
        ['nome' => '75', 'acao' => 1],
        ['nome' => '9', 'acao' => 2],
    ],
    'numérica com casos estranhos' => [
        ['nome' => '05', 'acao' => 1],
        ['nome' => null, 'acao' => 2],
        ['nome' => '4', 'acao' => 3, 'casaDecimalExata' => null],
        ['nome' => '3', 'acao' => '2'],
        ['nome' => '6', 'acao' => null],
        ['nome' => '1', 'acao' => 7],
    ],
    'conceitual' => [
        ['nome' => 'D', 'valorMinimo' => 0, 'valorMaximo' => 4.99],
        ['nome' => 'C', 'valorMinimo' => 5, 'valorMaximo' => 6.99],
        ['nome' => 'B', 'valorMinimo' => 7, 'valorMaximo' => 8.99],
        ['nome' => 'A', 'valorMinimo' => 9, 'valorMaximo' => 10],
    ],
    'conceitual com buracos' => [
        ['nome' => 'Insuficiente', 'valorMinimo' => '1', 'valorMaximo' => '14.9'],
        ['nome' => 'Regular', 'valorMinimo' => '15', 'valorMaximo' => '18.9'],
        ['nome' => 'Bom', 'valorMinimo' => '19.5', 'valorMaximo' => '21.9'],
        ['nome' => 'Ótimo', 'valorMinimo' => '22', 'valorMaximo' => '25'],
    ],
    'vazia' => [],
];

const VALORES_DE_NOTA = [0, 7, 10, 20, 75, -1.5, 0.001, 4.05, 5.5, 6.0, 6.75, 7.05, 7.25, 7.5, 7.96, 8.0, 9.95, 9.999, 18.75, 3.333333, '6.75', '8'];

dataset('tabelas de arredondamento', function () {
    foreach (FAIXAS_DE_ARREDONDAMENTO as $nomeFaixas => $faixas) {
        foreach ([0, 1, 2, 3, '2'] as $tipoNota) {
            foreach ([null, 1, ''] as $arredondarNota) {
                foreach ([0, 1] as $normalizarMedia) {
                    yield "{$nomeFaixas}, tipo {$tipoNota}, arredondar " . var_export($arredondarNota, true) . ", normalizar {$normalizarMedia}" => [$faixas, $tipoNota, $arredondarNota, $normalizarMedia];
                }
            }
        }
    }
});

it('dá o mesmo resultado do algoritmo legado, com o mesmo tipo', function (array $faixas, $tipoNota, $arredondarNota, $normalizarMedia) {
    $atual = tabelaDeArredondamento(TabelaArredondamento_Model_Tabela::class, $tipoNota, $arredondarNota, $normalizarMedia, $faixas);
    $oraculo = tabelaDeArredondamento(TabelaArredondamentoOraculo::class, $tipoNota, $arredondarNota, $normalizarMedia, $faixas);
    $diferencas = [];

    foreach ([1, 2, null] as $tipoDaNota) {
        foreach ([null, 0, 1, 2, 3] as $casas) {
            foreach ([null, 0, 4] as $etapas) {
                foreach (VALORES_DE_NOTA as $valor) {
                    $esperado = $oraculo->round($valor, $tipoDaNota, $casas, $etapas);
                    $obtido = $atual->round($valor, $tipoDaNota, $casas, $etapas);

                    if ($obtido !== $esperado) {
                        $diferencas[] = sprintf('round(%s, %s, %s, %s): esperado %s, obtido %s', var_export($valor, true), var_export($tipoDaNota, true), var_export($casas, true), var_export($etapas, true), var_export($esperado, true), var_export($obtido, true));
                    }
                }
            }
        }
    }

    expect($diferencas)->toBe([]);
})->with('tabelas de arredondamento');

it('recusa nota que não é número, como o legado', function () {
    $tabela = tabelaDeArredondamento(TabelaArredondamento_Model_Tabela::class, 1, 1, 0, FAIXAS_DE_ARREDONDAMENTO['numérica típica']);
    $oraculo = tabelaDeArredondamento(TabelaArredondamentoOraculo::class, 1, 1, 0, FAIXAS_DE_ARREDONDAMENTO['numérica típica']);

    expect(fn () => $oraculo->round('sete', 2))->toThrow(Exception::class, 'Value must be numeric!')
        ->and(fn () => $tabela->round('sete', 2))->toThrow(Exception::class, 'Value must be numeric!');
});

/*
 * Exemplos da regra, independentes do legado.
 */

it('trunca a nota sem tabela, em vez de arredondar', function () {
    $semFaixas = new RoundingTable(GradeType::Numeric);

    expect((new RoundScore)($semFaixas, 7.96, ScoreKind::Average, 1))->toBe(7.9)
        ->and((new RoundScore)($semFaixas, '6.759', ScoreKind::Average, 2))->toBe(6.75)
        ->and((new RoundScore)($semFaixas, 7, ScoreKind::Average))->toBe(7.0);
});

it('aplica a ação da casa decimal na nota numérica', function () {
    $tabela = new RoundingTable(GradeType::Numeric, [
        new RoundingRow('5', action: RoundingAction::RoundUp),
        new RoundingRow('25', action: RoundingAction::RoundToSpecificDecimal, exactDecimal: '5'),
        new RoundingRow('75', action: RoundingAction::RoundDown),
    ]);
    $arredondar = fn ($nota) => (new RoundScore)($tabela, $nota, ScoreKind::Average, 2);

    expect($arredondar(6.5))->toBe(7.0)
        ->and($arredondar(6.25))->toBe(6.5)
        ->and($arredondar(6.75))->toBe(6.0)
        ->and($arredondar(6.3))->toBe(6.3);
});

it('só arredonda a nota da etapa quando a tabela pede', function () {
    $faixas = [new RoundingRow('5', action: RoundingAction::RoundUp)];

    expect((new RoundScore)(new RoundingTable(GradeType::Numeric, $faixas), 6.5, ScoreKind::Stage))->toBe(6.5)
        ->and((new RoundScore)(new RoundingTable(GradeType::Numeric, $faixas, roundStageScores: true), 6.5, ScoreKind::Stage))->toBe(7.0);
});

it('converte a nota conceitual na faixa, normalizando a média pela quantidade de etapas', function () {
    $tabela = new RoundingTable(GradeType::Conceptual, [
        new RoundingRow('C', 0, 14.9),
        new RoundingRow('B', 15, 18.9),
        new RoundingRow('A', 19, 25),
    ], normalizeAverage: true);

    expect((new RoundScore)($tabela, 16, ScoreKind::Stage))->toBe('B')
        ->and((new RoundScore)($tabela, 75, ScoreKind::Average, 1, 4))->toBe('B')
        ->and((new RoundScore)($tabela, 75, ScoreKind::Average))->toBe('A');
});
