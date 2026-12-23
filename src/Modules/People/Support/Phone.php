<?php

declare(strict_types=1);

namespace iEducar\Modules\People\Support;

use iEducar\Modules\People\Enums\PhoneProblem;

/**
 * Validação e exibição de telefone, que se repetiam nas telas.
 *
 * As telas têm regras diferentes, mantidas aqui lado a lado: o cadastro de
 * pessoa física usa check() e o de pessoa jurídica usa checkMissing().
 */
final class Phone
{
    private const string NOT_ONLY_ZEROS = '/^(?!0+$)[0-9]+$/';

    /**
     * Exige DDD e número juntos, só com dígitos e não só com zeros. O número
     * pode vir com máscara; o DDD, não.
     *
     * Os dois em branco são aceitos. DDD nulo, que é campo não enviado, não é
     * branco: sem número, o legado o recusa como inválido.
     */
    public static function check(mixed $areaCode, string|int|null $number): ?PhoneProblem
    {
        $number = (string) preg_replace('/[^0-9]/', '', (string) $number);
        $isBlank = is_string($areaCode) && trim($areaCode) === '';

        return match (true) {
            $number !== '' && ($isBlank || $areaCode === null || $areaCode === []) => PhoneProblem::MissingAreaCode,
            $isBlank => null,
            !self::isNotOnlyZeros($areaCode) => PhoneProblem::InvalidAreaCode,
            $number === '' => PhoneProblem::MissingNumber,
            !self::isNotOnlyZeros($number) => PhoneProblem::InvalidNumber,
            default => null,
        };
    }

    /**
     * Só exige DDD e número juntos. "0" conta como não preenchido.
     */
    public static function checkMissing(mixed $areaCode, mixed $number): ?PhoneProblem
    {
        return match (true) {
            !empty($areaCode) && empty($number) => PhoneProblem::MissingNumber,
            empty($areaCode) && !empty($number) => PhoneProblem::MissingAreaCode,
            default => null,
        };
    }

    public static function format(string|int|null $areaCode, string|int|null $number): string
    {
        return "({$areaCode}) {$number}";
    }

    private static function isNotOnlyZeros(mixed $digits): bool
    {
        return (is_string($digits) || is_numeric($digits)) && preg_match(self::NOT_ONLY_ZEROS, (string) $digits) === 1;
    }
}
