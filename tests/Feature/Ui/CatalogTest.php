<?php

declare(strict_types=1);

use App\Livewire\Ui\EnrollmentForm;
use App\Livewire\Ui\StudentTable;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class);

/*
 * Catálogo do design system (/ui) e os exemplos em Livewire.
 */

it('esconde o catálogo fora do ambiente local', function () {
    $this->get('/ui')->assertNotFound();
    $this->get('/ui/alunos?q=ana')->assertNotFound();
});

it('mostra o catálogo em ambiente local, com e sem o CSS das telas antigas', function () {
    $this->app->detectEnvironment(fn () => 'local');
    $this->withoutVite();

    $this->get('/ui')
        ->assertOk()
        ->assertSee('Design system')
        ->assertSee('Ver com o CSS das telas antigas')
        ->assertDontSee('intranet/styles/custom.css', false)
        ->assertSee('&lt;x-ui.button variant=&quot;salvar&quot;', false);

    $this->get('/ui?legado=1')
        ->assertOk()
        ->assertSee('intranet/styles/custom.css', false);
});

it('busca alunos fictícios para o exemplo de autocomplete, sem diferenciar acento', function () {
    $this->app->detectEnvironment(fn () => 'local');

    $this->getJson('/ui/alunos?q=joao')
        ->assertOk()
        ->assertJsonCount(3)
        ->assertJsonStructure([['value', 'label']])
        ->assertJsonFragment(['value' => '9']);
});

it('valida o formulário de matrícula no servidor', function () {
    Livewire::test(EnrollmentForm::class)
        ->call('save')
        ->assertHasErrors(['name' => 'required', 'cpf' => 'required', 'birthdate' => 'required', 'shift' => 'required'])
        ->assertSee('A matrícula não foi salva')
        ->assertSee('Corrija os 4 campos marcados abaixo.')
        ->set('cpf', '111.111.111-11')
        ->call('save')
        ->assertSee('Informe um CPF válido, com 11 dígitos.');
});

it('salva o formulário de matrícula e limpa os campos', function () {
    Livewire::test(EnrollmentForm::class)
        ->set('name', 'Maria Clara Teixeira')
        ->set('cpf', '529.982.247-25')
        ->set('birthdate', '2015-03-15')
        ->set('shift', '2')
        ->set('sibling', '4')
        ->set('schoolTransport', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', 'Maria Clara Teixeira')
        ->assertSet('name', '')
        ->assertSet('sibling', '')
        ->assertSet('schoolTransport', false)
        ->assertSee('A matrícula de Maria Clara Teixeira foi salva.');
});

it('recusa um irmão que não está na lista', function () {
    Livewire::test(EnrollmentForm::class)
        ->set('sibling', '999')
        ->call('save')
        ->assertHasErrors(['sibling']);
});

it('limpa o formulário e as mensagens', function () {
    Livewire::test(EnrollmentForm::class)
        ->set('name', 'Ana')
        ->call('save')
        ->assertHasErrors()
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertSet('name', '');
});

it('busca, ordena e pagina a tabela de alunos', function () {
    $names = fn ($component): array => $component->viewData('students')->pluck('name')->all();

    $table = Livewire::test(StudentTable::class)
        ->assertSee('Mostrando 1 a 8 de 42');
    expect(array_slice($names($table), 0, 2))->toBe(['Ana Araújo Nascimento', 'Ana Ferreira Cavalcante']);

    $table->call('sortBy', 'name')
        ->assertSet('direction', 'desc')
        ->assertSeeHtml('aria-sort="descending"');
    expect(array_slice($names($table), 0, 2))->toBe(['Natália Nascimento Araújo', 'Natália Lima Souza']);

    $table->call('nextPage');
    expect($table->viewData('students')->firstItem())->toBe(9)
        ->and($table->viewData('students')->total())->toBe(42);

    $table->set('search', 'joao');
    expect($table->viewData('students')->currentPage())->toBe(1)
        ->and($names($table))->toBe(['João Nascimento Araújo', 'João Lima Souza', 'João Cavalcante Ferreira']);

    $table->set('search', 'xyz');
    expect($table->viewData('students')->total())->toBe(0);
    $table->assertSeeHtml('Nenhum aluno com');
});

it('ignora ordenação por coluna desconhecida', function () {
    Livewire::test(StudentTable::class)
        ->call('sortBy', 'cpf')
        ->assertSet('sort', 'name')
        ->assertSet('direction', 'asc');
});
