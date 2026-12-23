<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use Error;
use iEducar\Modules\EvaluationRules\Data\AverageFormula;
use iEducar\Modules\EvaluationRules\Support\ArithmeticExpression;
use iEducar\Modules\EvaluationRules\Support\FormulaTokens;
use ParseError;

/**
 * Calcula uma fórmula de média ou de recuperação com as notas do aluno.
 *
 * Reproduz FormulaMedia_Model_Formula::execFormulaMedia(), que agora delega
 * para cá, sem o eval(): os tokens são trocados pelos valores como antes
 * (FormulaTokens) e a expressão resultante é avaliada por
 * ArithmeticExpression. O resultado é o mesmo, inclusive o tipo (int, float
 * ou bool), o que é garantido por teste diferencial contra o código antigo
 * (tests/Unit/Modules/EvaluationRules/EvaluateAverageFormulaTest.php).
 *
 * Valores esperados em $values: Se (soma das etapas), Et (total de etapas),
 * Rc (recuperação), E1..E10, C1..C10, RSPn, RSPSn e RSPMn.
 */
final readonly class EvaluateAverageFormula
{
    /**
     * @param  array<array-key, int|float|string|bool|null>  $values
     *
     * @throws ParseError quando a fórmula não é válida
     * @throws Error quando o cálculo falha (por exemplo, divisão por zero)
     */
    public function __invoke(AverageFormula $formula, array $values = []): int|float|bool|null
    {
        $code = FormulaTokens::replace(
            $formula->expression,
            $values,
            $formula->replaceLowestStageWithRecovery,
        );

        return ArithmeticExpression::evaluate($code ?? '');
    }
}
