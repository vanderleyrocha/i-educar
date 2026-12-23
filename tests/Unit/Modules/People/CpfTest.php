<?php

use App\Models\LegacyIndividual;
use iEducar\Modules\People\Support\Cpf;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Oráculos: as funções como eram antes da extração, copiadas do branch 2.12.
 * Não altere.
 */
final class CpfOraculo
{
    public static function validatesCpf($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', (string) $cpf);

        if (strlen($cpf) != 11) {
            return false;
        }

        $cpfsInvalidos = [
            '00000000000',
            '11111111111',
            '22222222222',
            '33333333333',
            '44444444444',
            '55555555555',
            '66666666666',
            '77777777777',
            '88888888888',
            '99999999999',
        ];

        if (in_array($cpf, $cpfsInvalidos)) {
            return false;
        }

        // calcula primeiro dígito verificador
        $soma = 0;

        for ($i = 0; $i < 9; $i++) {
            $soma += ((10 - $i) * $cpf[$i]);
        }

        $primeiroDigito = 11 - ($soma % 11);

        if ($primeiroDigito >= 10) {
            $primeiroDigito = 0;
        }

        // calcula segundo dígito verificador
        $soma = 0;

        for ($i = 0; $i < 10; $i++) {
            $soma += ((11 - $i) * $cpf[$i]);
        }

        $segundoDigito = 11 - ($soma % 11);

        if ($segundoDigito >= 10) {
            $segundoDigito = 0;
        }

        return $primeiroDigito == $cpf[9] && $segundoDigito == $cpf[10];
    }

    public static function validaCPF($cpf)
    {
        // Extrai somente os números
        $cpf = preg_replace('/[^0-9]/is', '', $cpf);

        // Verifica se foi informado todos os digitos corretamente
        if (strlen($cpf) != 11) {
            return false;
        }
        // Verifica se foi informada uma sequência de digitos repetidos. Ex: 111.111.111-11
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }
        // Faz o calculo para validar o CPF
        for ($t = 9; $t < 11; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ($cpf[$c] != $d) {
                return false;
            }
        }

        return true;
    }

    public static function int2CPF($int)
    {
        $str = str_repeat('0', 11 - strlen($int)) . $int;

        return substr($str, 0, 3) . '.' . substr($str, 3, 3). '.' . substr($str, 6, 3) . '-' . substr($str, 9, 2);
    }
}

/**
 * CPFs válidos, com um dígito trocado, com máscara, repetidos, curtos e longos.
 */
function sortearCpf(Randomizer $sorteio): string
{
    $digitos = str_pad((string) $sorteio->getInt(0, 999999999), 9, '0', STR_PAD_LEFT);

    foreach ([9, 10] as $posicao) {
        $soma = 0;
        for ($i = 0; $i < $posicao; $i++) {
            $soma += $digitos[$i] * ($posicao + 1 - $i);
        }
        $digitos .= $soma % 11 < 2 ? 0 : 11 - $soma % 11;
    }

    return match ($sorteio->getInt(0, 7)) {
        0, 1 => $digitos,
        2 => substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-' . substr($digitos, 9),
        3, 4 => substr_replace($digitos, (string) $sorteio->getInt(0, 9), $sorteio->getInt(0, 10), 1),
        5 => str_repeat((string) $sorteio->getInt(0, 9), 11),
        6 => ltrim($digitos, '0'),
        7 => substr($digitos . $digitos, 0, $sorteio->getInt(0, 14)),
    };
}

test('valida como as duas funções do legado', function () {
    $sorteio = new Randomizer(new Mt19937(20261225));
    $diferencas = [];
    $validos = 0;

    foreach ([null, '', ' ', 'abc', 0, 52998224725, '529 982 247 25', '529.982.247-25a', "52998224725\n"] as $fixo) {
        $casos[] = $fixo;
    }

    for ($caso = 0; $caso < 50000; $caso++) {
        $casos[] = sortearCpf($sorteio);
    }

    foreach ($casos as $cpf) {
        $esperado = CpfOraculo::validatesCpf($cpf);
        $validos += (int) $esperado;

        if ([$esperado, CpfOraculo::validaCPF((string) $cpf)] !== [Portabilis_Utils_Validation::validatesCpf($cpf), validaCPF($cpf)]) {
            $diferencas[] = $cpf;
        }
    }

    expect($diferencas)->toBe([])
        ->and($validos)->toBeGreaterThan(10000)->toBeLessThan(40000);
});

test('põe a máscara como o legado', function (int|float|string $numero) {
    expect(Cpf::mask($numero))->toBe(CpfOraculo::int2CPF($numero))
        ->and(int2CPF($numero))->toBe(Cpf::mask($numero));
})->with([0, 1, 191, 1234567890, 52998224725, 52998224725.0, '', '191', '01234567890', '52998224725']);

test('número com mais de 11 dígitos não tem máscara', function () {
    expect(fn () => CpfOraculo::int2CPF('529982247250'))->toThrow(ValueError::class)
        ->and(fn () => Cpf::mask('529982247250'))->toThrow(ValueError::class);
});

test('validação', function (string $cpf, bool $valido) {
    expect(Cpf::isValid($cpf))->toBe($valido);
})->with([
    'com máscara' => ['529.982.247-25', true],
    'só dígitos' => ['52998224725', true],
    'verificador 0' => ['12345678909', true],
    'primeiro verificador errado' => ['52998224715', false],
    'segundo verificador errado' => ['52998224726', false],
    'dígitos repetidos' => ['11111111111', false],
    'sem o zero à esquerda' => ['1234567890', false],
    'vazio' => ['', false],
]);

test('o model mostra o CPF gravado com zeros à esquerda', function () {
    expect((new LegacyIndividual)->setRawAttributes(['cpf' => 191])->cpf)->toBe('000.000.001-91')
        ->and((new LegacyIndividual)->setRawAttributes(['cpf' => null])->cpf)->toBeNull();
});
