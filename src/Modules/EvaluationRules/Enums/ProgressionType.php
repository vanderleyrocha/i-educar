<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Enums;

/**
 * Tipo de progressão da regra de avaliação. Mesmos valores de
 * RegraAvaliacao_Model_TipoProgressao.
 */
enum ProgressionType: int
{
    case Continued = 1;
    case AverageAndAttendance = 2;
    case AverageOnly = 3;
    case Manual = 4;
    case ManualCycle = 5;

    public function label(): string
    {
        return match ($this) {
            self::Continued => 'Continuada',
            self::AverageAndAttendance => 'Não-continuada: média e presença',
            self::AverageOnly => 'Não-continuada: somente média',
            self::Manual => 'Não-continuada manual',
            self::ManualCycle => 'Não-continuada manual (ciclo)',
        };
    }
}
