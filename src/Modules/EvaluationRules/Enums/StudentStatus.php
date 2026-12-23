<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Enums;

/**
 * Situação do aluno (pmieducar.matricula.aprovado), nas notas, nas faltas ou
 * na matrícula. Mesmos valores de App_Model_MatriculaSituacao.
 */
enum StudentStatus: int
{
    case Approved = 1;
    case Failed = 2;
    case Ongoing = 3;
    case Transferred = 4;
    case Reclassified = 5;
    case Abandoned = 6;
    case InExam = 7;
    case ApprovedAfterExam = 8;
    case ApprovedWithoutExam = 10;
    case PreRegistration = 11;
    case ApprovedWithDependency = 12;
    case ApprovedByBoard = 13;
    case FailedByAbsence = 14;
    case Deceased = 15;

    /**
     * Situações que encerram a avaliação. A lista é a de
     * App_Model_MatriculaSituacao::getSituacoesFinais().
     */
    public function isFinal(): bool
    {
        return match ($this) {
            self::Approved,
            self::Failed,
            self::ApprovedAfterExam,
            self::ApprovedWithDependency,
            self::ApprovedByBoard,
            self::FailedByAbsence => true,
            default => false,
        };
    }
}
