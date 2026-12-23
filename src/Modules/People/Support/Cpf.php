<?php

declare(strict_types=1);

namespace iEducar\Modules\People\Support;

/**
 * Validação e máscara de CPF.
 *
 * Fonte única das regras que estavam repetidas em validaCPF(), int2CPF()
 * (funcoes.inc.php) e Portabilis_Utils_Validation::validatesCpf(), que agora
 * delegam para cá.
 *
 * O banco guarda o CPF como número (cadastro.fisica.cpf), sem os zeros à
 * esquerda: use mask() para exibi-lo.
 */
final class Cpf
{
    private const int LENGTH = 11;

    /**
     * Confere a quantidade de dígitos e os verificadores. Aceita com ou sem
     * máscara, mas exige os zeros à esquerda.
     */
    public static function isValid(string $cpf): bool
    {
        $digits = (string) preg_replace('/[^0-9]/', '', $cpf);

        // Dígitos todos iguais passam na conta, mas não são CPFs
        if (strlen($digits) !== self::LENGTH || $digits === str_repeat($digits[0], self::LENGTH)) {
            return false;
        }

        return self::checkDigit($digits, 9) === (int) $digits[9]
            && self::checkDigit($digits, 10) === (int) $digits[10];
    }

    /**
     * Coloca os zeros à esquerda e a máscara no número gravado, sem validar.
     * Vazio vira 000.000.000-00.
     */
    public static function mask(int|float|string|null $number): string
    {
        $number = (string) $number;
        $digits = str_repeat('0', self::LENGTH - strlen($number)) . $number;

        return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
    }

    /**
     * Dígito verificador da posição informada, calculado com os anteriores.
     */
    private static function checkDigit(string $digits, int $position): int
    {
        $sum = 0;

        for ($index = 0; $index < $position; $index++) {
            $sum += (int) $digits[$index] * ($position + 1 - $index);
        }

        return $sum * 10 % 11 % 10;
    }
}
