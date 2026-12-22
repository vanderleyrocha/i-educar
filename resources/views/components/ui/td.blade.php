{{-- Célula de dados do x-ui.table. align: left (padrão) ou right, para números. --}}
@props([
    'align' => 'left',
])

<td {{ $attributes->class([
    'tw:border-0 tw:border-b tw:border-solid tw:border-linha tw:px-4 tw:py-3 tw:align-top tw:font-sans tw:text-base tw:leading-6 tw:text-tinta-forte',
    'tw:text-right tw:tabular-nums' => $align === 'right',
    'tw:text-left' => $align !== 'right',
]) }}>{{ $slot }}</td>
