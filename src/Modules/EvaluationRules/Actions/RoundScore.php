<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\RoundingTable;
use iEducar\Modules\EvaluationRules\Enums\GradeType;
use iEducar\Modules\EvaluationRules\Enums\RoundingAction;
use iEducar\Modules\EvaluationRules\Enums\ScoreKind;
use InvalidArgumentException;

/**
 * Arredonda uma nota pela tabela de arredondamento da regra de avaliação.
 *
 * Reproduz exatamente TabelaArredondamento_Model_Tabela::round(), que agora
 * delega para cá. O comportamento é garantido por um teste diferencial
 * contra uma cópia do algoritmo legado
 * (tests/Unit/Modules/EvaluationRules/RoundScoreTest.php). Não "corrija"
 * nada aqui sem decidir antes, com quem conhece a regra, se a nota de alunos
 * já avaliados pode mudar.
 *
 * - Nota numérica: a nota é truncada em $decimals casas; depois, para cada
 *   faixa cuja casa decimal ($name) é igual à da nota, aplica a ação
 *   (arredondar para baixo, para cima ou para uma casa decimal específica).
 *   Notas de etapa só passam pela tabela se ela "arredonda nota da etapa".
 * - Nota conceitual: a nota vira o nome da faixa em que cai (escala de 3
 *   casas). A média pode ser dividida pela quantidade de etapas antes.
 * - Sem faixas, ou com outro tipo de nota, só trunca.
 */
final readonly class RoundScore
{
    /** Casas decimais usadas para comparar notas conceituais com as faixas. */
    private const int CONCEPTUAL_PRECISION = 3;

    /**
     * @param  ScoreKind|null  $kind  nota de etapa, média ou nenhum (previsão de nota)
     * @param  int|null  $decimals  casas decimais da nota (nulo = 1)
     * @param  int|null  $stages  quantidade de etapas, para normalizar a média conceitual
     * @return int|float|string|null número (tabela numérica ou sem faixas) ou nome da faixa (conceitual)
     */
    public function __invoke(
        RoundingTable $table,
        int|float|string $value,
        ?ScoreKind $kind = null,
        ?int $decimals = 1,
        ?int $stages = null,
    ): int|float|string|null {
        $decimals ??= 1;
        $result = self::truncate($value, $decimals);

        if ($table->rows === []) {
            return $result;
        }

        // Nota de etapa numérica só é arredondada pela tabela quando a tabela
        // pede ("Arredondar nota da etapa").
        if ($table->gradeType === GradeType::Numeric && $kind === ScoreKind::Stage && !$table->roundStageScores) {
            return $result;
        }

        return match ($table->gradeType) {
            GradeType::Conceptual => self::conceptual($table, $value, $kind, $decimals, $stages),
            GradeType::Numeric => self::numeric($table, $result),
            default => $result,
        };
    }

    private static function conceptual(RoundingTable $table, int|float|string $value, ?ScoreKind $kind, int $decimals, ?int $stages): int|float|string|null
    {
        // A média conceitual pode ser a soma das etapas: normaliza dividindo
        // pela quantidade de etapas.
        if ($kind === ScoreKind::Average && $table->normalizeAverage && $stages > 0) {
            $value = self::truncate((float) $value / $stages, $decimals);
        }

        $scale = 10 ** self::CONCEPTUAL_PRECISION;
        $scaled = floor((float) $value * $scale);
        $name = null;

        // Sem faixa correspondente, fica o nome da última faixa (como no legado).
        foreach ($table->rows as $row) {
            $name = $row->name;

            if ($scaled >= $row->min * $scale && $scaled <= $row->max * $scale) {
                break;
            }
        }

        return $name;
    }

    private static function numeric(RoundingTable $table, float $result): float
    {
        // Todas as faixas são percorridas, em ordem: depois de uma ação, a
        // casa decimal da nota pode mudar e casar com uma faixa seguinte.
        foreach ($table->rows as $row) {
            $parts = explode('.', (string) $result);
            $integer = $parts[0];
            $decimal = array_key_exists(1, $parts) ? $parts[1] : 0;

            // Comparação frouxa de propósito, como no legado: "05" == "5" e
            // 0 == null são verdadeiros.
            if ($decimal != $row->name) {
                continue;
            }

            $result = match ($row->action) {
                RoundingAction::RoundDown => floor($result),
                RoundingAction::RoundUp => ceil($result),
                RoundingAction::RoundToSpecificDecimal => (float) ($integer . '.' . $row->exactDecimal),
                default => $result,
            };
        }

        return $result;
    }

    /**
     * Trunca (não arredonda) em $decimals casas, cortando a representação em
     * texto do número, como Portabilis_Utils_Float::limitDecimal(): 7.96 com
     * 1 casa vira 7.9. Usa o separador decimal da locale, como o legado.
     */
    private static function truncate(int|float|string $value, int $decimals): float
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Value must be numeric!');
        }

        if (is_int($value)) {
            return (float) $value;
        }

        $decimalPoint = localeconv()['decimal_point'] ?: '.';
        $digits = explode($decimalPoint, (string) $value);
        $digits[1] = substr((string) ($digits[1] ?? 0), 0, $decimals);

        return (float) ($digits[0] . '.' . $digits[1]);
    }
}
