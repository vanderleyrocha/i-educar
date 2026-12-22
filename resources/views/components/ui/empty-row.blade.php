{{-- Linha do x-ui.table para quando não há dados. Diga o que fazer, não só que está vazio. --}}
@props([
    'colspan' => 1,
])

<tr>
    <td colspan="{{ $colspan }}" {{ $attributes->class(['tw:border-0 tw:px-4 tw:py-8 tw:text-center tw:font-sans tw:text-base tw:leading-6 tw:text-tinta']) }}>{{ $slot }}</td>
</tr>
