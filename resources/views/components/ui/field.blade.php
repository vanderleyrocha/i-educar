{{--
    Invólucro comum dos campos: rótulo, ajuda, o controle e a mensagem de erro.
    Usado pelos outros componentes x-ui.*; não costuma ser usado direto.
--}}
@use('App\View\Ui\Field')
@props([
    'field',
    'label',
    'required' => false,
    'columns' => 12,
])

<div @class([Field::columns((int) $columns), 'tw:flex tw:min-w-0 tw:flex-col tw:gap-1.5'])>
    <label for="{{ $field->id }}" class="tw:m-0 tw:font-sans tw:text-[0.9375rem] tw:font-semibold tw:leading-6 tw:text-tinta-forte">
        {{ $label }}
        @if ($required)
            <span class="tw:font-normal tw:text-tinta">(obrigatório)</span>
        @endif
    </label>

    @if ($field->hint !== null)
        <p id="{{ $field->hintId() }}" class="tw:m-0 tw:font-sans tw:text-sm tw:leading-5 tw:text-tinta">{{ $field->hint }}</p>
    @endif

    {{ $slot }}

    @if ($field->error !== null)
        <p id="{{ $field->errorId() }}" class="tw:m-0 tw:font-sans tw:text-sm tw:font-semibold tw:leading-5 tw:text-erro">
            <span class="tw:sr-only">Erro:</span> {{ $field->error }}
        </p>
    @endif
</div>
