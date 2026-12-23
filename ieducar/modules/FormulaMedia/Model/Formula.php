<?php

use iEducar\Modules\EvaluationRules\Actions\EvaluateAverageFormula;
use iEducar\Modules\EvaluationRules\Data\AverageFormula;
use iEducar\Modules\EvaluationRules\Support\FormulaTokens;

class FormulaMedia_Model_Formula extends CoreExt_Entity
{
    /**
     * Atributos do model.
     *
     * @var array
     */
    protected $_data = [
        'instituicao' => null,
        'nome' => null,
        'formulaMedia' => null,
        'tipoFormula' => null,
        'substituiMenorNotaRc' => null,
    ];

    /**
     * Referências.
     *
     * @var array
     */
    protected $_references = [
        'tipoFormula' => [
            'value' => FormulaMedia_Model_TipoFormula::MEDIA_FINAL,
            'class' => 'FormulaMedia_Model_TipoFormula',
            'file' => 'FormulaMedia/Model/TipoFormula.php',
        ],
    ];

    /**
     * Retorna os tokens permitidos para uma fórmula.
     *
     * @return array
     */
    public function getTokens()
    {
        return FormulaTokens::TOKENS;
    }

    /**
     * Verifica se um token pode receber um valor numérico.
     *
     * @param string $token
     * @return bool
     */
    public function isNumericToken($token)
    {
        return FormulaTokens::isNumericToken($token);
    }

    /**
     * Substitui os tokens numéricos de uma fórmula, através de um array
     * associativo.
     *
     * <code>
     * <?php
     * $values = array(
     *   'E1' => 5,
     *   'E2' => 7,
     *   'E3' => 8,
     *   'E4' => 10,
     *   'Et' => 4,
     *   'Rc' => 0,
     *   'Se' => 30
     * );
     *
     * $formula = $formulaModel->replaceTokens($formulaModel->formulaMedia, $values);
     * </code>
     *
     * @param string $formula
     * @param array  $values
     * @return string
     */
    public function replaceTokens($formula, $values = [])
    {
        return FormulaTokens::replace($formula, $values, (bool) $this->substituiMenorNotaRc);
    }

    /**
     * Troca os tokens de alias pelos usados durante a execução da fórmula.
     *
     * @param string $formula
     * @return string
     */
    public function replaceAliasTokens($formula)
    {
        return FormulaTokens::replaceAliases($formula);
    }

    /**
     * Calcula a fórmula com os valores informados, sem eval.
     *
     * @see EvaluateAverageFormula
     *
     * @return int|float|bool|null
     */
    public function execFormulaMedia(array $values = [])
    {
        return (new EvaluateAverageFormula)($this->toAverageFormula(), $values);
    }

    /**
     * A fórmula como DTO do domínio de regras de avaliação.
     */
    public function toAverageFormula(): AverageFormula
    {
        return new AverageFormula(
            expression: $this->formulaMedia,
            replaceLowestStageWithRecovery: (bool) $this->substituiMenorNotaRc,
        );
    }

    /**
     * @see CoreExt_Entity_Validatable::getDefaultValidatorCollection()
     *
     * @return array
     */
    public function getDefaultValidatorCollection()
    {
        $instituicoes = array_keys(App_Model_IedFinder::getInstituicoes());
        $tipoFormula = FormulaMedia_Model_TipoFormula::getInstance();

        // Se for de recuperação, inclui o token "Rc" como permitido.

        $formulaValidatorOptions = [];

        if ($this->get('tipoFormula') == FormulaMedia_Model_TipoFormula::MEDIA_RECUPERACAO) {
            $formulaValidatorOptions = ['excludeToken' => null];
        }

        return [
            'instituicao' => new CoreExt_Validate_Choice(['choices' => $instituicoes]),
            'nome' => new CoreExt_Validate_String(['min' => 5, 'max' => 50]),
            'formulaMedia' => new FormulaMedia_Validate_Formula($formulaValidatorOptions),
            'tipoFormula' => new CoreExt_Validate_Choice(['choices' => $tipoFormula->getKeys()]),
        ];
    }

    /**
     * @see CoreExt_Entity::__toString()
     */
    public function __toString()
    {
        return $this->nome . ': <br />' . $this->formulaMedia;
    }
}
