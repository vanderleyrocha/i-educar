{{--
    Caixa de seleção, com o rótulo à direita e área de toque de 44 px.

    <x-ui.checkbox name="aceita_termos" label="Li e aceito os termos" />
    <x-ui.checkbox wire:model="form.transporte" label="Usa transporte escolar" />
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'value' => '1',
    'checked' => false,
    'hint' => null,
    'required' => false,
    'columns' => 12,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $isChecked = ! $field->livewire && (bool) old($field->key, $checked);
@endphp

<div @class([Field::columns((int) $columns), 'tw:flex tw:min-w-0 tw:flex-col tw:gap-1'])>
    <div class="tw:flex tw:min-h-11 tw:items-center tw:gap-3 tw:py-2.5">
        <input
            type="checkbox"
            id="{{ $field->id }}"
            value="{{ $value }}"
            @if ($name !== null) name="{{ $name }}" @endif
            @checked($isChecked)
            @required($required)
            @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
            @if ($field->error !== null) aria-invalid="true" @endif
            {{ $attributes->except('id')->class(['tw:m-0 tw:size-6 tw:shrink-0 tw:cursor-pointer tw:p-0 tw:accent-aco tw:foco']) }}
        >
        <label for="{{ $field->id }}" class="tw:m-0 tw:cursor-pointer tw:font-sans tw:text-base tw:leading-6 tw:text-tinta-forte">
            {{ $label }}
            @if ($required)
                <span class="tw:text-tinta">(obrigatório)</span>
            @endif
        </label>
    </div>

    @if ($field->hint !== null)
        <p id="{{ $field->hintId() }}" class="tw:m-0 tw:-mt-2 tw:pl-9 tw:font-sans tw:text-sm tw:leading-5 tw:text-tinta">{{ $field->hint }}</p>
    @endif

    @if ($field->error !== null)
        <p id="{{ $field->errorId() }}" class="tw:m-0 tw:pl-9 tw:font-sans tw:text-sm tw:font-semibold tw:leading-5 tw:text-erro">
            <span class="tw:sr-only">Erro:</span> {{ $field->error }}
        </p>
    @endif
</div>
