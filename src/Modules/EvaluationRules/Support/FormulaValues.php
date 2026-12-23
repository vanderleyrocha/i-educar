<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Support;

use iEducar\Modules\EvaluationRules\Data\SpecificRecovery;

/**
 * Monta os valores dos tokens das fórmulas de média (ver FormulaTokens) a
 * partir das notas do aluno.
 *
 * O código é o de Avaliacao_Service_Boletim, sem mudança de resultado. A
 * ordem das chaves faz parte dele: a troca de tokens é textual e na ordem do
 * array, então "E1" antes de "E10" muda a média.
 */
final class FormulaValues
{
    /**
     * Valores para a média da disciplina.
     *
     * @param  array<array-key, int|float|null>  $scores  nota por etapa; "Rc" é a do exame e não entra na soma
     * @param  int  $stages  etapas que a disciplina cursa
     * @param  int  $divisor  etapas que contam na média: as cursadas menos as dispensadas
     * @param  array<array-key, int|string>  $exemptedStages  etapas dispensadas
     * @return array<array-key, int|float|null>
     */
    public static function forAverage(array $scores, int $stages, int $divisor, array $exemptedStages = []): array
    {
        $values = array_merge(['Se' => 0, 'Et' => $divisor], self::consideredStages($stages, $exemptedStages));

        return self::addScores($values, $scores);
    }

    /**
     * Valores para prever a nota do exame.
     *
     * Difere de forAverage() em dois pontos, que o legado sempre teve: "Et" é
     * o total de etapas do calendário, sem descontar dispensas nem etapas
     * específicas da disciplina, e a soma inclui a nota do exame, se houver.
     *
     * @param  array<array-key, int|float|null>  $scores  nota por etapa
     * @param  int  $stages  etapas que a disciplina cursa
     * @param  int|float|null  $calendarStages  etapas do calendário
     * @param  array<array-key, int|string>  $exemptedStages  etapas dispensadas
     * @return array<array-key, int|float|null>
     */
    public static function forExamPrediction(array $scores, int $stages, int|float|null $calendarStages, array $exemptedStages = []): array
    {
        $values = array_merge(
            ['Se' => array_sum($scores), 'Et' => $calendarStages, 'Rc' => null],
            self::consideredStages($stages, $exemptedStages),
        );

        foreach ($scores as $stage => $score) {
            $values['E' . $stage] = $score;
        }

        return $values;
    }

    /**
     * Acrescenta as notas por etapa e soma as das etapas regulares.
     *
     * @param  array<array-key, int|float|null>  $values
     * @param  array<array-key, int|float|null>  $scores
     * @return array<array-key, int|float|null>
     */
    public static function addScores(array $values, array $scores): array
    {
        foreach ($scores as $stage => $score) {
            if (is_numeric($stage)) {
                $values['E' . $stage] = $score;
                $values['Se'] = ($values['Se'] ?? 0) + $score;

                continue;
            }

            $values[$stage] = $score;
        }

        return $values;
    }

    /**
     * Acrescenta as recuperações específicas (RSPn, RSPMn e RSPSn) e refaz a
     * soma "Se" com elas. Sem recuperações, nada muda.
     *
     * - RSPn: nota da recuperação n, só se foi lançada
     * - RSPMn: média das etapas com a recuperação
     * - RSPSn: soma das etapas ou a nota da recuperação
     *
     * @param  array<array-key, int|float|null>  $values
     * @param  list<SpecificRecovery>  $recoveries
     * @return array<array-key, int|float|string|null>
     */
    public static function withSpecificRecoveries(array $values, array $recoveries): array
    {
        if ($recoveries === []) {
            return $values;
        }

        $total = 0;

        foreach ($recoveries as $index => $recovery) {
            $number = $index + 1;
            $count = count($recovery->stages);
            $score = $recovery->score;

            // Etapa da regra ainda sem nota lançada entra como zero na soma
            $sum = 0;
            foreach ($recovery->stages as $stage) {
                $sum += $values['E' . $stage] ?? 0;
            }
            $average = $sum / $count;

            if ($score === null) {
                $total += $sum;
                $values['RSPM' . $number] = $average;
                $values['RSPS' . $number] = $sum;

                continue;
            }

            $always = !$recovery->replacesLowerScore;
            $combined = ($average + $score) / 2;

            $total += match (true) {
                $always => $score,
                $score > $average => $score * $count,
                default => $sum,
            };
            $values['RSP' . $number] = $score;
            $values['RSPM' . $number] = $always || $combined > $average ? $combined : $average;
            $values['RSPS' . $number] = $always || $score > $sum ? $score : $sum;
        }

        $values['Se'] = $total;

        return $values;
    }

    /**
     * Cn vale 1 se a etapa n conta e 0 se o aluno é dispensado dela, caso em
     * que En também começa em 0.
     *
     * @param  array<array-key, int|string>  $exemptedStages
     * @return array<string, int>
     */
    private static function consideredStages(int $stages, array $exemptedStages): array
    {
        $considered = [];

        for ($stage = 1; $stage <= $stages; $stage++) {
            $exempted = in_array($stage, $exemptedStages);
            $considered['C' . $stage] = $exempted ? 0 : 1;

            if ($exempted) {
                $considered['E' . $stage] = 0;
            }
        }

        return $considered;
    }
}
