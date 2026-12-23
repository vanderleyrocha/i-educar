<?php

use iEducar\Modules\EvaluationRules\Actions\RoundScore;
use iEducar\Modules\EvaluationRules\Data\RoundingRow;
use iEducar\Modules\EvaluationRules\Data\RoundingTable;
use iEducar\Modules\EvaluationRules\Enums\GradeType;
use iEducar\Modules\EvaluationRules\Enums\RoundingAction;
use iEducar\Modules\EvaluationRules\Enums\ScoreKind;

class TabelaArredondamento_Model_Tabela extends CoreExt_Entity
{
    protected $_data = [
        'instituicao' => null,
        'nome' => null,
        'tipoNota' => null,
        'arredondarNota' => null,
        'normalizarMedia' => null,
    ];

    protected $_references = [
        'tipoNota' => [
            'value' => 1,
            'class' => 'RegraAvaliacao_Model_Nota_TipoValor',
            'file' => 'RegraAvaliacao/Model/Nota/TipoValor.php',
        ],
    ];

    /**
     * Precisão decimal do valor da nota.
     *
     * @var int
     */
    protected $_precision = 3;

    /**
     * @var array
     */
    protected $_tabelaValores = [];

    /**
     * @see CoreExt_Entity::getDataMapper()
     */
    public function getDataMapper()
    {
        if (is_null($this->_dataMapper)) {
            $this->setDataMapper(new TabelaArredondamento_Model_TabelaDataMapper);
        }

        return parent::getDataMapper();
    }

    /**
     * @see CoreExt_Entity_Validatable::getDefaultValidatorCollection()
     */
    public function getDefaultValidatorCollection()
    {
        $instituicoes = array_keys(App_Model_IedFinder::getInstituicoes());

        // Tipo nota
        $tipoNota = RegraAvaliacao_Model_Nota_TipoValor::getInstance();
        $tipoNotas = $tipoNota->getKeys();

        // Remove "nenhum" das opções.
        unset($tipoNotas[RegraAvaliacao_Model_Nota_TipoValor::NENHUM]);

        return [
            'instituicao' => new CoreExt_Validate_Choice(['choices' => $instituicoes]),
            'nome' => new CoreExt_Validate_String(['min' => 5, 'max' => 50]),
            'tipoNota' => new CoreExt_Validate_Choice(['choices' => $tipoNotas]),
        ];
    }

    /**
     * Arredonda a nota de acordo com a tabela de valores da instância atual.
     *
     * A regra está em iEducar\Modules\EvaluationRules\Actions\RoundScore;
     * aqui só se carregam as faixas e se monta a tabela para ela.
     *
     * @return float|string|null
     */
    public function round($value, $tipoNota, $limitDecimalRound = 1, $qtdeEtapas = null)
    {
        // carrega tabela de arredondamento, caso ainda não tenha sido carregada.
        if (count($this->_tabelaValores) == 0) {
            $this->_tabelaValores = $this->getDataMapper()->findTabelaValor($this);
        }

        return (new RoundScore)(
            table: $this->toRoundingTable(),
            value: $value,
            kind: $tipoNota === null ? null : ScoreKind::tryFrom((int) $tipoNota),
            decimals: $limitDecimalRound === null ? null : (int) $limitDecimalRound,
            stages: $qtdeEtapas === null ? null : (int) $qtdeEtapas,
        );
    }

    /**
     * A tabela e as faixas carregadas, no formato do domínio novo.
     */
    public function toRoundingTable(): RoundingTable
    {
        $rows = [];

        foreach ($this->_tabelaValores as $tabelaValor) {
            $rows[] = new RoundingRow(
                // Como a entidade entrega: número quando o nome é numérico.
                name: $tabelaValor->nome,
                min: (float) $tabelaValor->valorMinimo,
                max: (float) $tabelaValor->valorMaximo,
                action: RoundingAction::tryFrom((int) $tabelaValor->get('acao')),
                exactDecimal: strval($tabelaValor->get('casaDecimalExata')),
            );
        }

        return new RoundingTable(
            gradeType: GradeType::tryFrom((int) $this->get('tipoNota')) ?? GradeType::None,
            rows: $rows,
            roundStageScores: !empty($this->get('arredondarNota')),
            normalizeAverage: $this->get('normalizarMedia') == 1,
        );
    }

    /**
     * Prevê em qual range de arredondamento de acordo com um valor esperado. A
     * definição do valor a retornar é dada por uma instância de
     * FormulaMedia_Model_Formula e um array com valores para as tokens da fórmula
     * e o valor da variável a prever. Exemplo:
     *
     * <code>
     * <?php
     * // Passa valores para as tokens disponíveis de FormulaMedia_Model_Formula
     * // e espera que o resultado do cálculo dê 6, usando como referência a
     * // variável "Rc"
     * $data = array(
     *   'formulaValues' => array(
     *     'Se' => 16,
     *     'Et' => 4,
     *     'E1' => 4,
     *     'E2' => 4,
     *     'E3' => 4,
     *     'E4' => 4,
     *     'Rc' => NULL
     *   ),
     *   'expected' => array(
     *     'var' => 'Rc',
     *     'value' => 6
     *   )
     * );
     * </code>
     *
     *
     * @return TabelaArredondamento_Model_TabelaValor|null Retorna NULL caso
     *                                                     nenhuma instância de TabelaArredondamento_Model_TabelaValor corresponda
     *                                                     ao valor esperado
     *
     * @todo Considerar o atributo valorMaximo da instância para o cálculo da
     *   fórmula. Pode ser útil para os casos de notas conceituais (Exemplo: uma
     *   nota "EP" que tem o range 5.25 a 7, sendo 6 a média de aprovação. Nesse
     *   caso somente o próximo range (se houvesse) daria o valor esperado para
     *   alcançar a média 6).
     */
    public function predictValue(FormulaMedia_Model_Formula $formula, array $data)
    {
        $values = $data['formulaValues'];
        $scale = pow(10, $this->_precision);
        $return = null;

        if (count($this->_tabelaValores) == 0) {
            $this->_tabelaValores = $this->getDataMapper()->findTabelaValor($this);
        }

        $i = 0;
        $total = count($this->_tabelaValores);

        foreach ($this->_tabelaValores as $tabelaValor) {
            $process = [];
            $values[$data['expected']['var']] = $tabelaValor->valorMinimo;
            $process[] = $values;

            // Se for o último item, verifica se a nota máxima também
            if (++$i == $total) {
                $values[$data['expected']['var']] = $tabelaValor->valorMaximo;
                $process[] = $values;
            }

            $valueRounded = $this->_getBestResultFromValuesArray($formula, $process);

            if ($valueRounded * $scale >= ($data['expected']['value'] * $scale)) {
                $return = $tabelaValor;
                break;
            }
        }

        return $return;
    }

    /**
     * @return TabelaArredondamento_Model_TabelaValor|null
     */
    protected function _getBestResultFromValuesArray(FormulaMedia_Model_Formula $formula, array $values)
    {
        $best = null;

        foreach ($values as $value) {
            $value = $formula->execFormulaMedia($value);
            // FIXME #parameters
            $rounded = $this->round($value, null);

            if (is_null($best)) {
                $best = $rounded;

                continue;
            }

            if ($best < $rounded) {
                $best = $rounded;
            }
        }

        return $rounded;
    }

    /**
     * Método finder para TabelaArredondamento_Model_TabelaValor. Wrapper simples
     * para o mesmo método de TabelaArredondamento_Model_TabelaDataMapper.
     *
     * @return array
     */
    public function findTabelaValor()
    {
        if (count($this->_tabelaValores) == 0) {
            $this->_tabelaValores = $this->getDataMapper()->findTabelaValor($this);
        }

        return $this->_tabelaValores;
    }

    /**
     * @see CoreExt_Entity::__toString()
     */
    public function __toString()
    {
        return $this->nome;
    }

    public function deleteAllValues()
    {
        $tabelaArredondamentoId = $this->_data['id'];

        if ($tabelaArredondamentoId) {
            $db = new clsBanco;
            $db->Consulta('DELETE FROM modules.tabela_arredondamento_valor '
                . 'WHERE tabela_arredondamento_id = ' . $tabelaArredondamentoId);

            return true;
        }

        return false;
    }
}
