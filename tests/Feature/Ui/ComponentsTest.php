<?php

declare(strict_types=1);

use Tests\TestCase;

uses(TestCase::class);

/*
 * Componentes Blade do design system (resources/views/components/ui).
 * O foco é o que leitores de tela e formulários dependem: ids, rótulos,
 * descrições, estados de erro e valores.
 */

it('liga o rótulo ao campo e escreve "obrigatório" no rótulo', function () {
    $this->blade('<x-ui.input name="nome" label="Nome completo" required />')
        ->assertSee('<label for="campo-nome"', false)
        ->assertSee('id="campo-nome"', false)
        ->assertSee('name="nome"', false)
        ->assertSee('(obrigatório)')
        ->assertSee('required', false)
        ->assertDontSee('aria-invalid="true"', false);
});

it('descreve o campo pela ajuda e pelo erro e o marca como inválido', function () {
    $this->withViewErrors(['nome' => 'O campo nome é obrigatório.'])
        ->blade('<x-ui.input name="nome" label="Nome" hint="Como na certidão." />')
        ->assertSee('aria-describedby="campo-nome-ajuda campo-nome-erro"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('id="campo-nome-ajuda"', false)
        ->assertSee('id="campo-nome-erro"', false)
        ->assertSee('O campo nome é obrigatório.')
        ->assertSee('<span class="tw:sr-only">Erro:</span>', false);
});

it('usa a chave de validação do Laravel para campos em array', function () {
    $this->withViewErrors(['aluno.nome' => 'Informe o nome.'])
        ->blade('<x-ui.input name="aluno[nome]" label="Nome" />')
        ->assertSee('id="campo-alunonome"', false)
        ->assertSee('Informe o nome.');
});

it('liga o campo ao Livewire pelo wire:model e não repete o valor no HTML', function () {
    $this->withViewErrors(['form.email' => 'E-mail inválido.'])
        ->blade('<x-ui.input wire:model.live="form.email" label="E-mail" value="ignorado@exemplo.test" />')
        ->assertSee('wire:model.live="form.email"', false)
        ->assertSee('id="campo-formemail"', false)
        ->assertSee('E-mail inválido.')
        ->assertDontSee('ignorado@exemplo.test');
});

it('respeita o id passado e não o repete', function () {
    $view = (string) $this->blade('<x-ui.input id="nome-mae" name="mae" label="Nome da mãe" />');

    expect(substr_count($view, 'id="nome-mae"'))->toBe(1)
        ->and($view)->toContain('<label for="nome-mae"');
});

it('marca a opção escolhida no select e põe a opção vazia', function () {
    $this->blade('<x-ui.select name="turno" label="Turno" :options="[\'1\' => \'Matutino\', \'2\' => \'Vespertino\']" value="2" />')
        ->assertSee('<option value="">Selecione</option>', false)
        ->assertSee('<option value="2" selected>Vespertino</option>', false)
        ->assertSee('<option value="1" >Matutino</option>', false);
});

it('aplica a largura na grade de 12 colunas', function () {
    $this->blade('<x-ui.input name="nome" label="Nome" columns="8" />')
        ->assertSee('tw:sm:col-span-8', false);
});

it('formata a data e põe o teclado numérico no CPF', function () {
    $this->blade('<x-ui.date name="nascimento" label="Nascimento" :value="new DateTimeImmutable(\'2015-03-15\')" />')
        ->assertSee('type="date"', false)
        ->assertSee('value="2015-03-15"', false);

    $this->blade('<x-ui.cpf name="cpf" />')
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('maxlength="14"', false)
        ->assertSee('x-data="uiCpf"', false)
        ->assertSee('<label for="campo-cpf"', false);
});

it('monta o autocomplete como combobox, com o valor num campo oculto', function () {
    $view = $this->blade(
        '<x-ui.autocomplete name="escola" label="Escola" :options="[\'101\' => \'EMEF São José\']" value="101" />'
    );

    $view->assertSee('role="combobox"', false)
        ->assertSee('aria-controls="campo-escola-lista"', false)
        ->assertSee('role="listbox"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('type="hidden"', false)
        ->assertSee('name="escola"', false)
        ->assertSee('value="EMEF São José"', false)
        ->assertSee('\u0022rotulo\u0022:\u0022EMEF São José\u0022', false);
});

it('liga o autocomplete ao Livewire pelo x-modelable', function () {
    $this->blade('<x-ui.autocomplete wire:model="sibling" label="Irmão" :options="[]" />')
        ->assertSee('x-modelable="valor"', false)
        ->assertSee('wire:model="sibling"', false)
        ->assertDontSee('name="sibling"', false);
});

it('dá ao modal um título acessível e um botão de fechar com nome', function () {
    $this->blade('<x-ui.modal id="excluir" title="Excluir a turma?">Texto</x-ui.modal>')
        ->assertSee('<dialog', false)
        ->assertSee('aria-labelledby="excluir-titulo"', false)
        ->assertSee('id="excluir-titulo"', false)
        ->assertSee('aria-label="Fechar"', false);
});

it('anuncia erros na hora e as demais mensagens como status', function () {
    $this->blade('<x-ui.alert variant="erro">Falhou.</x-ui.alert>')
        ->assertSee('role="alert"', false);

    $this->blade('<x-ui.alert variant="sucesso">Salvo.</x-ui.alert>')
        ->assertSee('role="status"', false)
        ->assertSee('Sucesso:');
});

it('informa a ordem da coluna ao leitor de tela', function () {
    $this->blade('<x-ui.th sortable direction="desc">Nome</x-ui.th>')
        ->assertSee('aria-sort="descending"', false)
        ->assertSee('<button', false);

    $this->blade('<x-ui.th>Nome</x-ui.th>')
        ->assertSee('scope="col"', false)
        ->assertDontSee('aria-sort', false);
});

it('dá à tabela uma legenda e uma área de rolagem acessível por teclado', function () {
    $this->blade('<x-ui.table caption="Alunos" hide-caption><tr><td>Ana</td></tr></x-ui.table>')
        ->assertSee('role="region"', false)
        ->assertSee('aria-label="Alunos"', false)
        ->assertSee('tabindex="0"', false)
        ->assertSee('tw:sr-only', false);
});

it('põe token CSRF e o método no formulário', function () {
    $this->blade('<x-ui.form method="PUT" action="/alunos/1">Campos</x-ui.form>')
        ->assertSee('method="POST"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="_method" value="PUT"', false);

    $this->blade('<x-ui.form method="GET" action="/busca">Campos</x-ui.form>')
        ->assertSee('method="GET"', false)
        ->assertDontSee('name="_token"', false);
});

it('vira link quando o botão recebe href', function () {
    $this->blade('<x-ui.button variant="secundario" href="/voltar">Voltar</x-ui.button>')
        ->assertSee('<a href="/voltar"', false)
        ->assertDontSee('<button', false);

    $this->blade('<x-ui.button variant="salvar" type="submit">Salvar</x-ui.button>')
        ->assertSee('<button type="submit"', false);
});
