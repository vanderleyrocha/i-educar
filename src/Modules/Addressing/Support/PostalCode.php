<?php

declare(strict_types=1);

namespace iEducar\Modules\Addressing\Support;

/**
 * CEP: máscara e formato gravado.
 */
final class PostalCode
{
    private const int LENGTH = 8;

    /**
     * Coloca os zeros à esquerda e a máscara no CEP gravado. Vazio continua
     * vazio.
     */
    public static function mask(string|int|null $postalCode): string
    {
        if (!$postalCode) {
            return '';
        }

        $digits = str_pad((string) $postalCode, self::LENGTH, '0', STR_PAD_LEFT);

        return substr($digits, 0, 5) . '-' . substr($digits, 5, 3);
    }

    /**
     * Formato gravado: sem máscara e sem os zeros à esquerda. Quem lê precisa
     * repô-los, com mask().
     */
    public static function toStored(string|int|null $postalCode): ?string
    {
        if (empty($postalCode)) {
            return null;
        }

        return str_replace(' ', '', ltrim(str_replace(['/', '-', '.'], '', (string) $postalCode), '0'));
    }
}
