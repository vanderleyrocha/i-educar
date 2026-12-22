<?php

declare(strict_types=1);

use Tests\Arch\Support\Baseline;
use Tests\Arch\Support\SourceScanner;

/*
 * Fase 1 do plano de modernização (docs/modernizacao/plano-de-modernizacao.md):
 * nenhum uso novo de $_GET, $_POST, $_REQUEST, $_COOKIE ou $_FILES em app/,
 * src/ e ieducar/.
 *
 * Ler a requisição direto pelas superglobais espalha a validação (ou a falta
 * dela) pelo código. Use o Request do Laravel, que já converte o tipo:
 *
 *   request()->integer('cod_aluno')        no lugar de $_GET['cod_aluno']
 *   request()->string('nome')->trim()      no lugar de $_POST['nome']
 *   request()->boolean('ativo')
 *   request()->date('data', 'd/m/Y')
 *   request()->file('arquivo')              no lugar de $_FILES['arquivo']
 *
 * Em app/ e src/, prefira um Form Request.
 *
 * O baseline (tests/Arch/baseline/superglobals.php) guarda quantos usos cada
 * arquivo tinha. Ele só pode diminuir: ao tirar usos de um arquivo, rode
 * composer test:arch:baseline e inclua o baseline no PR.
 */

it('não acrescenta leituras diretas de $_GET, $_POST, $_REQUEST, $_COOKIE ou $_FILES', function () {
    $current = SourceScanner::superglobalUses();

    if (Baseline::shouldUpdate()) {
        Baseline::write(
            'superglobals',
            'Usos de $_GET, $_POST, $_REQUEST, $_COOKIE e $_FILES por arquivo de app/, src/ e ieducar/.',
            $current,
        );
        $this->markTestSkipped('Baseline de superglobais regravado.');
    }

    $baseline = Baseline::read('superglobals');
    $new = [];
    $resolved = [];

    foreach ($current as $file => $counts) {
        foreach ($counts as $superglobal => $count) {
            $allowed = $baseline[$file][$superglobal] ?? 0;

            if ($count > $allowed) {
                $new[] = "{$file}: {$superglobal} ({$allowed} → {$count})";
            }
        }
    }

    foreach ($baseline as $file => $counts) {
        foreach ($counts as $superglobal => $allowed) {
            $count = $current[$file][$superglobal] ?? 0;

            if ($count < $allowed) {
                $resolved[] = "{$file}: {$superglobal} ({$allowed} → {$count})";
            }
        }
    }

    expect($new)->toBeEmpty(
        "Código novo não pode ler a requisição pelas superglobais. Use request()->integer(),\n"
        . "request()->string(), request()->boolean(), request()->file() ou um Form Request.\n"
        . "Usos novos:\n  " . implode("\n  ", $new)
    );

    expect($resolved)->toBeEmpty(
        "Estes arquivos têm menos usos de superglobais que o baseline. Rode\n"
        . "composer test:arch:baseline e inclua tests/Arch/baseline/superglobals.php no PR.\n"
        . "Reduções:\n  " . implode("\n  ", $resolved)
    );
});
