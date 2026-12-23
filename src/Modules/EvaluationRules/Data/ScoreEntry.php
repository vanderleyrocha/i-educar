<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

/**
 * Média lançada, de uma disciplina ou geral, e até que etapa ela vai.
 */
final readonly class ScoreEntry
{
    public const string EXAM_STAGE = 'Rc';

    /**
     * @param  int|float|string|null  $stage  última etapa com nota, ou "Rc" depois do exame
     * @param  int|float|string|null  $lastStage  última etapa da disciplina; nula se o aluno é dispensado de todas
     * @param  bool  $examAllowed  falso se a disciplina já tem situação aprovada ou reprovada gravada
     * @param  bool  $required  falso se a disciplina é desconsiderada para a progressão
     */
    public function __construct(
        public int|float|string|null $average,
        public int|float|string|null $stage,
        public int|float|string|null $lastStage,
        public bool $examAllowed = true,
        public bool $required = true,
    ) {}

    public function isAfterExam(): bool
    {
        return (string) $this->stage === self::EXAM_STAGE;
    }

    public function isAtLastStage(): bool
    {
        return $this->stage == $this->lastStage;
    }

    /** Ainda faltam etapas a lançar. */
    public function isPending(): bool
    {
        return $this->stage < $this->lastStage && !$this->isAfterExam();
    }
}
