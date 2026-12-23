<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Data\StudentSituation;
use iEducar\Modules\EvaluationRules\Enums\ProgressionType;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Decide a situação da matrícula a partir da situação do aluno no boletim.
 *
 * Reproduz a decisão de Avaliacao_Service_Boletim::promover(), que agora
 * delega para cá. A equivalência é garantida para todas as entradas
 * possíveis (tests/Unit/Modules/EvaluationRules/StudentSituationTest.php).
 *
 * As progressões não continuadas decidem todas do mesmo jeito. No legado
 * eram dois ramos escritos de formas diferentes com o mesmo resultado; a
 * diferença entre elas está antes, no cálculo da situação das faltas.
 */
final readonly class ResolveRegistrationStatus
{
    /**
     * @param  bool  $approveByAttendanceAfterExam  a regra aprova pela frequência quem não atinge a média do exame
     */
    public function __invoke(
        ProgressionType $progression,
        StudentSituation $situation,
        bool $approveByAttendanceAfterExam,
    ): StudentStatus {
        return match (true) {
            $situation->ongoing => StudentStatus::Ongoing,
            $progression === ProgressionType::Continued => StudentStatus::Approved,
            $situation->failedByAbsence => $situation->approved ? StudentStatus::FailedByAbsence : StudentStatus::Failed,
            !$situation->approved => $approveByAttendanceAfterExam ? StudentStatus::Approved : StudentStatus::Failed,
            $situation->approvedWithDependency => StudentStatus::ApprovedWithDependency,
            default => StudentStatus::Approved,
        };
    }
}
