<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\LegacyAverageFormula;
use iEducar\Modules\EvaluationRules\Support\ArithmeticExpression;
use iEducar\Modules\EvaluationRules\Support\FormulaTokens;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Confere se as fórmulas de média gravadas são aceitas pelo avaliador que
 * substituiu o eval().
 *
 * O avaliador aceita tudo o que o validador do cadastro sempre aceitou. Uma
 * fórmula gravada por fora do cadastro (direto no banco, por exemplo) pode
 * usar algo que o eval executava e o avaliador recusa. Rode antes de
 * atualizar e corrija pelo cadastro as fórmulas listadas.
 */
#[Description('Confere se as fórmulas de média gravadas são aceitas pelo avaliador sem eval')]
#[Signature('evaluation:check-formulas')]
class CheckAverageFormulasCommand extends Command
{
    public function handle(): int
    {
        // Como o validador do cadastro: todo token vale 1.
        $values = array_fill_keys(FormulaTokens::NUMERIC_TOKENS, 1);
        $rejected = [];
        $total = 0;

        foreach (LegacyAverageFormula::query()->orderBy('id')->cursor() as $formula) {
            $total++;
            $expression = $formula->getAttribute('formula_media');

            try {
                ArithmeticExpression::evaluate((string) FormulaTokens::replace($expression, $values));
            } catch (Throwable $error) {
                $rejected[] = [$formula->getKey(), $formula->getAttribute('nome'), $expression, $error->getMessage()];
            }
        }

        if ($rejected === []) {
            $this->info("As {$total} fórmulas de média são aceitas.");

            return self::SUCCESS;
        }

        $this->error(count($rejected) . " de {$total} fórmulas não são aceitas. Corrija-as no cadastro de fórmulas de média:");
        $this->table(['ID', 'Nome', 'Fórmula', 'Erro'], $rejected);

        return self::FAILURE;
    }
}
