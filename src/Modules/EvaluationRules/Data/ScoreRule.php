<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Data;

/**
 * O que a regra de avaliação define sobre a situação das notas.
 *
 * As médias chegam como a entidade legada as entrega (número, texto ou nulo)
 * e são comparadas com os operadores do PHP, para uma regra sem média
 * preenchida continuar se comportando como antes.
 */
final readonly class ScoreRule
{
    /**
     * @param  bool  $continued  progressão continuada: não reprova por nota
     * @param  bool  $hasExamFormula  tem exame final (fórmula de recuperação)
     * @param  bool  $approvesByAttendanceAfterExam  aprova pela frequência quem não atinge a média do exame
     * @param  bool  $approvesByOverallAverage  aprova o reprovado cuja média entre as disciplinas atinge a do exame
     * @param  int  $examsToFail  reprova a partir desta quantidade de disciplinas em exame; 0 desliga
     */
    public function __construct(
        public int|float|string|null $average,
        public int|float|string|null $examAverage,
        public bool $continued = false,
        public bool $hasExamFormula = false,
        public bool $approvesByAttendanceAfterExam = false,
        public bool $approvesByOverallAverage = false,
        public int $examsToFail = 0,
    ) {}
}
