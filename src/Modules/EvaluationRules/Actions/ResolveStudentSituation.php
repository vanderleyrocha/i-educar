<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\StudentSituation;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Junta a situação das notas e a das faltas na situação do aluno.
 *
 * Reproduz Avaliacao_Service_Boletim::getSituacaoNotaFalta(), que agora
 * delega para cá. A equivalência é garantida para todas as entradas
 * possíveis (tests/Unit/Modules/EvaluationRules/StudentSituationTest.php).
 *
 * Situação nula é a que o legado não reconhece: nas notas, não muda nada;
 * nas faltas, mantém o aluno em andamento.
 */
final readonly class ResolveStudentSituation
{
    /**
     * @param  bool  $hasExamAverage  a regra tem média de recuperação (exame final)
     * @param  bool  $usesScore  a regra usa nota
     */
    public function __invoke(
        ?StudentStatus $score,
        ?StudentStatus $absence,
        bool $hasExamAverage,
        bool $usesScore,
    ): StudentSituation {
        $approved = !in_array($score, [StudentStatus::Ongoing, StudentStatus::InExam, StudentStatus::Failed], true);

        return new StudentSituation(
            approved: $approved && $absence !== StudentStatus::Ongoing,
            ongoing: match ($absence) {
                StudentStatus::Approved => $this->scoreIsOngoing($score),
                StudentStatus::Failed => $hasExamAverage && $this->awaitsScore($score, $usesScore),
                default => true,
            },
            inExam: in_array($score, [StudentStatus::ApprovedAfterExam, StudentStatus::InExam], true),
            approvedWithDependency: $score === StudentStatus::ApprovedWithDependency,
            failedByAbsence: $absence === StudentStatus::Failed,
        );
    }

    private function scoreIsOngoing(?StudentStatus $score): bool
    {
        return $score === StudentStatus::Ongoing || $score === StudentStatus::InExam;
    }

    /**
     * Retido por falta numa regra com exame final: a situação só fecha depois
     * de todas as notas, para ainda permitir lançar a nota do exame.
     */
    private function awaitsScore(?StudentStatus $score, bool $usesScore): bool
    {
        if ($score === StudentStatus::InExam) {
            return true;
        }

        return $usesScore && !($score?->isFinal() ?? false);
    }
}
