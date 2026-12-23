<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Support;

/**
 * Tokens das fórmulas de média e a troca dos tokens pelos valores.
 *
 * O código é o de FormulaMedia_Model_Formula, sem mudança de comportamento,
 * inclusive nas peculiaridades que já afetam médias calculadas:
 *
 * - a troca é textual e na ordem do array de valores, então "E1" também casa
 *   dentro de "E10" quando E1 vem antes;
 * - o preg_replace pareia padrões e valores pela posição, e não pela chave;
 * - os valores viram texto pela conversão do PHP (float com 14 algarismos
 *   significativos, null e false viram texto vazio);
 * - tokens sem valor viram 0.
 */
final class FormulaTokens
{
    /**
     * Tokens aceitos numa fórmula.
     *
     * - Se: soma das notas de todas as etapas
     * - Et: total de etapas
     * - Rc: nota da recuperação
     * - E1 a E10: nota na etapa En
     * - C1 a C10: se a etapa n é considerada
     * - RSPn, RSPSn, RSPMn: nota, soma e média da recuperação específica n
     * - operadores: / * x (alias de *) + ( ) ? : > <
     */
    public const array TOKENS = [
        'Se', 'Et', 'Rc',
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
        'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C7', 'C8', 'C9', 'C10',
        'RSP1', 'RSP2', 'RSP3', 'RSP4', 'RSP5', 'RSP6', 'RSP7', 'RSP8', 'RSP9', 'RSP10',
        'RSPS1', 'RSPS2', 'RSPS3', 'RSPS4', 'RSPS5', 'RSPS6', 'RSPS7', 'RSPS8', 'RSPS9', 'RSPS10',
        'RSPM1', 'RSPM2', 'RSPM3', 'RSPM4', 'RSPM5', 'RSPM6', 'RSPM7', 'RSPM8', 'RSPM9', 'RSPM10',
        '/', '*', 'x', '+',
        '(', ')',
        '?', ':',
        '>', '<',
    ];

    /** Tokens que recebem valores numéricos. */
    public const array NUMERIC_TOKENS = [
        'Se', 'Et', 'Rc',
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
        'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C7', 'C8', 'C9', 'C10',
        'RSP1', 'RSP2', 'RSP3', 'RSP4', 'RSP5', 'RSP6', 'RSP7', 'RSP8', 'RSP9', 'RSP10',
        'RSPS1', 'RSPS2', 'RSPS3', 'RSPS4', 'RSPS5', 'RSPS6', 'RSPS7', 'RSPS8', 'RSPS9', 'RSPS10',
        'RSPM1', 'RSPM2', 'RSPM3', 'RSPM4', 'RSPM5', 'RSPM6', 'RSPM7', 'RSPM8', 'RSPM9', 'RSPM10',
    ];

    /** Tokens de nota de etapa, candidatos a dar lugar à nota de recuperação. */
    public const array STAGE_TOKENS = [
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
    ];

    public static function isNumericToken(mixed $token): bool
    {
        return in_array($token, self::NUMERIC_TOKENS);
    }

    /**
     * Troca os tokens numéricos de uma fórmula pelos valores.
     *
     * @param  array<array-key, int|float|string|bool|null>  $values
     */
    public static function replace(
        string|int|float|null $formula,
        array $values = [],
        bool $replaceLowestStageWithRecovery = false,
    ): ?string {
        $formula = self::replaceAliases($formula);

        if ($replaceLowestStageWithRecovery && is_numeric($values['Rc'])) {
            $values = self::replaceLowestStageWithRecovery($values);
        }

        $patterns = [];
        foreach ($values as $key => $value) {
            if (self::isNumericToken($key)) {
                // Usa @ como delimitador para evitar problemas com o sinal de divisão
                $patterns[$key] = '@' . $key . '@';
            }
        }

        // Substitui os tokens. O pareamento com $values é pela posição. Cada
        // valor vira texto pela mesma conversão que o preg_replace faria
        // (null e false viram texto vazio).
        $replacements = array_map(static fn (int|float|string|bool|null $value): string => (string) $value, $values);
        $replaced = preg_replace($patterns, $replacements, $formula);

        // Zera os tokens sem valor para não dar erro na fórmula
        return self::zeroUndefinedTokens($replaced);
    }

    /**
     * Separa os parênteses com espaços e troca o alias "x" por "*".
     */
    public static function replaceAliases(string|int|float|null $formula): string
    {
        return (string) preg_replace(['/\(/', '/\)/', '/x/'], [' ( ', ' ) ', '*'], (string) $formula);
    }

    /**
     * Troca a menor nota de etapa pela nota de recuperação, se esta for maior.
     *
     * @param  array<array-key, int|float|string|bool|null>  $values
     * @return array<array-key, int|float|string|bool|null>
     */
    private static function replaceLowestStageWithRecovery(array $values): array
    {
        $lowestStage = null;

        foreach (array_reverse($values) as $key => $value) {
            if (in_array($key, self::STAGE_TOKENS)) {
                if (empty($lowestStage)) {
                    $lowestStage = $key;
                } elseif ($value < $values[$lowestStage]) {
                    $lowestStage = $key;
                }
            }
        }

        // Sem nota de etapa, $lowestStage fica null e o PHP usa a chave vazia
        // (com aviso de chave indefinida). O ?? '' só deixa isso explícito.
        if ($values['Rc'] > $values[$lowestStage ?? '']) {
            $values[$lowestStage ?? ''] = $values['Rc'];
        }

        return $values;
    }

    private static function zeroUndefinedTokens(?string $replaced): ?string
    {
        if ($replaced === null) {
            return null;
        }

        $patterns = [];
        $zeroValue = [];
        foreach (self::NUMERIC_TOKENS as $key => $value) {
            $zeroValue[] = 0;
            $patterns[$key] = '@' . $value . '@';
        }

        return preg_replace($patterns, $zeroValue, $replaced);
    }
}
