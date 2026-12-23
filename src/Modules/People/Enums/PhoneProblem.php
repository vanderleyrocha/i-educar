<?php

declare(strict_types=1);

namespace iEducar\Modules\People\Enums;

/**
 * Por que um telefone informado numa tela não é aceito.
 */
enum PhoneProblem
{
    case MissingAreaCode;
    case MissingNumber;
    case InvalidAreaCode;
    case InvalidNumber;

    /**
     * @param  string  $field  nome do telefone na tela, como "Celular"
     */
    public function message(string $field): string
    {
        return match ($this) {
            self::MissingAreaCode => "O campo: DDD, deve ser preenchido quando o {$field} estiver preenchido.",
            self::MissingNumber => "O campo: {$field}, deve ser preenchido quando o DDD estiver preenchido.",
            self::InvalidAreaCode => 'O campo: DDD não pode conter apenas zeros.',
            self::InvalidNumber => "O campo: {$field} não pode conter apenas zeros.",
        };
    }
}
