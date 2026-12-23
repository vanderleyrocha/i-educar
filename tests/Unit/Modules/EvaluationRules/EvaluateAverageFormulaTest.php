<?php

use iEducar\Modules\EvaluationRules\Actions\EvaluateAverageFormula;
use iEducar\Modules\EvaluationRules\Data\AverageFormula;
use iEducar\Modules\EvaluationRules\Support\ArithmeticExpression;
use iEducar\Modules\EvaluationRules\Support\FormulaTokens;

/**
 * Oráculo: FormulaMedia_Model_Formula como era antes da extração, com
 * eval(). Código copiado literalmente do branch 2.12; não altere.
 */
class FormulaMediaOraculo extends FormulaMedia_Model_Formula
{
    /**
     * Tokens válidos para ser utilizado pela fórmula.
     *
     * - Se: soma das notas de todas as etapas
     * - Et: total de etapas
     * - E1 a E10: nota na etapa En (fica limitado a 10 etapas)
     * - /: divisão
     * - *: multiplicação
     * - x: alias para *
     * - (: abre parêntese
     * - ): fecha parêntese
     *
     * @var array
     */
    protected $_tokens = [
        'Se', 'Et', 'Rc',
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
        'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C7', 'C8', 'C9', 'C10',
        'RSP1', 'RSP2', 'RSP3', 'RSP4', 'RSP5', 'RSP6', 'RSP7', 'RSP8', 'RSP9', 'RSP10',
        'RSPS1', 'RSPS2', 'RSPS3', 'RSPS4', 'RSPS5', 'RSPS6', 'RSPS7', 'RSPS8', 'RSPS9', 'RSPS10',
        'RSPM1', 'RSPM2', 'RSPM3', 'RSPM4', 'RSPM5', 'RSPM6', 'RSPM7', 'RSPM8', 'RSPM9', 'RSPM10',
        '/', '*', 'x', '+',
        '(', ')',
        '?', ':',
        '>', '<',
    ];

    /**
     * Tokens que podem ser substituídos por valores numéricos.
     *
     * @var array
     */
    protected $_tokenNumerics = [
        'Se', 'Et', 'Rc',
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
        'C1', 'C2', 'C3', 'C4', 'C5', 'C6', 'C7', 'C8', 'C9', 'C10',
        'RSP1', 'RSP2', 'RSP3', 'RSP4', 'RSP5', 'RSP6', 'RSP7', 'RSP8', 'RSP9', 'RSP10',
        'RSPS1', 'RSPS2', 'RSPS3', 'RSPS4', 'RSPS5', 'RSPS6', 'RSPS7', 'RSPS8', 'RSPS9', 'RSPS10',
        'RSPM1', 'RSPM2', 'RSPM3', 'RSPM4', 'RSPM5', 'RSPM6', 'RSPM7', 'RSPM8', 'RSPM9', 'RSPM10',
    ];

    /**
     * Tokens que podem ser substituídos pelo parâmetro substituiMenorNotaRc.
     *
     * @var array
     */
    protected $_tokenEtapas = [
        'E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7', 'E8', 'E9', 'E10',
    ];

    /**
     * Verifica se um token pode receber um valor numérico.
     *
     * @param string $token
     * @return bool
     */
    private function isEtapaToken($token)
    {
        return in_array($token, $this->_tokenEtapas);
    }

    /**
     * @param array $values
     * @return array
     */
    private function substituiMenorNotaPorRecuperacao($values)
    {
        $menorEtapa = null;

        foreach (array_reverse($values) as $key => $value) {
            if ($this->isEtapaToken($key)) {
                if (empty($menorEtapa)) {
                    $menorEtapa = $key;
                } elseif ($value < $values[$menorEtapa]) {
                    $menorEtapa = $key;
                }
            }
        }
        if ($values['Rc'] > $values[$menorEtapa]) {
            $values[$menorEtapa] = $values['Rc'];
        }

        return $values;
    }

    /**
     * Executa o código da fórmula usando eval.
     *
     * @param string $code
     * @return float|null
     */
    protected function _exec($code)
    {
        $result = null;

        eval('?><?php $result = ' . $code . '; ?>');

        return $result;
    }

    /**
     * Retorna os tokens permitidos para uma fórmula.
     *
     * @return array
     */
    public function getTokens()
    {
        return $this->_tokens;
    }

    /**
     * Verifica se um token pode receber um valor numérico.
     *
     * @param string $token
     * @return bool
     */
    public function isNumericToken($token)
    {
        return in_array($token, $this->_tokenNumerics);
    }

    /**
     * Substitui os tokens numéricos de uma fórmula, através de um array
     * associativo.
     *
     * <code>
     * <?php
     * $values = array(
     *   'E1' => 5,
     *   'E2' => 7,
     *   'E3' => 8,
     *   'E4' => 10,
     *   'Et' => 4,
     *   'Rc' => 0,
     *   'Se' => 30
     * );
     *
     * $formula = $formulaModel->replaceTokens($formulaModel->formulaMedia, $values);
     * </code>
     *
     * @param string $formula
     * @param array  $values
     * @return string
     */
    public function replaceTokens($formula, $values = [])
    {
        $formula = $this->replaceAliasTokens($formula);

        if ($this->substituiMenorNotaRc && is_numeric($values['Rc'])) {
            $values = $this->substituiMenorNotaPorRecuperacao($values);
        }

        $patterns = [];
        foreach ($values as $key => $value) {
            if ($this->isNumericToken($key)) {
                // Usa @ como delimitador para evitar problemas com o sinal de divisão
                $patterns[$key] = '@' . $key . '@';
            }
        }

        // Substitui os tokens
        $replaced = preg_replace($patterns, $values, $formula);

        // Zera os parâmetros faltantes para não dar erro na formular
        return $this->fixedUndefinedParams($replaced);
    }

    /**
     * Troca os tokens de alias pelos usados durante a execução da fórmula.
     *
     * @param string $formula
     * @return string
     */
    public function replaceAliasTokens($formula)
    {
        return preg_replace(['/\(/', '/\)/', '/x/'], [' ( ', ' ) ', '*'], $formula);
    }

    /**
     * @return float|null
     */
    public function execFormulaMedia(array $values = [])
    {
        $formula = $this->replaceTokens($this->formulaMedia, $values);

        return $this->_exec($formula);
    }

    private function fixedUndefinedParams($replaced): ?string
    {
        if ($replaced === null) {
            return null;
        }

        $patterns = [];
        $zeroValue = [];
        foreach ($this->_tokenNumerics as $key => $value) {
            $zeroValue[] = 0;
            $patterns[$key] = '@' . $value . '@';
        }

        return preg_replace($patterns, $zeroValue, $replaced);
    }
}

/**
 * Resultado comparável: o valor com o tipo, ou a classe da exceção.
 */
function resultadoDaFormula(callable $calculo): string
{
    try {
        $valor = $calculo();
    } catch (Throwable $erro) {
        return 'erro:' . $erro::class;
    }

    if (is_float($valor) && is_nan($valor)) {
        return 'float:NAN';
    }

    return get_debug_type($valor) . ':' . var_export($valor, true);
}

/**
 * Calcula a fórmula no oráculo (eval) e na entidade, que agora delega para
 * EvaluateAverageFormula.
 *
 * @return array{0: string, 1: string}
 */
function calcularNasDuasFormas(mixed $expressao, array $valores, bool $substituiMenor): array
{
    $dados = ['formulaMedia' => $expressao, 'substituiMenorNotaRc' => $substituiMenor];

    return [
        resultadoDaFormula(fn () => (new FormulaMediaOraculo($dados))->execFormulaMedia($valores)),
        resultadoDaFormula(fn () => (new FormulaMedia_Model_Formula($dados))->execFormulaMedia($valores)),
    ];
}

/**
 * Gerador de expressões com os tokens que o validador aceita, separados por
 * espaço como o validador exige. Parte delas é inválida de propósito.
 */
final class GeradorDeFormulas
{
    private const array LITERAIS = [
        '0', '1', '2', '3', '4', '10', '0.5', '.5', '1.', '0.6', '0.4', '1e1', '1E-1',
        '2.5e+0', '010', '007', '00', '+1', '-1', '+0.5', '-0.25',
        '9223372036854775807', '9223372036854775808',
    ];

    public function __construct(private int $semente) {}

    public function expressao(int $profundidade = 0): string
    {
        $opcao = $profundidade > 3 ? 0 : $this->sorteio(0, 9);

        return match ($opcao) {
            0, 1 => $this->folha(),
            2, 3 => $this->expressao($profundidade + 1) . ' ' . $this->um(['+', '*', '/', 'x']) . ' ' . $this->expressao($profundidade + 1),
            4 => '(' . $this->expressao($profundidade + 1) . ')',
            5 => '( ' . $this->expressao($profundidade + 1) . ' )',
            6 => $this->expressao($profundidade + 1) . ' ' . $this->um(['<', '>']) . ' ' . $this->expressao($profundidade + 1),
            7 => $this->expressao($profundidade + 1) . ' ? ' . $this->expressao($profundidade + 1) . ' : ' . $this->expressao($profundidade + 1),
            8 => $this->expressao($profundidade + 1) . ' ' . $this->um(['?:', '? :']) . ' ' . $this->expressao($profundidade + 1),
            default => $this->um(['+', '-']) . $this->folha(),
        };
    }

    /**
     * Estraga uma expressão válida: tira, repete ou acrescenta um token.
     */
    public function mutacao(string $expressao): string
    {
        $tokens = explode(' ', $expressao);
        $posicao = $this->sorteio(0, count($tokens) - 1);

        match ($this->sorteio(0, 2)) {
            0 => array_splice($tokens, $posicao, 1),
            1 => array_splice($tokens, $posicao, 0, [$tokens[$posicao]]),
            default => array_splice($tokens, $posicao, 0, [$this->um(['(', ')', '?', ':', '<', '>', '+', '*', '/', 'E1', '1'])]),
        };

        return implode(' ', $tokens);
    }

    /**
     * @return array<string, mixed>
     */
    public function valores(bool $substituiMenor): array
    {
        $possiveis = [0, 1, 5, 7, 10, 2.5, 6.75, 0.1, 9.99, 7.0, 3.3333333333333335, -1, '7.5', '8', '', null, true, false, 1.0E+20, PHP_INT_MAX, 'abc'];
        $valores = [];

        foreach (FormulaTokens::NUMERIC_TOKENS as $token) {
            if ($this->sorteio(0, 2) > 0) {
                $valores[$token] = $this->um($possiveis);
            }
        }

        if ($substituiMenor) {
            // Sem Rc ou sem nota de etapa o legado emite avisos de chave
            // indefinida; esses casos ficam fora do sorteio.
            $valores['Rc'] = $this->um([0, 4, 6.5, 10, '8', null]);
            $valores['E' . $this->sorteio(1, 10)] = $this->um([0, 3, 5.5, 9]);
        }

        // A ordem das chaves muda o resultado da troca de tokens.
        $chaves = array_keys($valores);
        usort($chaves, fn () => $this->sorteio(-1, 1));

        return array_combine($chaves, array_map(fn ($chave) => $valores[$chave], $chaves));
    }

    public function sorteio(int $minimo, int $maximo): int
    {
        $this->semente = ($this->semente * 1103515245 + 12345) & 0x7FFFFFFF;

        return $minimo + $this->semente % ($maximo - $minimo + 1);
    }

    /**
     * @template T
     *
     * @param  list<T>  $opcoes
     * @return T
     */
    public function um(array $opcoes): mixed
    {
        return $opcoes[$this->sorteio(0, count($opcoes) - 1)];
    }

    private function folha(): string
    {
        return $this->sorteio(0, 2) > 0
            ? $this->um(FormulaTokens::NUMERIC_TOKENS)
            : $this->um(self::LITERAIS);
    }
}

/**
 * Ternário aninhado sem parênteses é erro fatal de compilação no PHP 8: o
 * eval derrubaria o processo do teste, por isso esses casos não vão ao
 * oráculo (têm teste próprio, com o PHP em outro processo).
 */
function ehTernarioAninhado(string $expressao, array $valores, bool $substituiMenor): bool
{
    try {
        // A expressão é a que o oráculo entregaria ao eval.
        $oraculo = new FormulaMediaOraculo(['substituiMenorNotaRc' => $substituiMenor]);
        ArithmeticExpression::compile((string) $oraculo->replaceTokens($expressao, $valores));
    } catch (ParseError $erro) {
        return str_starts_with($erro->getMessage(), 'Unparenthesized');
    }

    return false;
}

const FORMULAS_REAIS = [
    'Se / Et',
    '(Se / Et * 0.6) + (Rc * 0.4)',
    '((((Se / Et) * 7) + (Rc * 3)) / 10)',
    '(E1 + E2 + E3 + E4) / Et',
    '(E1 x 2 + E2 x 3) / 5',
    '(E1 + E2 + E3 + E4 + E5 + E6 + E7 + E8 + E9 + E10) / 10',
    'E10 + E1',
    'Rc > Se / Et ? Rc : Se / Et',
    '(Se / Et + Rc) / 2 > Se / Et ? (Se / Et + Rc) / 2 : Se / Et',
    'E1 > E2 ? E1 : E2',
    'RSPM1 + RSPM2 + RSPS1 / 2',
    'RSP1 > E1 ? RSP1 : E1',
    '(C1 x E1 + C2 x E2) / (C1 + C2)',
    'Rc ?: Se / Et',
    '( E1 > 5 ) + 1',
    'E1 / ( E2 > 10 )',
    '010 + E1',
    '1e1 x E1',
    'Se / 0',
    'INF',
    '( E1 + E2',
    'E1 E2',
    'E1 < E2 < E3',
    '',
    null,
    10.0,
];

const VALORES_REAIS = [
    'quatro bimestres' => ['Se' => 28, 'Et' => 4, 'E1' => 7, 'E2' => 6, 'E3' => 8, 'E4' => 7, 'Rc' => null],
    'decimais' => ['Se' => 26.5, 'Et' => 4, 'E1' => 6.5, 'E2' => 7.25, 'E3' => 5.75, 'E4' => 7.0, 'Rc' => 8.5],
    'texto do banco' => ['Se' => '27.5', 'Et' => '4', 'E1' => '7.5', 'E2' => '6', 'E3' => '7', 'E4' => '7', 'Rc' => '6'],
    'sem etapas' => ['Se' => 0, 'Et' => 0, 'Rc' => 5],
    'dez etapas' => ['E1' => 1, 'E2' => 2, 'E3' => 3, 'E4' => 4, 'E5' => 5, 'E6' => 6, 'E7' => 7, 'E8' => 8, 'E9' => 9, 'E10' => 10, 'Se' => 55, 'Et' => 10, 'Rc' => 9],
    'E10 antes de E1' => ['E10' => 4, 'E1' => 3, 'Se' => 7, 'Et' => 2, 'Rc' => 1],
    'recuperação específica' => ['Se' => 30, 'Et' => 4, 'E1' => 6, 'E2' => 8, 'RSP1' => 9, 'RSPS1' => 14, 'RSPM1' => 7, 'RSPM2' => 6.5, 'C1' => 1, 'C2' => 0, 'Rc' => 7],
];

dataset('formulas reais', function () {
    foreach (FORMULAS_REAIS as $formula) {
        foreach (VALORES_REAIS as $nome => $valores) {
            foreach ([false, true] as $substituiMenor) {
                $rotulo = sprintf('%s | %s | substitui menor: %s', var_export($formula, true), $nome, $substituiMenor ? 'sim' : 'não');

                yield $rotulo => [$formula, $valores, $substituiMenor];
            }
        }
    }
});

test('dá o mesmo resultado do eval nas fórmulas usadas nas redes', function (mixed $formula, array $valores, bool $substituiMenor) {
    if ($substituiMenor && !array_intersect_key($valores, array_flip(FormulaTokens::STAGE_TOKENS))) {
        $valores['E1'] = 5;
    }

    [$esperado, $obtido] = calcularNasDuasFormas($formula, $valores, $substituiMenor);

    expect($obtido)->toBe($esperado);
})->with('formulas reais');

test('dá o mesmo resultado do eval em milhares de fórmulas sorteadas', function () {
    $gerador = new GeradorDeFormulas(semente: 20261222);
    $diferencas = [];
    $comparadas = 0;

    for ($caso = 0; $caso < 4000; $caso++) {
        $expressao = $gerador->expressao();
        if ($gerador->sorteio(0, 3) === 0) {
            $expressao = $gerador->mutacao($expressao);
        }

        $substituiMenor = $gerador->sorteio(0, 3) === 0;
        $valores = $gerador->valores($substituiMenor);

        if (ehTernarioAninhado($expressao, $valores, $substituiMenor)) {
            continue;
        }

        [$esperado, $obtido] = calcularNasDuasFormas($expressao, $valores, $substituiMenor);
        $comparadas++;

        if ($esperado !== $obtido) {
            $diferencas[] = compact('expressao', 'valores', 'substituiMenor', 'esperado', 'obtido');
        }
    }

    expect($comparadas)->toBeGreaterThan(3000)
        ->and(array_slice($diferencas, 0, 5))->toBe([]);
});

test('rejeita ternário aninhado sem parênteses como o PHP 8', function (string $expressao) {
    // O PHP é consultado em outro processo, porque no eval é erro fatal.
    $arquivo = tempnam(sys_get_temp_dir(), 'formula');
    file_put_contents($arquivo, '<?php $result = ' . $expressao . ';');
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($arquivo) . ' 2>&1', $saida);
    unlink($arquivo);

    expect(implode("\n", $saida))->toContain('Unparenthesized')
        ->and(fn () => ArithmeticExpression::evaluate($expressao))->toThrow(ParseError::class, 'Unparenthesized');
})->with([
    '1 ? 2 : 3 ? 4 : 5',
    '1 ? 2 : 3 ?: 4',
    '1 ?: 2 ? 3 : 4',
]);

test('aceita os ternários que o PHP 8 aceita', function (string $expressao, int $esperado) {
    expect(ArithmeticExpression::evaluate($expressao))->toBe($esperado);
})->with([
    ['0 ?: 0 ?: 3', 3],
    ['( 1 ? 0 : 3 ) ? 4 : 5', 5],
    ['1 ? 0 : ( 3 ? 4 : 5 )', 0],
    ['1 ? 2 ? 3 : 4 : 5', 3],
]);

test('não executa código: o que não é expressão aritmética é erro de sintaxe', function (string $codigo) {
    expect(fn () => ArithmeticExpression::evaluate($codigo))->toThrow(ParseError::class);
})->with([
    '1 ; 2',
    '$x',
    '1 ** 2',
    '1 ?? 2',
    '1 <= 2',
    '1 // 2',
    '1 /* 2 */',
    '1 # 2',
    '1 ?> 2',
    '"texto"',
    '`ls`',
    '08',
]);

test('chamada é sintaxe válida, como no PHP, mas nunca executa nada', function () {
    expect(fn () => ArithmeticExpression::evaluate('phpinfo ( )'))->toThrow(Error::class, 'Call to undefined function phpinfo()')
        ->and(fn () => ArithmeticExpression::evaluate('( 1 ) ( 2 )'))->toThrow(Error::class, 'Value not callable')
        ->and(fn () => ArithmeticExpression::evaluate('( 1 / 0 ) ( 2 )'))->toThrow(DivisionByZeroError::class)
        ->and(ArithmeticExpression::evaluate('1 ? 2 : phpinfo ( )'))->toBe(2);
});

test('constante indefinida só falha quando avaliada, como no PHP', function () {
    expect(ArithmeticExpression::evaluate('1 ? 2 : abc'))->toBe(2)
        ->and(fn () => ArithmeticExpression::evaluate('0 ? 2 : abc'))->toThrow(Error::class, 'Undefined constant "abc"');
});

test('a Action calcula a fórmula a partir do DTO', function () {
    $media = (new EvaluateAverageFormula)(
        new AverageFormula('(E1 + E2 + E3 + E4) / Et', replaceLowestStageWithRecovery: true),
        ['E1' => 4, 'E2' => 6, 'E3' => 8, 'E4' => 6, 'Et' => 4, 'Rc' => 8],
    );

    // A recuperação (8) toma o lugar da menor nota (4): (8 + 6 + 8 + 6) / 4.
    expect($media)->toBe(7);
});

test('o validador aceita fórmula válida e recusa a inválida sem derrubar a página', function () {
    $validador = new FormulaMedia_Validate_Formula;

    expect($validador->isValid('(E1 + E2) / Et'))->toBeTrue()
        ->and(fn () => $validador->isValid('( E1 + E2'))->toThrow(FormulaMedia_Validate_Exception::class)
        ->and(fn () => $validador->isValid('Se / 0'))->toThrow(FormulaMedia_Validate_Exception::class)
        ->and(fn () => $validador->isValid('E1 + phpinfo'))->toThrow(Exception::class, 'phpinfo');
});

test('o módulo de fórmulas não usa mais eval', function () {
    $raiz = dirname(__DIR__, 4);

    foreach (['ieducar/modules/FormulaMedia/Model/Formula.php', 'ieducar/modules/FormulaMedia/Validate/Formula.php'] as $arquivo) {
        expect(file_get_contents("{$raiz}/{$arquivo}"))->not->toMatch('/\beval\s*\(/');
    }
});
