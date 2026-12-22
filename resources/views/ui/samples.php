<?php

/*
 * Exemplos de código do catálogo (/ui). Ficam fora do Blade, em nowdoc, para
 * serem mostrados como texto (escapados por {{ }}) e não compilados.
 */

return [
    'botoes' => <<<'BLADE'
<x-ui.button variant="salvar" type="submit">Salvar matrícula</x-ui.button>
<x-ui.button variant="secundario" href="{{ route('home') }}">Voltar</x-ui.button>
BLADE,

    'campos' => <<<'BLADE'
<x-ui.fieldset legend="Dados pessoais">
    <x-ui.input name="nome" label="Nome completo" required columns="8" />
    <x-ui.date name="nascimento" label="Data de nascimento" columns="4" />
    <x-ui.cpf name="cpf" label="CPF" />
    <x-ui.select name="turno" label="Turno" :options="$turnos" />
    <x-ui.autocomplete name="aluno" label="Aluno" source="/api/alunos/busca" />
</x-ui.fieldset>
BLADE,

    'formulario' => <<<'BLADE'
<x-ui.form wire:submit="save">
    <x-ui.fieldset legend="Dados do aluno">
        <x-ui.input wire:model="name" label="Nome completo" required />
        <x-ui.cpf wire:model="cpf" required />
    </x-ui.fieldset>
    <x-slot:actions>
        <x-ui.button variant="salvar" type="submit">Salvar matrícula</x-ui.button>
    </x-slot:actions>
</x-ui.form>

// No componente: 'cpf' => ['required', new \App\Rules\Cpf]
BLADE,

    'modal' => <<<'BLADE'
<x-ui.button variant="perigo" x-data x-on:click="$dispatch('ui-modal-abrir', { id: 'excluir' })">
    Excluir turma
</x-ui.button>

<x-ui.modal id="excluir" title="Excluir a turma 5º ano A?">
    ...
    <x-slot:footer>...</x-slot:footer>
</x-ui.modal>

// Do Livewire: $this->dispatch('ui-modal-abrir', id: 'excluir');
BLADE,

    'mensagens' => <<<'BLADE'
<x-ui.alert variant="erro" title="O boletim não foi emitido">
    A turma não tem regra de avaliação. Defina a regra na série e tente de novo.
</x-ui.alert>
<x-ui.badge variant="sucesso">Aprovado</x-ui.badge>
BLADE,
];
