{{--
    Selo para situação ou categoria. O texto precisa dizer a situação sozinho:
    a cor só reforça.

    <x-ui.badge variant="sucesso">Cursando</x-ui.badge>
    <x-ui.badge variant="erro">Abandono</x-ui.badge>

    variant: neutro (padrão), aco, sucesso, aviso, erro ou info.
--}}
@props([
    'variant' => 'neutro',
])

@php
    $variants = [
        'neutro' => 'tw:border-linha tw:bg-gelo tw:text-tinta-forte',
        'aco' => 'tw:border-aco tw:bg-branco tw:text-aco',
        'sucesso' => 'tw:border-sucesso tw:bg-sucesso-fundo tw:text-sucesso',
        'aviso' => 'tw:border-aviso tw:bg-aviso-fundo tw:text-aviso',
        'erro' => 'tw:border-erro tw:bg-erro-fundo tw:text-erro',
        'info' => 'tw:border-info tw:bg-info-fundo tw:text-info',
    ];
@endphp

<span {{ $attributes->class(['tw:inline-flex tw:items-center tw:rounded-full tw:border tw:border-solid tw:px-2.5 tw:py-0.5 tw:font-sans tw:text-sm tw:font-semibold tw:leading-5 tw:whitespace-nowrap', $variants[$variant] ?? $variants['neutro']]) }}>{{ $slot }}</span>
