<?php

use Database\Factories\LegacyAverageFormulaFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('aceita as fórmulas que o cadastro aceita', function () {
    LegacyAverageFormulaFactory::new()->create(['average' => '(Se / Et * 0.6) + (Rc * 0.4)']);
    LegacyAverageFormulaFactory::new()->create(['average' => 'Rc > Se / Et ? Rc : Se / Et']);

    $this->artisan('evaluation:check-formulas')
        ->expectsOutputToContain('fórmulas de média são aceitas')
        ->assertExitCode(0);
});

test('lista as fórmulas gravadas por fora do cadastro que o avaliador recusa', function () {
    $recusada = LegacyAverageFormulaFactory::new()->create(['name' => 'Fórmula antiga', 'average' => 'max(E1, E2)']);
    LegacyAverageFormulaFactory::new()->create(['average' => 'Se / Et']);

    $this->artisan('evaluation:check-formulas')
        ->expectsOutputToContain('não são aceitas')
        ->expectsTable(['ID', 'Nome', 'Fórmula', 'Erro'], [
            [$recusada->getKey(), 'Fórmula antiga', 'max(E1, E2)', 'syntax error, unexpected character 0x2C'],
        ])
        ->assertExitCode(1);
});
