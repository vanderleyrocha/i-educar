{{--
    Cabeçalho de coluna. Com sortable, vira um botão que ordena, e o atributo
    aria-sort informa a ordem atual ao leitor de tela.

    <x-ui.th>Nome</x-ui.th>
    <x-ui.th sortable :direction="$ordem === 'nome' ? $sentido : null" wire:click="ordenar('nome')">Nome</x-ui.th>

    direction: 'asc', 'desc' ou null (coluna não ordenada).
--}}
@props([
    'sortable' => false,
    'direction' => null,
    'align' => 'left',
])

@php
    $alignClass = $align === 'right' ? 'tw:text-right' : 'tw:text-left';
    $ariaSort = match ($direction) {
        'asc' => 'ascending',
        'desc' => 'descending',
        default => null,
    };
@endphp

<th
    scope="col"
    @if ($sortable && $ariaSort !== null) aria-sort="{{ $ariaSort }}" @endif
    @class([
        'tw:border-0 tw:border-b-2 tw:border-solid tw:border-contorno tw:font-sans tw:text-sm tw:font-semibold tw:leading-5 tw:text-tinta-forte tw:whitespace-nowrap',
        $alignClass,
        'tw:px-4 tw:py-3' => ! $sortable,
        'tw:p-1' => $sortable,
    ])
>
    @if ($sortable)
        <button
            type="button"
            {{ $attributes->class([
                'tw:inline-flex tw:min-h-9 tw:w-full tw:items-center tw:gap-1.5 tw:m-0 tw:rounded tw:border-0 tw:bg-transparent tw:px-3 tw:py-2 tw:font-sans tw:text-sm tw:font-semibold tw:text-tinta-forte tw:cursor-pointer tw:hover:bg-branco tw:foco',
                'tw:justify-end' => $align === 'right',
            ]) }}
        >
            {{ $slot }}
            <span aria-hidden="true" class="tw:text-aco">
                @if ($direction === 'asc') ▲ @elseif ($direction === 'desc') ▼ @else <span class="tw:text-tinta">↕</span> @endif
            </span>
        </button>
    @else
        {{ $slot }}
    @endif
</th>
