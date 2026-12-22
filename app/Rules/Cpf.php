<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * CPF válido pelos dígitos verificadores. Aceita com ou sem máscara
 * (000.000.000-00 ou 00000000000) e recusa sequências repetidas (111.111.111-11).
 */
final readonly class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !self::isValid($value)) {
            $fail('Informe um CPF válido, com 11 dígitos.');
        }
    }

    public static function isValid(string $cpf): bool
    {
        if (preg_match('/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/', $cpf) !== 1) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $cpf) ?? '';

        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        for ($length = 9; $length < 11; $length++) {
            $sum = 0;

            for ($position = 0; $position < $length; $position++) {
                $sum += (int) $digits[$position] * ($length + 1 - $position);
            }

            $check = ($sum * 10) % 11 % 10;

            if ($check !== (int) $digits[$length]) {
                return false;
            }
        }

        return true;
    }

    /** Só os 11 dígitos, para gravar. */
    public static function digits(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf) ?? '';
    }
}
