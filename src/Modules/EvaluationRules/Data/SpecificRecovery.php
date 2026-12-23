<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

/**
 * Recuperação específica de um grupo de etapas (modules.regra_avaliacao_recuperacao)
 * com a nota do aluno.
 */
final readonly class SpecificRecovery
{
    /**
     * @param  non-empty-list<int|string>  $stages  etapas recuperadas
     * @param  int|float|numeric-string|null  $score  nota da recuperação; nula se não foi lançada
     * @param  bool  $replacesLowerScore  a recuperação só vale se for melhor que as etapas
     */
    public function __construct(
        public array $stages,
        public int|float|string|null $score,
        public bool $replacesLowerScore,
    ) {}
}
