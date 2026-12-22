<?php

declare(strict_types=1);

namespace Tests\Arch\Support;

/**
 * Baselines dos testes de arquitetura: o estado do código quando a regra foi
 * adotada. Eles só podem diminuir.
 *
 * Para regravar depois de corrigir código: composer test:arch:baseline
 */
final class Baseline
{
    public static function shouldUpdate(): bool
    {
        return getenv('ARCH_BASELINE') === 'update';
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function read(string $name): array
    {
        $file = self::path($name);

        return is_file($file) ? require $file : [];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function write(string $name, string $description, array $data): void
    {
        $contents = "<?php\n\n"
            . "// {$description}\n"
            . "// Gerado por composer test:arch:baseline. Só pode diminuir: não acrescente\n"
            . "// entradas à mão.\n\n"
            . 'return ' . self::export($data) . ";\n";

        file_put_contents(self::path($name), $contents);
    }

    private static function path(string $name): string
    {
        return dirname(__DIR__) . "/baseline/{$name}.php";
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function export(array $data, int $level = 0): string
    {
        if ($data === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $level + 1);
        $isList = array_is_list($data);
        $lines = [];

        foreach ($data as $key => $value) {
            $item = is_array($value) ? self::export($value, $level + 1) : var_export($value, true);
            $lines[] = $indent . ($isList ? '' : var_export($key, true) . ' => ') . $item . ',';
        }

        return "[\n" . implode("\n", $lines) . "\n" . str_repeat('    ', $level) . ']';
    }
}
