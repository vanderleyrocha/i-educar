<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\AverageFormula;

/**
 * Prevê a menor nota de exame que leva o aluno à média.
 *
 * Testa as notas de uma em uma (ou de décimo em décimo) na fórmula de
 * recuperação. Reproduz Avaliacao_Service_Boletim::preverNotaRecuperacao(),
 * que agora delega para cá.
 */
final readonly class PredictExamScore
{
    public function __construct(private EvaluateAverageFormula $evaluate = new EvaluateAverageFormula) {}

    /**
     * @param  array<array-key, int|float|string|bool|null>  $values  valores da fórmula, sem a nota do exame
     * @param  int|float|string|null  $maximumScore  nota máxima do exame
     * @param  int|float|string|null  $examAverage  média a alcançar
     * @param  bool  $wholeScores  a regra não usa casas decimais
     * @return int|float|string a nota, ou "+" e a nota máxima quando nem ela alcança a média
     */
    public function __invoke(
        AverageFormula $formula,
        array $values,
        int|float|string|null $maximumScore,
        int|float|string|null $examAverage,
        bool $wholeScores = false,
    ): int|float|string {
        $increment = $wholeScores ? 1 : 0.1;

        for ($score = $increment; $score <= $maximumScore; $score = round($score + $increment, 1)) {
            $values['Rc'] = $score;

            if (($this->evaluate)($formula, $values) >= $examAverage) {
                return $score;
            }
        }

        return "+{$maximumScore}";
    }
}
