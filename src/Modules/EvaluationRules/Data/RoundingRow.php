<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

use iEducar\Modules\EvaluationRules\Enums\RoundingAction;

/**
 * Uma faixa da tabela de arredondamento (modules.tabela_arredondamento_valor).
 *
 * - Tabela conceitual: a faixa vai de $min a $max e a nota vira $name
 *   (por exemplo "B").
 * - Tabela numérica: $name é a casa decimal (por exemplo "5" ou "25") e
 *   $action diz o que fazer com a nota que termina nela.
 *
 * $name é número quando o nome é numérico ("9" vira 9.0, "05" vira 5.0) e
 * texto nos demais casos, como a entidade legada (CoreExt_Entity) entrega:
 * isso muda tanto a comparação da casa decimal quanto o que a nota
 * conceitual devolve. Fica nulo quando está nulo no banco: o legado compara
 * "0 == null", que é verdadeiro, e converter para texto vazio mudaria o
 * resultado.
 */
final readonly class RoundingRow
{
    public function __construct(
        public int|float|string|null $name,
        public float $min = 0.0,
        public float $max = 0.0,
        public ?RoundingAction $action = null,
        public string $exactDecimal = '',
    ) {}
}
