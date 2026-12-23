<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\DisciplineScoreStatus;
use iEducar\Modules\EvaluationRules\Data\ScoreCoverage;
use iEducar\Modules\EvaluationRules\Data\ScoreRule;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Situação geral das notas a partir da situação de cada disciplina.
 *
 * Vale a situação de maior prioridade: em andamento, em exame, reprovado,
 * aprovado após exame, aprovado. Reproduz
 * Avaliacao_Service_Boletim::getSituacaoNotas(), que agora delega para cá.
 *
 * Na progressão continuada o legado fica com a situação da última disciplina
 * da lista, sem prioridade e sem olhar se faltam disciplinas. Mantido.
 */
final readonly class ResolveOverallScoreStatus
{
    /**
     * @param  list<DisciplineScoreStatus>  $disciplines
     */
    public function __invoke(ScoreRule $rule, ScoreCoverage $coverage, array $disciplines): StudentStatus
    {
        $overall = $coverage->isIncomplete() ? StudentStatus::Ongoing : StudentStatus::Approved;

        foreach ($disciplines as $discipline) {
            if ($rule->continued) {
                $overall = $discipline->status;

                continue;
            }

            if (!$discipline->required && $discipline->status === StudentStatus::Failed) {
                continue;
            }

            if ($this->priority($discipline->status) < $this->priority($overall)) {
                $overall = $discipline->status;
            }
        }

        if ($overall === StudentStatus::Failed
            && $rule->approvesByOverallAverage
            && $this->averageOf($disciplines) >= $rule->examAverage) {
            $overall = StudentStatus::Approved;
        }

        $exams = count(array_filter($disciplines, static fn (DisciplineScoreStatus $discipline): bool => $discipline->reachedExam));

        return $rule->examsToFail > 0 && $exams >= $rule->examsToFail ? StudentStatus::Failed : $overall;
    }

    private function priority(StudentStatus $status): int
    {
        return match ($status) {
            StudentStatus::Ongoing => 1,
            StudentStatus::InExam => 2,
            StudentStatus::Failed => 3,
            StudentStatus::ApprovedAfterExam => 4,
            default => 5,
        };
    }

    /**
     * @param  list<DisciplineScoreStatus>  $disciplines
     */
    private function averageOf(array $disciplines): float
    {
        $sum = 0.0;
        foreach ($disciplines as $discipline) {
            $sum += $discipline->average;
        }

        return $sum / max(count($disciplines), 1);
    }
}
