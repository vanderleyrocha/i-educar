<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use RectorLaravel\Set\LaravelLevelSetList;

/*
 * Fase 0 do plano de modernização (docs/modernizacao/plano-de-modernizacao.md):
 * recursos do PHP até a versão do composer.json (8.5) e do Laravel até o 13.
 *
 * As mudanças que o Rector faria no código que já existia estão em
 * rector-baseline.php e são puladas; código novo precisa estar de acordo.
 * O script .github/scripts/rector-baseline.php roda sem elas
 * (RECTOR_BASELINE=off) para regravar e conferir o baseline.
 */

$baseline = [];

if (getenv('RECTOR_BASELINE') !== 'off') {
    /** @var array<string, list<string>> $entries */
    $entries = require __DIR__ . '/rector-baseline.php';

    foreach ($entries as $rector => $files) {
        $baseline[$rector] = array_map(fn (string $file): string => __DIR__ . '/' . $file, $files);
    }
}

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/app',
        __DIR__ . '/src',
    ])
    ->withCache(__DIR__ . '/storage/framework/cache/rector')
    ->withPhpSets()
    ->withSets([
        LaravelLevelSetList::UP_TO_LARAVEL_130,
    ])
    ->withSkip($baseline);
