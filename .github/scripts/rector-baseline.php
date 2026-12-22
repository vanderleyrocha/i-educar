<?php

declare(strict_types=1);

/*
 * Baseline do Rector (Fase 0 do plano de modernização).
 *
 * O Rector não tem baseline próprio. Este script roda o Rector em modo
 * dry-run sem as exceções e registra, para cada regra, os arquivos que ela
 * mudaria hoje. O rector.php pula essas combinações, então a simulação só
 * aponta código novo.
 *
 * Uso:
 *   php .github/scripts/rector-baseline.php           regrava rector-baseline.php
 *   php .github/scripts/rector-baseline.php --check   só compara (usado no CI)
 *
 * No modo --check, falha quando aparece uma mudança nova (corrija o código,
 * de preferência rodando composer rector:fix no arquivo) ou quando uma entrada
 * do baseline não é mais necessária (rode composer rector:baseline).
 */

const BASELINE_FILE = 'rector-baseline.php';

$root = dirname(__DIR__, 2);
/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];
$check = in_array('--check', $arguments, true);

chdir($root);
putenv('RECTOR_BASELINE=off');

$command = escapeshellarg(PHP_BINARY) . ' vendor/bin/rector process --dry-run --output-format=json --no-progress-bar';
$output = shell_exec($command);
$fileDiffs = fileDiffs(is_string($output) ? $output : '');

/** @var array<string, list<string>> $current regra => arquivos */
$current = [];
/** @var array<string, string> $diffs arquivo => diff */
$diffs = [];

foreach ($fileDiffs as $fileDiff) {
    $diffs[$fileDiff['file']] = $fileDiff['diff'];

    foreach ($fileDiff['rectors'] as $rector) {
        $current[$rector][] = $fileDiff['file'];
    }
}

ksort($current);

foreach ($current as $rector => $files) {
    $files = array_values(array_unique($files));
    sort($files);
    $current[$rector] = $files;
}

if (!$check) {
    file_put_contents($root . '/' . BASELINE_FILE, render($current));
    $total = array_sum(array_map('count', $current));
    echo "Baseline do Rector regravado: {$total} entradas em " . count($current) . " regras.\n";
    exit(0);
}

/** @var array<string, list<string>> $baseline */
$baseline = is_file($root . '/' . BASELINE_FILE) ? require $root . '/' . BASELINE_FILE : [];

$new = difference($current, $baseline);
$resolved = difference($baseline, $current);

if ($new !== []) {
    echo "::error::O Rector mudaria código novo. Rode composer rector:fix nos arquivos abaixo (ou aplique a mudança à mão) e inclua o resultado no PR.\n\n";

    foreach ($new as $rector => $files) {
        echo '- ' . shortName($rector) . "\n";

        foreach ($files as $file) {
            echo "    {$file}\n";
        }
    }

    foreach (array_unique(array_merge(...array_values($new))) as $file) {
        echo "\n--- {$file}\n" . $diffs[$file];
    }
}

if ($resolved !== []) {
    echo "::error::Estas entradas do baseline do Rector não são mais necessárias. Rode composer rector:baseline e inclua rector-baseline.php no PR.\n\n";

    foreach ($resolved as $rector => $files) {
        echo '- ' . shortName($rector) . ': ' . implode(', ', $files) . "\n";
    }
}

if ($new === [] && $resolved === []) {
    $total = array_sum(array_map('count', $baseline));
    echo "Rector: nenhuma mudança fora do baseline ({$total} entradas).\n";
    exit(0);
}

exit(1);

/**
 * Lê a saída JSON do Rector e sai com erro se ela não tiver o formato esperado.
 *
 * @return list<array{file: string, diff: string, rectors: list<string>}>
 */
function fileDiffs(string $output): array
{
    $result = json_decode($output, true);

    if (!is_array($result) || !is_array($result['totals'] ?? null)) {
        fwrite(STDERR, "O Rector não devolveu um resultado válido:\n{$output}\n");
        exit(1);
    }

    if (($result['totals']['errors'] ?? 0) !== 0) {
        fwrite(STDERR, "O Rector encontrou erros ao ler o código:\n" . json_encode($result['errors'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        exit(1);
    }

    $fileDiffs = [];

    foreach (is_array($result['file_diffs'] ?? null) ? $result['file_diffs'] : [] as $fileDiff) {
        if (!is_array($fileDiff) || !is_string($fileDiff['file'] ?? null) || !is_string($fileDiff['diff'] ?? null) || !is_array($fileDiff['applied_rectors'] ?? null)) {
            fwrite(STDERR, "Formato inesperado na saída do Rector.\n");
            exit(1);
        }

        $fileDiffs[] = [
            'file' => str_replace('\\', '/', $fileDiff['file']),
            'diff' => $fileDiff['diff'],
            'rectors' => array_values(array_filter($fileDiff['applied_rectors'], 'is_string')),
        ];
    }

    return $fileDiffs;
}

/**
 * Entradas de $a que não estão em $b.
 *
 * @param  array<string, list<string>>  $a
 * @param  array<string, list<string>>  $b
 * @return array<string, list<string>>
 */
function difference(array $a, array $b): array
{
    $difference = [];

    foreach ($a as $rector => $files) {
        $missing = array_values(array_diff($files, $b[$rector] ?? []));

        if ($missing !== []) {
            $difference[$rector] = $missing;
        }
    }

    return $difference;
}

function shortName(string $class): string
{
    $position = strrpos($class, '\\');

    return $position === false ? $class : substr($class, $position + 1);
}

/**
 * @param  array<string, list<string>>  $baseline
 */
function render(array $baseline): string
{
    $lines = [
        '<?php',
        '',
        '// Mudanças que o Rector faria no código que já existia, por regra.',
        '// Gerado por composer rector:baseline. Só pode diminuir: não acrescente',
        '// entradas à mão. Para aplicar uma regra numa pasta, veja o CONTRIBUTING.md.',
        '',
        'return [',
    ];

    foreach ($baseline as $rector => $files) {
        $lines[] = '    \\' . $rector . '::class => [';

        foreach ($files as $file) {
            $lines[] = '        ' . var_export($file, true) . ',';
        }

        $lines[] = '    ],';
    }

    $lines[] = '];';

    return implode("\n", $lines) . "\n";
}
