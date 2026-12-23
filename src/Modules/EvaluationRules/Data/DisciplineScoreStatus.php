<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Situação das notas de uma disciplina, para compor a situação geral.
 */
final readonly class DisciplineScoreStatus
{
    /**
     * @param  bool  $reachedExam  ficou em exame, mesmo que depois reprovada por não ter como alcançar a média
     * @param  bool  $required  falso se a disciplina é desconsiderada para a progressão
     */
    public function __construct(
        public StudentStatus $status,
        public float $average,
        public bool $reachedExam = false,
        public bool $required = true,
    ) {}
}
