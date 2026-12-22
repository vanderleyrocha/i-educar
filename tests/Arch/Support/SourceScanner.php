<?php

declare(strict_types=1);

namespace Tests\Arch\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Lê o código de app/ e src/ uma única vez e responde às perguntas que o Pest
 * Arch não consegue responder sozinho:
 *
 * - quais classes do legado (as que o Composer carrega por classmap a partir
 *   de ieducar/, sem namespace) cada arquivo usa;
 * - quais arquivos não declaram strict_types;
 * - quantas vezes cada arquivo de app/, src/ e ieducar/ lê a requisição
 *   direto pelas superglobais ($_GET, $_POST...).
 *
 * O Pest Arch monta as camadas a partir dos namespaces PSR-4 e, por isso, não
 * enxerga classes como clsBanco ou Portabilis_Utils_Database.
 */
final class SourceScanner
{
    /** Pastas analisadas, relativas à raiz do projeto. */
    public const array DIRECTORIES = ['app', 'src'];

    /** Superglobais com dados da requisição. */
    public const array SUPERGLOBALS = ['_GET', '_POST', '_REQUEST', '_COOKIE', '_FILES'];

    /** @var array{legacy: array<string, list<string>>, withoutStrictTypes: list<string>, superglobals: array<string, array<string, int>>}|null */
    private static ?array $result = null;

    /**
     * Classes do legado usadas por arquivo.
     *
     * @return array<string, list<string>> caminho relativo => classes, em ordem alfabética
     */
    public static function legacyDependencies(): array
    {
        return self::scan()['legacy'];
    }

    /**
     * Arquivos que não começam com declare(strict_types=1).
     *
     * @return list<string> caminhos relativos, em ordem alfabética
     */
    public static function filesWithoutStrictTypes(): array
    {
        return self::scan()['withoutStrictTypes'];
    }

    /**
     * Usos das superglobais da requisição por arquivo de app/, src/ e
     * ieducar/ (versionados no Git).
     *
     * @return array<string, array<string, int>> caminho => [superglobal => usos]
     */
    public static function superglobalUses(): array
    {
        return self::scan()['superglobals'];
    }

    public static function basePath(string $path = ''): string
    {
        $base = str_replace('\\', '/', dirname(__DIR__, 3));

        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }

    /**
     * @return array{legacy: array<string, list<string>>, withoutStrictTypes: list<string>, superglobals: array<string, array<string, int>>}
     */
    private static function scan(): array
    {
        if (self::$result !== null) {
            return self::$result;
        }

        $legacyClasses = self::legacyClasses();
        $parser = (new ParserFactory)->createForHostVersion();
        $legacy = [];
        $withoutStrictTypes = [];
        $superglobals = [];

        foreach (self::files() as $relativePath) {
            $statements = self::parse($parser, $relativePath);

            if (!self::declaresStrictTypes($statements)) {
                $withoutStrictTypes[] = $relativePath;
            }

            $used = self::usedLegacyClasses($statements, $legacyClasses);

            if ($used !== []) {
                $legacy[$relativePath] = $used;
            }

            $superglobals[$relativePath] = self::countSuperglobals($statements);
        }

        foreach (self::trackedFiles('ieducar') as $relativePath) {
            $superglobals[$relativePath] = self::countSuperglobals(self::parse($parser, $relativePath));
        }

        ksort($legacy);
        sort($withoutStrictTypes);
        $superglobals = array_filter($superglobals);
        ksort($superglobals);

        return self::$result = [
            'legacy' => $legacy,
            'withoutStrictTypes' => $withoutStrictTypes,
            'superglobals' => $superglobals,
        ];
    }

    /**
     * Classes do classmap do Composer cujo arquivo fica em ieducar/.
     *
     * Os pacotes de packages/ ficam de fora de propósito: o CI instala sem
     * eles, e o resultado precisa ser o mesmo nos dois ambientes.
     *
     * @return array<string, string> nome em minúsculas => nome original
     */
    private static function legacyClasses(): array
    {
        $classmapFile = self::basePath('vendor/composer/autoload_classmap.php');

        if (!is_file($classmapFile)) {
            throw new RuntimeException('Rode composer install antes dos testes de arquitetura.');
        }

        /** @var array<string, string> $classmap */
        $classmap = require $classmapFile;
        $legacyDirectory = self::basePath('ieducar') . '/';
        $classes = [];

        foreach ($classmap as $class => $file) {
            $file = str_replace('\\', '/', (string) realpath($file));

            if (str_starts_with($file, $legacyDirectory)) {
                $classes[strtolower($class)] = $class;
            }
        }

        return $classes;
    }

    /**
     * @return list<string>
     */
    private static function files(): array
    {
        $files = [];

        foreach (self::DIRECTORIES as $directory) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(self::basePath($directory), RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $path = str_replace('\\', '/', $file->getPathname());
                $files[] = substr($path, strlen(self::basePath()) + 1);
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @return array<Node>
     */
    private static function parse(Parser $parser, string $relativePath): array
    {
        $statements = $parser->parse((string) file_get_contents(self::basePath($relativePath)));

        if ($statements === null) {
            throw new RuntimeException("Não foi possível ler {$relativePath}.");
        }

        $traverser = new NodeTraverser(new NameResolver);

        return $traverser->traverse($statements);
    }

    /**
     * Arquivos .php versionados no Git dentro de $directory. No legado há
     * arquivos gerados e instalados por pacotes, que não podem mudar o
     * resultado entre a máquina do desenvolvedor e o CI.
     *
     * @return list<string>
     */
    private static function trackedFiles(string $directory): array
    {
        $output = shell_exec('git -C ' . escapeshellarg(self::basePath()) . ' ls-files -z -- ' . escapeshellarg($directory));

        if (!is_string($output) || $output === '') {
            throw new RuntimeException("Não foi possível listar os arquivos de {$directory} com git ls-files.");
        }

        $files = array_values(array_filter(
            explode("\0", $output),
            fn (string $file) => str_ends_with($file, '.php'),
        ));
        sort($files);

        return $files;
    }

    /**
     * @param  array<Node>  $statements
     * @return array<string, int> superglobal => usos (só as que aparecem)
     */
    private static function countSuperglobals(array $statements): array
    {
        $counts = [];

        /** @var list<Node\Expr\Variable> $variables */
        $variables = (new NodeFinder)->findInstanceOf($statements, Node\Expr\Variable::class);

        foreach ($variables as $variable) {
            if (is_string($variable->name) && in_array($variable->name, self::SUPERGLOBALS, true)) {
                $name = '$' . $variable->name;
                $counts[$name] = ($counts[$name] ?? 0) + 1;
            }
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @param  array<Node>  $statements
     */
    private static function declaresStrictTypes(array $statements): bool
    {
        $first = $statements[0] ?? null;

        if (!$first instanceof Declare_) {
            return false;
        }

        foreach ($first->declares as $declare) {
            if ($declare->key->toString() === 'strict_types'
                && $declare->value instanceof Node\Scalar\Int_
                && $declare->value->value === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<Node>  $statements
     * @param  array<string, string>  $legacyClasses
     * @return list<string>
     */
    private static function usedLegacyClasses(array $statements, array $legacyClasses): array
    {
        $used = [];

        /** @var list<Node\Name> $names */
        $names = (new NodeFinder)->findInstanceOf($statements, Node\Name::class);

        foreach ($names as $name) {
            $key = strtolower(ltrim($name->toString(), '\\'));

            if (isset($legacyClasses[$key])) {
                $used[$legacyClasses[$key]] = true;
            }
        }

        $used = array_keys($used);
        sort($used);

        return $used;
    }
}
