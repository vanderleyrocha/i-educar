{{--
    Formulário: põe o token CSRF e o método (PUT, PATCH, DELETE) sozinho, e
    espaça os grupos de campos e a barra de ações.

    <x-ui.form method="PUT" action="{{ route('alunos.update', $aluno) }}">
        <x-ui.fieldset legend="Dados pessoais">...</x-ui.fieldset>
        <x-slot:actions>
            <x-ui.button variant="salvar" type="submit">Salvar aluno</x-ui.button>
            <x-ui.button variant="secundario" href="...">Cancelar</x-ui.button>
        </x-slot:actions>
    </x-ui.form>

    Com Livewire, use <x-ui.form wire:submit="salvar">: o método e a ação não
    importam.
--}}
@props([
    'method' => 'POST',
    'action' => null,
])

@php
    $method = strtoupper($method);
    $spoofed = ! in_array($method, ['GET', 'POST'], true);
@endphp

<form
    method="{{ $spoofed ? 'POST' : $method }}"
    @if ($action !== null) action="{{ $action }}" @endif
    novalidate
    {{ $attributes->class(['tw:m-0 tw:flex tw:flex-col tw:gap-10 tw:font-sans']) }}
>
    @if ($method !== 'GET')
        @csrf
    @endif
    @if ($spoofed)
        @method($method)
    @endif

    {{ $slot }}

    @isset($actions)
        <div class="tw:flex tw:flex-col-reverse tw:gap-3 tw:border-0 tw:border-t tw:border-solid tw:border-linha tw:pt-6 tw:sm:flex-row">
            {{ $actions }}
        </div>
    @endisset
</form>
