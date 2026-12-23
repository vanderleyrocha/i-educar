<?php

use App\Models\Person;
use App\Models\PersonHasPlace;
use App\Models\Place;
use Database\Factories\CityFactory;
use Database\Factories\LegacyPersonFactory;
use iEducar\Modules\Addressing\Actions\SavePersonAddress;
use iEducar\Modules\Addressing\Data\Address;
use iEducar\Modules\Addressing\LegacyAddressingFields;
use iEducar\Modules\Addressing\Support\PostalCode;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

/**
 * Oráculo: a gravação do endereço e a máscara do CEP como eram antes da
 * extração, copiadas do branch 2.12. Não altere.
 */
final class EnderecoOraculo
{
    public $address;

    public $number;

    public $complement;

    public $neighborhood;

    public $city_id;

    public $postal_code;

    public function saveAddress($person, $optionalFields = false)
    {
        $person = Person::query()->find($person);

        if (empty($person)) {
            return;
        }

        if (!$optionalFields) {
            $validation_fields = [$this->city_id, $this->address, $this->neighborhood, $this->postal_code];
            $original_count = count($validation_fields);
            $hasEmpty = array_filter($validation_fields);

            if (count($hasEmpty) < $original_count) {
                return;
            }
        }

        $place = Place::query()->updateOrCreate([
            'id' => $person->place->id ?? 0,
        ], [
            'address' => $this->address ?: null,
            'number' => $this->number ?: null,
            'complement' => $this->complement ?: null,
            'neighborhood' => $this->neighborhood ?: null,
            'city_id' => $this->city_id ?: null,
            'postal_code' => empty($this->postal_code) ? null : idFederal2int($this->postal_code),
        ]);

        PersonHasPlace::query()->updateOrCreate([
            'person_id' => $person->getKey(),
            'type' => 1,
        ], [
            'place_id' => $place->getKey(),
        ]);
    }

    public static function int2CEP($int)
    {
        if ($int) {
            $int = str_pad($int, 8, '0', STR_PAD_LEFT);

            return substr($int, 0, 5) . '-' . substr($int, 5, 3);
        } else {
            return '';
        }
    }
}

/**
 * A trait que as telas usam, que agora delega para SavePersonAddress.
 */
final class EnderecoAtual
{
    use LegacyAddressingFields {
        saveAddress as public;
    }

    public function __construct(array $campos)
    {
        foreach ($campos as $campo => $valor) {
            $this->{$campo} = $valor;
        }
    }
}

function enderecoGravado(int $pessoa): ?array
{
    $vinculos = PersonHasPlace::query()->where('person_id', $pessoa)->with('place')->get();

    return $vinculos->map(fn ($vinculo) => ['tipo' => $vinculo->type] + $vinculo->place->only(['address', 'number', 'complement', 'neighborhood', 'city_id', 'postal_code']))->all();
}

test('grava o mesmo endereço que o legado', function () {
    $cidade = (string) CityFactory::new()->create()->getKey();
    $completo = ['address' => 'Rua A', 'number' => '10', 'complement' => 'Casa', 'neighborhood' => 'Centro', 'city_id' => $cidade, 'postal_code' => '88800-123'];
    $diferencas = [];
    $gravados = $ignorados = 0;

    $variacoes = [
        [],
        ['number' => '', 'complement' => ''], ['number' => '0'], ['number' => null, 'complement' => null],
        ['address' => ''], ['address' => null], ['address' => '0'], ['neighborhood' => ''], ['neighborhood' => null],
        ['city_id' => ''], ['city_id' => null], ['postal_code' => ''], ['postal_code' => null],
        ['postal_code' => '01310-100'], ['postal_code' => '01.310-100'], ['postal_code' => '00000-000'], ['postal_code' => '88800123'],
        ['address' => '', 'number' => '', 'complement' => '', 'neighborhood' => '', 'city_id' => '', 'postal_code' => ''],
    ];

    foreach ($variacoes as $variacao) {
        foreach ([true, false] as $aceitaIncompleto) {
            foreach ([true, false] as $jaTemEndereco) {
                $resultados = [];

                foreach (['oraculo', 'atual'] as $versao) {
                    $pessoa = LegacyPersonFactory::new()->create()->getKey();
                    $campos = $variacao + $completo;

                    if ($jaTemEndereco) {
                        (new SavePersonAddress)($pessoa, new Address($cidade, 'Rua Antiga', '1', null, 'Bairro Antigo', '11111-111'));
                    }

                    if ($versao === 'atual') {
                        (new EnderecoAtual($campos))->saveAddress($pessoa, $aceitaIncompleto);
                    } else {
                        $oraculo = new EnderecoOraculo;
                        foreach ($campos as $campo => $valor) {
                            $oraculo->{$campo} = $valor;
                        }
                        $oraculo->saveAddress($pessoa, $aceitaIncompleto);
                    }

                    $resultados[] = enderecoGravado($pessoa);
                }

                ($resultados[0][0]['address'] ?? null) === 'Rua A' ? $gravados++ : $ignorados++;

                if ($resultados[0] !== $resultados[1]) {
                    $diferencas[] = compact('variacao', 'aceitaIncompleto', 'jaTemEndereco', 'resultados');
                }
            }
        }
    }

    expect($diferencas)->toBe([])
        ->and($gravados)->toBeGreaterThan(20)
        ->and($ignorados)->toBeGreaterThan(10);
});

test('ignora pessoa que não existe e endereço incompleto', function () {
    $pessoa = LegacyPersonFactory::new()->create()->getKey();
    $semCep = new Address(CityFactory::new()->create()->getKey(), 'Rua A', '10', null, 'Centro', '');
    $antes = Place::query()->count();

    expect((new SavePersonAddress)(0, $semCep, acceptsIncomplete: true))->toBeFalse()
        ->and((new SavePersonAddress)($pessoa, $semCep))->toBeFalse()
        ->and(Place::query()->count())->toBe($antes)
        ->and((new SavePersonAddress)($pessoa, $semCep, acceptsIncomplete: true))->toBeTrue()
        ->and(Person::query()->find($pessoa)->place->address)->toBe('Rua A');
});

test('põe a máscara no CEP como o legado', function (string|int|null $cep) {
    expect(PostalCode::mask($cep))->toBe(EnderecoOraculo::int2CEP($cep))
        ->and(int2CEP($cep))->toBe(PostalCode::mask($cep));
})->with([null, '', '0', 0, '88800123', 88800123, '1310100', 1310100, '888001234']);

test('formato gravado do CEP', function (string|int|null $cep, ?string $esperado) {
    expect(PostalCode::toStored($cep))->toBe($esperado)
        ->and($esperado)->toBe(empty($cep) ? null : idFederal2int($cep));
})->with([
    ['88800-123', '88800123'],
    ['01310-100', '1310100'],
    ['01.310-100', '1310100'],
    [' 88800 123 ', '88800123'],
    ['00000-000', ''],
    ['', null],
    [null, null],
]);

test('editar o endereço atualiza o mesmo lugar, sem deixar outro para trás', function () {
    $pessoa = LegacyPersonFactory::new()->create()->getKey();
    $cidade = CityFactory::new()->create()->getKey();

    (new SavePersonAddress)($pessoa, new Address($cidade, 'Rua A', '10', null, 'Centro', '88800-123'));
    $lugar = PersonHasPlace::query()->where('person_id', $pessoa)->sole()->place_id;

    (new SavePersonAddress)($pessoa, new Address($cidade, 'Rua B', '20', null, 'Centro', '88800-123'));

    expect(PersonHasPlace::query()->where('person_id', $pessoa)->sole()->place_id)->toBe($lugar)
        ->and(Place::query()->find($lugar)->address)->toBe('Rua B');
});
