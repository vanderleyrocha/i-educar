<?php

declare(strict_types=1);

namespace iEducar\Modules\Addressing\Data;

/**
 * Endereço como informado nas telas.
 */
final readonly class Address
{
    public function __construct(
        public string|int|null $cityId,
        public ?string $address,
        public string|int|null $number,
        public ?string $complement,
        public ?string $neighborhood,
        public string|int|null $postalCode,
    ) {}

    /**
     * Tem município, logradouro, bairro e CEP. Número e complemento são
     * opcionais.
     */
    public function isComplete(): bool
    {
        return $this->cityId && $this->address && $this->neighborhood && $this->postalCode;
    }
}
