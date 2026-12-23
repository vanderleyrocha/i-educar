<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

/**
 * Fórmula de média ou de recuperação (modules.formula_media).
 *
 * A expressão chega como a entidade legada a entrega: a CoreExt_Entity
 * converte para float os atributos numéricos sem tipo declarado, então uma
 * fórmula "010" chega como 10.0. Manter esse valor é o que preserva o
 * resultado das fórmulas já gravadas.
 */
final readonly class AverageFormula
{
    public function __construct(
        public string|int|float|null $expression,
        public bool $replaceLowestStageWithRecovery = false,
    ) {}
}
