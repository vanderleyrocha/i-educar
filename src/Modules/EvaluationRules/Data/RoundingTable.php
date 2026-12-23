<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

use iEducar\Modules\EvaluationRules\Enums\GradeType;

/**
 * Tabela de arredondamento (modules.tabela_arredondamento) com as faixas, na
 * ordem em que o banco as devolve: a ordem muda o resultado, porque as
 * faixas são percorridas em sequência.
 */
final readonly class RoundingTable
{
    /**
     * @param  list<RoundingRow>  $rows
     */
    public function __construct(
        public GradeType $gradeType,
        public array $rows = [],
        public bool $roundStageScores = false,
        public bool $normalizeAverage = false,
    ) {}
}
