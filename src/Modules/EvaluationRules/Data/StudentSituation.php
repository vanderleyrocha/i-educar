<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Situação do aluno (ou de um componente) depois de juntar notas e faltas.
 *
 * Os indicadores não são exclusivos: um aluno pode estar com média aprovada
 * e retido por falta, por exemplo.
 */
final readonly class StudentSituation
{
    public function __construct(
        public bool $approved = true,
        public bool $ongoing = false,
        public bool $inExam = false,
        public bool $approvedWithDependency = false,
        public bool $failedByAbsence = false,
    ) {}

    /**
     * Situação única que resume os indicadores. A ordem é a regra: reprovado
     * pela média vem antes de reprovado por falta, e aprovado após exame vem
     * antes de aprovado com dependência.
     */
    public function status(): StudentStatus
    {
        if ($this->ongoing) {
            return $this->inExam ? StudentStatus::InExam : StudentStatus::Ongoing;
        }

        return match (true) {
            !$this->approved => StudentStatus::Failed,
            $this->failedByAbsence => StudentStatus::FailedByAbsence,
            $this->inExam => StudentStatus::ApprovedAfterExam,
            $this->approvedWithDependency => StudentStatus::ApprovedWithDependency,
            default => StudentStatus::Approved,
        };
    }
}
