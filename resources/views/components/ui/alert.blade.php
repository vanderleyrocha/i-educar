{{--
    Mensagem para o usuário. Erros usam role="alert" (o leitor de tela anuncia
    na hora); os demais, role="status".

    <x-ui.alert variant="sucesso">Matrícula salva.</x-ui.alert>
    <x-ui.alert variant="erro" title="A matrícula não foi salva">
        Corrija os 2 campos marcados abaixo.
    </x-ui.alert>

    variant: info (padrão), sucesso, aviso ou erro.
--}}
@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $styles = [
        'info' => ['tw:border-info tw:bg-info-fundo', 'tw:text-info', 'Informação'],
        'sucesso' => ['tw:border-sucesso tw:bg-sucesso-fundo', 'tw:text-sucesso', 'Sucesso'],
        'aviso' => ['tw:border-aviso tw:bg-aviso-fundo', 'tw:text-aviso', 'Atenção'],
        'erro' => ['tw:border-erro tw:bg-erro-fundo', 'tw:text-erro', 'Erro'],
    ];
    [$box, $titleColor, $srLabel] = $styles[$variant] ?? $styles['info'];
@endphp

<div
    role="{{ $variant === 'erro' ? 'alert' : 'status' }}"
    {{ $attributes->class(['tw:m-0 tw:rounded tw:border-0 tw:border-l-4 tw:border-solid tw:px-4 tw:py-3 tw:font-sans tw:text-base tw:leading-6 tw:text-tinta-forte', $box]) }}
>
    @if ($title !== null)
        <p class="tw:m-0 tw:font-semibold {{ $titleColor }}">
            <span class="tw:sr-only">{{ $srLabel }}:</span> {{ $title }}
        </p>
        <div class="tw:mt-1">{{ $slot }}</div>
    @else
        <p class="tw:m-0"><span class="tw:sr-only">{{ $srLabel }}:</span> {{ $slot }}</p>
    @endif
</div>
