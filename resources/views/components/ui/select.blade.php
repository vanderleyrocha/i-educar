{{--
    Lista de opções (select nativo). Opções por array (valor => rótulo) ou no slot.

    <x-ui.select name="turno" label="Turno" :options="['1' => 'Matutino', '2' => 'Vespertino']" />
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'options' => [],
    'value' => null,
    'placeholder' => 'Selecione',
    'hint' => null,
    'required' => false,
    'columns' => 6,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $selected = $field->livewire ? null : old($field->key, $value);
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <select
        id="{{ $field->id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        @required($required)
        @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
        @if ($field->error !== null) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([Field::CONTROL, 'tw:cursor-pointer tw:appearance-auto']) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected !== null && (string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-ui.field>
