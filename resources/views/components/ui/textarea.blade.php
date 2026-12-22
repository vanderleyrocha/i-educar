{{--
    Texto longo.

    <x-ui.textarea name="observacoes" label="Observações" rows="4" />
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'columns' => 12,
    'rows' => 4,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $value = $field->livewire ? null : old($field->key, $value);
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <textarea
        id="{{ $field->id }}"
        rows="{{ $rows }}"
        @if ($name !== null) name="{{ $name }}" @endif
        @required($required)
        @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
        @if ($field->error !== null) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([Field::CONTROL, 'tw:min-h-24 tw:resize-y']) }}
    >{{ $value }}</textarea>
</x-ui.field>
