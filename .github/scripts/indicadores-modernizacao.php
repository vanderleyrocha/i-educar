<?php

declare(strict_types=1);

/*
 * Indicadores do plano de modernização (docs/modernizacao/plano-de-modernizacao.md).
 *
 * Mede o legado que falta migrar e o código moderno que já existe. Não usa
 * vendor/ nem inicia o Laravel: lê só os arquivos versionados (git ls-files),
 * para que arquivos gerados ou ignorados não mudem os números.
 *
 * Uso:
 *   php .github/scripts/indicadores-modernizacao.php [opções]
 *
 * Opções:
 *   --root=DIR      projeto a medir (padrão: a raiz deste repositório)
 *   --compare=DIR   outro checkout (a branch base do PR) para comparar
 *   --json=ARQUIVO  grava também os valores em JSON
 *
 * A saída padrão é uma tabela em Markdown.
 */

const MARKER = '<!-- indicadores-modernizacao -->';

/** Bibliotecas de terceiros copiadas no repositório, que não são JS próprio. */
const THIRD_PARTY_JS = [
    '#/jquery/#',
    '#/jquery-maxlength/#',
    '#/select2/#',
    '#/summernote/#',
    '#\.min\.js$#',
    '#^ieducar/lib/Utils/gmaps\.js$#',
];

/**
 * Definição dos indicadores. 'better' diz para que lado o número melhora.
 *
 * @return list<array{key: string, group: string, label: string, better: 'down'|'up'|'none', goal: string}>
 */
function definitions(): array
{
    return [
        ['key' => 'intranet_pages', 'group' => 'Legado', 'label' => 'Páginas em `ieducar/intranet`', 'better' => 'down', 'goal' => '0'],
        ['key' => 'intranet_cadastro', 'group' => 'Legado', 'label' => '↳ cadastros (`clsCadastro`)', 'better' => 'down', 'goal' => '0'],
        ['key' => 'intranet_listagem', 'group' => 'Legado', 'label' => '↳ listagens (`clsListagem`)', 'better' => 'down', 'goal' => '0'],
        ['key' => 'intranet_detalhe', 'group' => 'Legado', 'label' => '↳ detalhes (`clsDetalhe`)', 'better' => 'down', 'goal' => '0'],
        ['key' => 'legacy_api_views', 'group' => 'Legado', 'label' => 'Endpoints da API legada (`modules/Api/Views`)', 'better' => 'down', 'goal' => '0'],
        ['key' => 'superglobals', 'group' => 'Legado', 'label' => 'Leituras de `$_GET`/`$_POST`/`$_REQUEST` em `ieducar/`', 'better' => 'down', 'goal' => '0'],
        ['key' => 'consulta_calls', 'group' => 'Legado', 'label' => 'Chamadas `->Consulta(` em `ieducar/`', 'better' => 'down', 'goal' => '0'],
        ['key' => 'legacy_dependent_files', 'group' => 'Legado', 'label' => 'Arquivos de `app/` e `src/` que usam o legado', 'better' => 'down', 'goal' => '0'],
        ['key' => 'controllers_with_db', 'group' => 'Legado', 'label' => 'Controllers que consultam o banco direto (`DB`)', 'better' => 'down', 'goal' => '0'],

        ['key' => 'js_own', 'group' => 'Frontend', 'label' => 'Arquivos JS próprios em `ieducar/`', 'better' => 'down', 'goal' => '0'],
        ['key' => 'js_own_jquery', 'group' => 'Frontend', 'label' => '↳ que dependem de jQuery', 'better' => 'down', 'goal' => '0'],
        ['key' => 'js_third_party', 'group' => 'Frontend', 'label' => 'Bibliotecas JS de terceiros versionadas', 'better' => 'down', 'goal' => '0'],
        ['key' => 'blade_views', 'group' => 'Frontend', 'label' => 'Views Blade', 'better' => 'none', 'goal' => '—'],

        ['key' => 'strict_types', 'group' => 'Código moderno', 'label' => 'Arquivos com `strict_types` em `app/` e `src/`', 'better' => 'up', 'goal' => 'todos'],
        ['key' => 'php_files', 'group' => 'Código moderno', 'label' => '↳ total de arquivos PHP em `app/` e `src/`', 'better' => 'none', 'goal' => '—'],
        ['key' => 'actions', 'group' => 'Código moderno', 'label' => 'Actions (`src/Modules/*/Actions`)', 'better' => 'up', 'goal' => '—'],
        ['key' => 'enums', 'group' => 'Código moderno', 'label' => 'Enums nativos', 'better' => 'up', 'goal' => '—'],
        ['key' => 'form_requests', 'group' => 'Código moderno', 'label' => 'Form Requests', 'better' => 'up', 'goal' => '—'],
        ['key' => 'api_resources', 'group' => 'Código moderno', 'label' => 'API Resources', 'better' => 'up', 'goal' => 'todos os endpoints `api/v2`'],
        ['key' => 'policies', 'group' => 'Código moderno', 'label' => 'Policies', 'better' => 'up', 'goal' => 'uma por recurso'],

        ['key' => 'phpstan_errors', 'group' => 'Qualidade', 'label' => 'Erros no baseline do PHPStan', 'better' => 'down', 'goal' => 'queda a cada trimestre'],
        ['key' => 'rector_pending', 'group' => 'Qualidade', 'label' => 'Mudanças pendentes no baseline do Rector', 'better' => 'down', 'goal' => '0'],
        ['key' => 'test_files', 'group' => 'Qualidade', 'label' => 'Arquivos de teste', 'better' => 'up', 'goal' => '—'],
    ];
}

/**
 * @return array<string, int|null> null quando o indicador não existe nesse checkout
 */
function measure(string $root): array
{
    $files = trackedFiles($root);
    $php = fn (string $prefix): array => select($files, $prefix, '.php');

    $intranet = array_filter($php('ieducar/intranet/'), fn (string $f): bool => substr_count($f, '/') === 2);
    $intranetSource = array_map(fn (string $f): string => read($root, $f), $intranet);
    $extends = fn (string $class): int => count(array_filter(
        $intranetSource,
        fn (string $source): bool => preg_match('/\bextends\s+' . $class . '\b/', $source) === 1,
    ));

    $legacySource = implode("\n", array_map(fn (string $f): string => read($root, $f), $php('ieducar/')));

    $ownJs = [];
    $thirdPartyJs = 0;

    foreach ($files as $file) {
        if (!str_ends_with($file, '.js')) {
            continue;
        }

        if (str_starts_with($file, 'public/js/') || (str_starts_with($file, 'ieducar/') && isThirdParty($file))) {
            $thirdPartyJs++;
        } elseif (str_starts_with($file, 'ieducar/')) {
            $ownJs[] = $file;
        }
    }

    $modern = [...$php('app/'), ...$php('src/')];
    $strict = 0;
    $enums = 0;

    foreach ($modern as $file) {
        $source = read($root, $file);
        $strict += countMatches('/\A<\?php\s*(?:(?:\/\*.*?\*\/|\/\/[^\n]*|#[^\n]*)\s*)*declare\s*\(\s*strict_types\s*=\s*1\s*\)/s', $source);
        $enums += countMatches('/^\s*enum\s+\w+/m', $source);
    }

    $controllersWithDb = count(array_filter(
        $php('app/Http/Controllers/'),
        fn (string $f): bool => preg_match('/Illuminate\\\\Support\\\\Facades\\\\DB\b|\\\\DB::/', read($root, $f)) === 1,
    ));

    return [
        'intranet_pages' => count($intranet),
        'intranet_cadastro' => $extends('clsCadastro'),
        'intranet_listagem' => $extends('clsListagem'),
        'intranet_detalhe' => $extends('clsDetalhe'),
        'legacy_api_views' => count(select($files, 'ieducar/modules/Api/Views/', '.php')),
        'superglobals' => countMatches('/\$_(GET|POST|REQUEST)\[/', $legacySource),
        'consulta_calls' => countMatches('/->Consulta\(/', $legacySource),
        'legacy_dependent_files' => legacyDependentFiles($root),
        'controllers_with_db' => $controllersWithDb,

        'js_own' => count($ownJs),
        'js_own_jquery' => count(array_filter(
            $ownJs,
            fn (string $f): bool => preg_match('/jQuery|\$j\s*\(/', read($root, $f)) === 1,
        )),
        'js_third_party' => $thirdPartyJs,
        'blade_views' => count(select($files, 'resources/views/', '.blade.php')),

        'strict_types' => $strict,
        'php_files' => count($modern),
        'actions' => count(array_filter($php('src/Modules/'), fn (string $f): bool => str_contains($f, '/Actions/'))),
        'enums' => $enums,
        'form_requests' => count($php('app/Http/Requests/')),
        'api_resources' => count($php('app/Http/Resources/')),
        'policies' => count($php('app/Policies/')),

        'phpstan_errors' => phpstanErrors($root),
        'rector_pending' => rectorPending($root),
        'test_files' => count(select($files, 'tests/', 'Test.php')),
    ];
}

/**
 * @return list<string>
 */
function trackedFiles(string $root): array
{
    $output = shell_exec('git -C ' . escapeshellarg($root) . ' ls-files -z');

    if (!is_string($output) || $output === '') {
        fwrite(STDERR, "Não foi possível listar os arquivos de {$root} com git ls-files.\n");
        exit(1);
    }

    return array_values(array_filter(explode("\0", $output)));
}

/**
 * @param  list<string>  $files
 * @return list<string>
 */
function select(array $files, string $prefix, string $suffix): array
{
    return array_values(array_filter(
        $files,
        fn (string $f): bool => str_starts_with($f, $prefix) && str_ends_with($f, $suffix),
    ));
}

function countMatches(string $pattern, string $subject): int
{
    $count = preg_match_all($pattern, $subject);

    if ($count === false) {
        throw new RuntimeException("Expressão regular inválida: {$pattern}");
    }

    return $count;
}

function read(string $root, string $file): string
{
    return (string) @file_get_contents($root . '/' . $file);
}

function isThirdParty(string $file): bool
{
    foreach (THIRD_PARTY_JS as $pattern) {
        if (preg_match($pattern, $file) === 1) {
            return true;
        }
    }

    return false;
}

/** Soma os "count:" do baseline do PHPStan; null se o PHPStan não foi adotado. */
function phpstanErrors(string $root): ?int
{
    $baseline = read($root, 'phpstan-baseline.neon');

    if ($baseline === '') {
        return null;
    }

    preg_match_all('/^\s*count:\s*(\d+)/m', $baseline, $matches);

    return array_sum(array_map('intval', $matches[1]));
}

/** Pares regra/arquivo no baseline do Rector; null se o Rector não foi adotado. */
function rectorPending(string $root): ?int
{
    $baseline = read($root, 'rector-baseline.php');

    if ($baseline === '') {
        return null;
    }

    return countMatches("/^        '[^']+',$/m", $baseline);
}

/** Arquivos no baseline do Pest Arch; null se os testes de arquitetura não existem. */
function legacyDependentFiles(string $root): ?int
{
    $baseline = read($root, 'tests/Arch/baseline/legacy-dependencies.php');

    if ($baseline === '') {
        return null;
    }

    return countMatches("/^    '[^']+' => \[/m", $baseline);
}

/**
 * @param  array<string, int|null>  $current
 * @param  array<string, int|null>|null  $base
 */
function markdown(array $current, ?array $base): string
{
    $lines = [MARKER, '## Indicadores de modernização'];

    if ($base !== null) {
        $lines[] = '';
        $lines[] = 'Comparação com a branch base. ✅ melhorou · ⚠️ piorou.';
    }

    $group = null;

    foreach (definitions() as $definition) {
        if ($definition['group'] !== $group) {
            $group = $definition['group'];
            $lines[] = '';
            $lines[] = "### {$group}";
            $lines[] = '';
            $lines[] = $base !== null
                ? "| Indicador | Base | Este PR | Diferença | Meta |\n|---|---:|---:|---:|---|"
                : "| Indicador | Valor | Meta |\n|---|---:|---|";
        }

        $key = $definition['key'];
        $value = formatValue($key, $current);
        $row = "| {$definition['label']} | ";

        $row .= $base !== null
            ? formatValue($key, $base) . " | {$value} | " . formatDelta($current[$key], $base[$key] ?? null, $definition['better'])
            : $value;

        $lines[] = $row . " | {$definition['goal']} |";
    }

    $lines[] = '';
    $lines[] = '<sub>Gerado por <code>.github/scripts/indicadores-modernizacao.php</code> a partir dos arquivos versionados. Rode localmente com <code>composer metrics</code>.</sub>';

    return implode("\n", $lines) . "\n";
}

/**
 * @param  array<string, int|null>  $values
 */
function formatValue(string $key, array $values): string
{
    $value = $values[$key] ?? null;

    if ($value === null) {
        return '—';
    }

    if ($key === 'strict_types' && ($values['php_files'] ?? 0) > 0) {
        return number_format($value, 0, ',', '.') . ' (' . number_format(100 * $value / $values['php_files'], 1, ',', '.') . '%)';
    }

    return number_format($value, 0, ',', '.');
}

function formatDelta(?int $current, ?int $base, string $better): string
{
    if ($current === null || $base === null || $current === $base) {
        return '';
    }

    $delta = $current - $base;
    $text = ($delta > 0 ? '+' : '−') . number_format(abs($delta), 0, ',', '.');

    if ($better === 'none') {
        return $text;
    }

    $improved = ($better === 'down') === ($delta < 0);

    return $text . ($improved ? ' ✅' : ' ⚠️');
}

/**
 * @param  list<string>  $arguments
 */
function option(array $arguments, string $name): ?string
{
    foreach ($arguments as $argument) {
        if (str_starts_with($argument, "--{$name}=")) {
            return substr($argument, strlen($name) + 3);
        }
    }

    return null;
}

/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];

$root = rtrim(str_replace('\\', '/', option($arguments, 'root') ?? dirname(__DIR__, 2)), '/');
$compare = option($arguments, 'compare');
$jsonFile = option($arguments, 'json');

$current = measure($root);
$base = $compare !== null ? measure(rtrim(str_replace('\\', '/', $compare), '/')) : null;

if ($jsonFile !== null) {
    file_put_contents($jsonFile, json_encode(
        ['current' => $current, 'base' => $base],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
    ) . "\n");
}

echo markdown($current, $base);
