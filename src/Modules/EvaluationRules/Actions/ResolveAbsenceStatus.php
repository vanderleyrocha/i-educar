<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Situação das faltas, de uma disciplina ou geral, pela presença do aluno.
 *
 * Reproduz as decisões de Avaliacao_Service_Boletim::getSituacaoFaltas(), que
 * agora delega para cá.
 */
final readonly class ResolveAbsenceStatus
{
    /**
     * @param  int|float  $attendance  presença, em porcentagem
     * @param  int|float|string|null  $minimumAttendance  presença mínima da regra, como a entidade legada a entrega
     * @param  bool  $complete  todas as etapas foram lançadas
     * @param  bool  $ignoresAttendance  a regra desconsidera o lançamento de frequência
     * @param  bool  $failsByAbsence  a progressão da regra permite reprovar por falta
     */
    public function __invoke(
        int|float $attendance,
        int|float|string|null $minimumAttendance,
        bool $complete,
        bool $ignoresAttendance,
        bool $failsByAbsence = true,
    ): StudentStatus {
        return match (true) {
            $ignoresAttendance => StudentStatus::Approved,
            !$complete => StudentStatus::Ongoing,
            !$failsByAbsence, $attendance >= $minimumAttendance => StudentStatus::Approved,
            default => StudentStatus::Failed,
        };
    }
}
