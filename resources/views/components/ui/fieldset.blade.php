{{--
    Grupo de campos com título. Os campos se distribuem numa grade de 12 colunas
    a partir de 640 px (prop columns de cada campo) e ficam um embaixo do outro
    no celular.

    <x-ui.fieldset legend="Dados pessoais" description="Como aparecem nos documentos.">
        <x-ui.input name="nome" label="Nome" columns="8" />
        <x-ui.date name="nascimento" label="Nascimento" columns="4" />
    </x-ui.fieldset>
--}}
@props([
    'legend',
    'description' => null,
])

<fieldset {{ $attributes->class(['tw:m-0 tw:min-w-0 tw:border-0 tw:border-t-4 tw:border-solid tw:border-aco tw:p-0 tw:pt-4']) }}>
    <legend class="tw:float-left tw:m-0 tw:w-full tw:p-0 tw:font-sans tw:text-xl tw:font-semibold tw:leading-7 tw:text-tinta-forte">{{ $legend }}</legend>

    @if ($description !== null)
        <p class="tw:clear-left tw:m-0 tw:pt-1 tw:font-sans tw:text-base tw:leading-6 tw:text-tinta">{{ $description }}</p>
    @endif

    <div class="tw:clear-left tw:grid tw:grid-cols-1 tw:gap-x-6 tw:gap-y-5 tw:pt-5 tw:sm:grid-cols-12">
        {{ $slot }}
    </div>
</fieldset>
