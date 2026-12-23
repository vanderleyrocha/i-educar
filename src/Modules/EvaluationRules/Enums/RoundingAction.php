<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Enums;

/**
 * O que a tabela de arredondamento numérica faz com uma nota cuja casa
 * decimal é a da faixa. Os valores são os gravados no banco
 * (TabelaArredondamento_Model_TipoArredondamentoMedia).
 */
enum RoundingAction: int
{
    case DoNotRound = 0;
    case RoundDown = 1;
    case RoundUp = 2;
    case RoundToSpecificDecimal = 3;

    public function label(): string
    {
        return match ($this) {
            self::DoNotRound => 'Não utilizar arredondamento para esta casa decimal',
            self::RoundDown => 'Arredondar para o número inteiro imediatamente inferior',
            self::RoundUp => 'Arredondar para o número inteiro imediatamente superior',
            self::RoundToSpecificDecimal => 'Arredondar para a casa decimal específica',
        };
    }
}
