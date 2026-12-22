{{--
    Campo de texto (também e-mail, número, telefone, senha...).

    <x-ui.input name="nome" label="Nome completo" required />
    <x-ui.input wire:model="form.email" type="email" label="E-mail" hint="Usado para recuperar a senha." />
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'columns' => 12,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $value = $field->livewire ? null : old($field->key, $value);
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <input
        type="{{ $type }}"
        id="{{ $field->id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        @if ($value !== null) value="{{ $value }}" @endif
        @required($required)
        @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
        @if ($field->error !== null) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([Field::CONTROL]) }}
    >
</x-ui.field>
