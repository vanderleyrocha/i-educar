<?php

declare(strict_types=1);

use App\Rules\Cpf;

it('aceita CPF válido, com ou sem máscara', function (string $cpf) {
    expect(Cpf::isValid($cpf))->toBeTrue();
})->with([
    '529.982.247-25',
    '52998224725',
    '111.444.777-35',
]);

it('recusa CPF com dígito verificador errado, sequência repetida ou formato inválido', function (string $cpf) {
    expect(Cpf::isValid($cpf))->toBeFalse();
})->with([
    'dígito errado' => '529.982.247-24',
    'sequência repetida' => '111.111.111-11',
    'zeros' => '00000000000',
    'curto' => '5299822472',
    'longo' => '529982247250',
    'letras' => '529.982.247-2a',
    'máscara errada' => '52.998.224-725',
    'vazio' => '',
]);

it('guarda só os dígitos', function () {
    expect(Cpf::digits('529.982.247-25'))->toBe('52998224725');
});

it('falha a validação com uma mensagem que diz o que fazer', function () {
    $messages = [];

    (new Cpf)->validate('cpf', '123', function (string $message) use (&$messages) {
        $messages[] = $message;
    });

    expect($messages)->toBe(['Informe um CPF válido, com 11 dígitos.']);
});

it('falha a validação quando o valor não é texto', function () {
    $failed = false;

    (new Cpf)->validate('cpf', 52998224725, function () use (&$failed) {
        $failed = true;
    });

    expect($failed)->toBeTrue();
});
