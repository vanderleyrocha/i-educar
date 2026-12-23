<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Support;

use Closure;
use Error;
use ParseError;

/**
 * Avalia a expressão de uma fórmula de média sem eval().
 *
 * A fórmula, depois da troca dos tokens pelos valores (FormulaTokens),
 * era executada com eval(). Esta classe aceita só a gramática que o
 * validador das fórmulas admite e dá o mesmo resultado que o PHP daria:
 *
 * - números como o PHP os lê: inteiros (com zero à esquerda são octais),
 *   decimais, expoente, inteiro grande vira float;
 * - + e - unários; * e /; + e - binários; < e > (não associativos);
 *   ternário completo e curto (?:), com a mesma regra do PHP 8 contra
 *   ternário aninhado sem parênteses; parênteses;
 * - as constantes INF, NAN, TRUE, FALSE e NULL;
 * - as operações usam os operadores nativos do PHP, então tipos, divisão
 *   inteira exata, estouro de inteiro e comparação com bool são os mesmos;
 * - os erros são os mesmos: ParseError para sintaxe inválida,
 *   DivisionByZeroError para divisão por zero e Error para constante
 *   indefinida.
 *
 * Fica de fora o que o validador nunca deixou gravar e que o eval executaria:
 * variáveis, outros operadores (**, ??, <=, <<...), comentários e qualquer
 * outro caractere, que agora são ParseError. Chamadas, "nome(...)" ou
 * "(expr)(...)", são sintaxe válida como no PHP, mas sempre dão Error: nada é
 * executado.
 *
 * A equivalência com o eval é garantida por teste diferencial
 * (tests/Unit/Modules/EvaluationRules/EvaluateAverageFormulaTest.php).
 */
final class ArithmeticExpression
{
    private const string NUMBER = '/\G(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?/';

    private const string LABEL = '/\G[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*/';

    /** Sequências que o PHP lê como outro token, nunca aceitas pelo validador. */
    private const array UNSUPPORTED = ['**', '++', '--', '//', '/*', '??', '?>', '<=', '>=', '<>', '<<', '>>', '->'];

    private const string OPERATORS = '+-*/()?:<>';

    private const string WHITESPACE = " \t\n\r";

    /** Ternário: completo, curto ou nenhum (para a regra de aninhamento). */
    private const int NOT_TERNARY = 0;

    private const int FULL_TERNARY = 1;

    private const int SHORT_TERNARY = 2;

    /** @var list<array{0: string, 1: int|float|string}> */
    private array $tokens = [];

    private int $position = 0;

    private ?string $compileError = null;

    private function __construct() {}

    /**
     * @throws ParseError quando a expressão não é válida
     * @throws Error quando a avaliação falha (divisão por zero, constante indefinida)
     */
    public static function evaluate(string $code): int|float|bool|null
    {
        return self::compile($code)();
    }

    /**
     * Valida a expressão inteira, sem avaliar, e devolve a função que a avalia.
     *
     * @return Closure(): (int|float|bool|null)
     *
     * @throws ParseError
     */
    public static function compile(string $code): Closure
    {
        $parser = new self;
        $parser->tokens = self::tokenize($code);

        [$expression] = $parser->ternary();

        if ($parser->peek() !== null) {
            throw self::syntaxError($parser->peek());
        }

        // Como no PHP: primeiro a sintaxe da expressão inteira, depois as
        // regras de compilação.
        if ($parser->compileError !== null) {
            throw new ParseError($parser->compileError);
        }

        return $expression;
    }

    /**
     * @return list<array{0: string, 1: int|float|string}>
     */
    private static function tokenize(string $code): array
    {
        $tokens = [];
        $length = strlen($code);
        $offset = 0;

        while ($offset < $length) {
            $blank = strspn($code, self::WHITESPACE, $offset);
            if ($blank > 0) {
                $offset += $blank;

                continue;
            }

            if (preg_match(self::NUMBER, $code, $match, 0, $offset) === 1) {
                $tokens[] = ['number', self::number($match[0])];
                $offset += strlen($match[0]);

                continue;
            }

            if (preg_match(self::LABEL, $code, $match, 0, $offset) === 1) {
                $tokens[] = ['name', $match[0]];
                $offset += strlen($match[0]);

                continue;
            }

            $pair = substr($code, $offset, 2);
            if (in_array($pair, self::UNSUPPORTED, true) || substr($code, $offset, 3) === '?->') {
                throw new ParseError(sprintf('syntax error, unsupported "%s"', $pair));
            }

            $char = $code[$offset];
            if (!str_contains(self::OPERATORS, $char)) {
                throw new ParseError(sprintf('syntax error, unexpected character 0x%02X', ord($char[0])));
            }

            $tokens[] = ['operator', $char];
            $offset++;
        }

        return $tokens;
    }

    /**
     * Converte um literal numérico como o compilador do PHP.
     */
    private static function number(string $literal): int|float
    {
        if (strpbrk($literal, '.eE') !== false) {
            return (float) $literal;
        }

        if (strlen($literal) > 1 && $literal[0] === '0') {
            if (strpbrk($literal, '89') !== false) {
                throw new ParseError('Invalid numeric literal');
            }

            return octdec($literal);
        }

        $integer = (int) $literal;

        return (string) $integer === $literal ? $integer : (float) $literal;
    }

    /**
     * Ternário, associativo à esquerda como no PHP. O ramo do meio é uma
     * expressão completa; o "senão" para no próximo "?".
     *
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function ternary(): array
    {
        [$expression, $kind] = $this->comparison();

        while ($this->accept('?')) {
            $then = null;
            if (!$this->accept(':')) {
                [$then] = $this->ternary();
                $this->expect(':');
            }

            [$else] = $this->comparison();

            $current = $then === null ? self::SHORT_TERNARY : self::FULL_TERNARY;
            $this->checkNesting($kind, $current);

            $condition = $expression;
            $expression = $then === null
                ? static fn (): int|float|bool|null => $condition() ?: $else()
                : static fn (): int|float|bool|null => $condition() ? $then() : $else();
            $kind = $current;
        }

        return [$expression, $kind];
    }

    /**
     * Regra do PHP 8 para ternário aninhado sem parênteses na condição. Só
     * "a ?: b ?: c" é aceito. No PHP é erro fatal de compilação.
     */
    private function checkNesting(int $condition, int $current): void
    {
        if ($condition === self::NOT_TERNARY || $this->compileError !== null) {
            return;
        }

        $this->compileError = match (true) {
            $condition === self::FULL_TERNARY && $current === self::FULL_TERNARY => 'Unparenthesized `a ? b : c ? d : e` is not supported',
            $condition === self::FULL_TERNARY => 'Unparenthesized `a ? b : c ?: d` is not supported',
            $current === self::FULL_TERNARY => 'Unparenthesized `a ?: b ? c : d` is not supported',
            default => null,
        };
    }

    /**
     * < e > não são associativos: em "a < b < c" o segundo < sobra e vira
     * erro de sintaxe, como no PHP.
     *
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function comparison(): array
    {
        [$left, $kind] = $this->additive();

        $operator = $this->peekOperator('<', '>');
        if ($operator === null) {
            return [$left, $kind];
        }

        $this->position++;
        [$right] = $this->additive();

        return [
            $operator === '<'
                ? static fn (): bool => $left() < $right()
                : static fn (): bool => $left() > $right(),
            self::NOT_TERNARY,
        ];
    }

    /**
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function additive(): array
    {
        [$left, $kind] = $this->multiplicative();

        while (($operator = $this->peekOperator('+', '-')) !== null) {
            $this->position++;
            [$right] = $this->multiplicative();

            $previous = $left;
            $left = $operator === '+'
                ? static fn (): int|float => $previous() + $right()
                : static fn (): int|float => $previous() - $right();
            $kind = self::NOT_TERNARY;
        }

        return [$left, $kind];
    }

    /**
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function multiplicative(): array
    {
        [$left, $kind] = $this->unary();

        while (($operator = $this->peekOperator('*', '/')) !== null) {
            $this->position++;
            [$right] = $this->unary();

            $previous = $left;
            $left = $operator === '*'
                ? static fn (): int|float => $previous() * $right()
                : static fn (): int|float => $previous() / $right();
            $kind = self::NOT_TERNARY;
        }

        return [$left, $kind];
    }

    /**
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function unary(): array
    {
        $operator = $this->peekOperator('+', '-');
        if ($operator === null) {
            return $this->primary();
        }

        $this->position++;
        [$operand] = $this->unary();

        return [
            $operator === '-'
                ? static fn (): int|float => -$operand()
                : static fn (): int|float => +$operand(),
            self::NOT_TERNARY,
        ];
    }

    /**
     * Número, constante ou expressão entre parênteses. Os parênteses
     * liberam o ternário de dentro da regra de aninhamento.
     *
     * @return array{0: Closure(): (int|float|bool|null), 1: int}
     */
    private function primary(): array
    {
        $token = $this->peek();

        if ($token === null) {
            throw new ParseError('syntax error, unexpected end of file');
        }

        if ($token[0] === 'number') {
            $this->position++;
            $value = $token[1];
            assert(!is_string($value));

            return [static fn (): int|float => $value, self::NOT_TERNARY];
        }

        if ($token[0] === 'name') {
            $this->position++;
            $name = (string) $token[1];

            if ($this->accept('(')) {
                $this->callArgument();

                return [$this->calls(static fn (): never => throw new Error(sprintf('Call to undefined function %s()', $name))), self::NOT_TERNARY];
            }

            return [self::constant($name), self::NOT_TERNARY];
        }

        if ($this->accept('(')) {
            [$inner] = $this->ternary();
            $this->expect(')');

            return [$this->calls($inner), self::NOT_TERNARY];
        }

        throw self::syntaxError($token);
    }

    /**
     * "(expr)(arg)" é sintaxe válida no PHP: chama o valor da expressão. Nas
     * fórmulas o valor nunca é chamável, então é Error na avaliação, depois
     * de calcular a expressão e antes do argumento, como no PHP. Nenhuma
     * função é chamada.
     *
     * @param  Closure(): (int|float|bool|null)  $callee
     * @return Closure(): (int|float|bool|null)
     */
    private function calls(Closure $callee): Closure
    {
        while ($this->accept('(')) {
            $this->callArgument();

            $previous = $callee;
            $callee = static function () use ($previous): never {
                $previous();

                throw new Error('Value not callable');
            };
        }

        return $callee;
    }

    /**
     * Argumento de chamada: nenhum ou uma expressão (a vírgula não existe
     * nas fórmulas).
     */
    private function callArgument(): void
    {
        if (!$this->accept(')')) {
            $this->ternary();
            $this->expect(')');
        }
    }

    /**
     * Constante indefinida só é erro quando avaliada, como no PHP.
     *
     * @return Closure(): (int|float|bool|null)
     */
    private static function constant(string $name): Closure
    {
        $value = match ($name) {
            'INF' => INF,
            'NAN' => NAN,
            default => match (strtolower($name)) {
                'true' => true,
                'false' => false,
                'null' => null,
                default => static fn (): never => throw new Error(sprintf('Undefined constant "%s"', $name)),
            },
        };

        return $value instanceof Closure ? $value : static fn (): float|bool|null => $value;
    }

    /**
     * @return array{0: string, 1: int|float|string}|null
     */
    private function peek(): ?array
    {
        return $this->tokens[$this->position] ?? null;
    }

    private function peekOperator(string ...$operators): ?string
    {
        $token = $this->peek();

        if ($token === null || $token[0] !== 'operator' || !in_array($token[1], $operators, true)) {
            return null;
        }

        return (string) $token[1];
    }

    private function accept(string $operator): bool
    {
        if ($this->peekOperator($operator) === null) {
            return false;
        }

        $this->position++;

        return true;
    }

    private function expect(string $operator): void
    {
        if (!$this->accept($operator)) {
            throw self::syntaxError($this->peek());
        }
    }

    /**
     * @param  array{0: string, 1: int|float|string}|null  $token
     */
    private static function syntaxError(?array $token): ParseError
    {
        if ($token === null) {
            return new ParseError('syntax error, unexpected end of file');
        }

        return new ParseError(sprintf('syntax error, unexpected "%s"', $token[1]));
    }
}
