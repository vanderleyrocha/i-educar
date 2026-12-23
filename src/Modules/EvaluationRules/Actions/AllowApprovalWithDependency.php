<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Actions;

use Closure;
use iEducar\Modules\EvaluationRules\Enums\StudentStatus;

/**
 * Decide se o aluno reprovado nas notas passa de ano com dependência.
 *
 * Reproduz a decisão de Avaliacao_Service_Boletim::allowsApproveWithDependence(),
 * que agora delega para cá.
 *
 * Reprovação sem nenhuma disciplina reprovada também passa: é o caso de quem
 * reprovou pelo limite de disciplinas em exame (ScoreRule::$examsToFail).
 * O legado sempre fez assim.
 */
final readonly class AllowApprovalWithDependency
{
    /**
     * @param  StudentStatus|null  $scoreStatus  situação geral das notas
     * @param  Closure(): int  $countFailedDisciplines  conta as disciplinas reprovadas; só é chamada se o resto permitir
     * @param  int  $maximumDependencies  limite de dependências da regra; 0 desliga
     * @param  bool  $isDependency  a própria matrícula já é de dependência
     * @param  bool  $isFinalGrade  a série é concluinte
     * @param  bool  $failsInFinalGrade  a instituição reprova por dependência na série concluinte
     */
    public function __invoke(
        ?StudentStatus $scoreStatus,
        Closure $countFailedDisciplines,
        int $maximumDependencies,
        bool $isDependency,
        bool $isFinalGrade,
        bool $failsInFinalGrade,
    ): bool {
        return $scoreStatus === StudentStatus::Failed
            && !$isDependency
            && !($isFinalGrade && $failsInFinalGrade)
            && $maximumDependencies !== 0
            && $countFailedDisciplines() <= $maximumDependencies;
    }
}
