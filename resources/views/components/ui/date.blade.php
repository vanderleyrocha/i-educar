{{--
    Data com o seletor nativo do navegador: acessível por teclado e leitor de
    tela, e com o calendário do sistema no celular. O valor vai como AAAA-MM-DD;
    o navegador mostra no formato do usuário (DD/MM/AAAA em pt-BR).

    <x-ui.date name="nascimento" label="Data de nascimento" max="{{ now()->toDateString() }}" />
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'columns' => 4,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $value = $field->livewire ? null : old($field->key, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value);
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <input
        type="date"
        id="{{ $field->id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        @if ($value !== null) value="{{ $value }}" @endif
        @required($required)
        @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
        @if ($field->error !== null) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([Field::CONTROL, 'tw:tabular-nums']) }}
    >
</x-ui.field>
