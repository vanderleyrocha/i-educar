{{--
    CPF com máscara (000.000.000-00) e teclado numérico no celular. A máscara
    não valida: valide no servidor com App\Rules\Cpf.

    <x-ui.cpf name="cpf" label="CPF do aluno" />
--}}
@use('App\View\Ui\Field')
@props([
    'label' => 'CPF',
    'name' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'columns' => 4,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $value = $field->livewire ? null : old($field->key, $value);
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <input
        type="text"
        inputmode="numeric"
        autocomplete="off"
        maxlength="14"
        placeholder="000.000.000-00"
        x-data="uiCpf"
        x-on:input="formatar($event)"
        id="{{ $field->id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        @if ($value !== null) value="{{ $value }}" @endif
        @required($required)
        @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
        @if ($field->error !== null) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([Field::CONTROL, 'tw:tabular-nums']) }}
    >
</x-ui.field>
