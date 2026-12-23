<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\ScoreEntry;
use iEducar\Modules\EvaluationRules\Data\ScoreRule;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Situação de uma média, da disciplina ou geral, pela regra de avaliação.
 *
 * Reproduz as decisões de Avaliacao_Service_Boletim::getSituacaoNotas(), que
 * agora delega para cá (testes em
 * tests/Unit/Modules/EvaluationRules/ScoreAndAbsenceStatusTest.php).
 */
final readonly class ResolveScoreStatus
{
    public function __invoke(ScoreRule $rule, ScoreEntry $entry): StudentStatus
    {
        if ($entry->isAtLastStage() && $entry->average < $rule->average) {
            return $rule->hasExamFormula && $entry->examAllowed ? StudentStatus::InExam : StudentStatus::Failed;
        }

        if ($entry->isAfterExam() && $entry->average < $rule->examAverage) {
            return $rule->approvesByAttendanceAfterExam ? StudentStatus::ApprovedAfterExam : StudentStatus::Failed;
        }

        if ($entry->isAfterExam() && $entry->average >= $rule->examAverage && $rule->hasExamFormula) {
            return StudentStatus::ApprovedAfterExam;
        }

        return $entry->isPending() && $entry->required ? StudentStatus::Ongoing : StudentStatus::Approved;
    }
}
