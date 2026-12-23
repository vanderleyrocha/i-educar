<?php

declare(strict_types=1);

namespace iEducar\Modules\Addressing\Actions;

use App\Models\Person;
use App\Models\PersonHasPlace;
use App\Models\Place;
use iEducar\Modules\Addressing\Data\Address;
use iEducar\Modules\Addressing\Support\PostalCode;

/**
 * Grava o endereço principal de uma pessoa física ou jurídica.
 *
 * Reproduz LegacyAddressingFields::saveAddress(), que agora delega para cá.
 */
final readonly class SavePersonAddress
{
    private const int MAIN = 1;

    /**
     * @param  bool  $acceptsIncomplete  grava mesmo sem município, logradouro, bairro ou CEP
     * @return bool falso se a pessoa não existe ou se o endereço incompleto foi ignorado
     */
    public function __invoke(int|string|null $personId, Address $address, bool $acceptsIncomplete = false): bool
    {
        $person = Person::query()->find($personId);

        if ($person === null || (!$acceptsIncomplete && !$address->isComplete())) {
            return false;
        }

        $place = Place::query()->updateOrCreate([
            'id' => $person->place->id ?? 0,
        ], [
            'address' => $address->address ?: null,
            'number' => $address->number ?: null,
            'complement' => $address->complement ?: null,
            'neighborhood' => $address->neighborhood ?: null,
            'city_id' => $address->cityId ?: null,
            'postal_code' => PostalCode::toStored($address->postalCode),
        ]);

        PersonHasPlace::query()->updateOrCreate([
            'person_id' => $person->getKey(),
            'type' => self::MAIN,
        ], [
            'place_id' => $place->getKey(),
        ]);

        return true;
    }
}
