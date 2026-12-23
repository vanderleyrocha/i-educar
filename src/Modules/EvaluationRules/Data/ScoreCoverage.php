<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

/**
 * Quantas disciplinas têm média lançada e quantas deveriam ter.
 */
final readonly class ScoreCoverage
{
    /**
     * @param  int  $launched  disciplinas com média
     * @param  int  $launchedRequired  idem, só as que contam para a progressão
     * @param  int  $expectedRequired  disciplinas que contam para a progressão
     * @param  int  $enrolled  disciplinas da matrícula
     * @param  int|null  $expectedInBulletin  disciplinas carregadas no boletim; nulo ao calcular a situação geral da matrícula
     * @param  bool  $disciplinesPerStage  a regra define as disciplinas de cada etapa
     */
    public function __construct(
        public int $launched,
        public int $launchedRequired,
        public int $expectedRequired,
        public int $enrolled,
        public ?int $expectedInBulletin,
        public bool $disciplinesPerStage,
    ) {}

    public function isIncomplete(): bool
    {
        if ($this->launchedRequired === 0 && $this->enrolled > 0) {
            return true;
        }

        $missingRequired = $this->launchedRequired < $this->expectedRequired;

        if ($this->disciplinesPerStage && ($this->launched === 0 || $missingRequired)) {
            return true;
        }

        if ($this->expectedInBulletin === null) {
            return $missingRequired;
        }

        return !$this->disciplinesPerStage
            && ($this->launched === 0 || $this->launched !== $this->expectedInBulletin);
    }
}
