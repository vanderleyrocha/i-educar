<?php

declare(strict_types=1);

use Tests\Arch\Support\Baseline;
use Tests\Arch\Support\SourceScanner;

/*
 * Fase 0 do plano de modernização (docs/modernizacao/plano-de-modernizacao.md).
 *
 * app/ e src/ ainda dependem do legado de ieducar/ e de arquivos sem
 * strict_types. O estado de quando as regras foram adotadas está em
 * tests/Arch/baseline/. Os testes abaixo falham nos dois sentidos:
 *
 * - quando o código passa a depender de algo novo (corrija o código);
 * - quando uma entrada do baseline deixa de ser necessária (rode
 *   composer test:arch:baseline e inclua o arquivo no PR).
 */

it('não acrescenta dependências do legado de ieducar/ em app/ e src/', function () {
    $current = SourceScanner::legacyDependencies();

    if (Baseline::shouldUpdate()) {
        Baseline::write(
            'legacy-dependencies',
            'Classes do legado (ieducar/) usadas por arquivo de app/ e src/.',
            $current,
        );
        $this->markTestSkipped('Baseline de dependências do legado regravado.');
    }

    $baseline = Baseline::read('legacy-dependencies');
    $new = [];
    $resolved = [];

    foreach ($current as $file => $classes) {
        $added = array_values(array_diff($classes, $baseline[$file] ?? []));

        if ($added !== []) {
            $new[$file] = $added;
        }
    }

    foreach ($baseline as $file => $classes) {
        $removed = array_values(array_diff($classes, $current[$file] ?? []));

        if ($removed !== []) {
            $resolved[$file] = $removed;
        }
    }

    expect($new)->toBeEmpty(
        "Código novo não pode usar classes do legado de ieducar/ (clsBanco, CoreExt_*, Portabilis_*...).\n"
        . "Use os models Eloquent, Actions e serviços de app/ e src/.\n"
        . 'Novas dependências: ' . json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );

    expect($resolved)->toBeEmpty(
        "Estas dependências do legado não existem mais. Rode composer test:arch:baseline\n"
        . "e inclua tests/Arch/baseline/legacy-dependencies.php no PR.\n"
        . 'Resolvidas: ' . json_encode($resolved, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
});

it('declara strict_types em todo arquivo novo de app/ e src/', function () {
    $current = SourceScanner::filesWithoutStrictTypes();

    if (Baseline::shouldUpdate()) {
        Baseline::write(
            'without-strict-types',
            'Arquivos de app/ e src/ que ainda não declaram strict_types.',
            $current,
        );
        $this->markTestSkipped('Baseline de strict_types regravado.');
    }

    $baseline = Baseline::read('without-strict-types');
    $new = array_values(array_diff($current, $baseline));
    $resolved = array_values(array_diff($baseline, $current));

    expect($new)->toBeEmpty(
        "Todo arquivo novo deve começar com declare(strict_types=1);\n"
        . 'Arquivos: ' . implode(', ', $new)
    );

    expect($resolved)->toBeEmpty(
        "Estes arquivos já declaram strict_types ou não existem mais. Rode\n"
        . "composer test:arch:baseline e inclua tests/Arch/baseline/without-strict-types.php no PR.\n"
        . 'Arquivos: ' . implode(', ', $resolved)
    );
});
