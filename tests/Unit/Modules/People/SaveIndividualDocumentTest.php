<?php

use App\Models\LegacyDocument;
use Database\Factories\LegacyIndividualFactory;
use iEducar\Modules\People\Actions\SaveIndividualDocument;
use iEducar\Modules\People\Support\DocumentForm;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

/**
 * Oráculo: a gravação dos documentos como era em atendidos_cad.php antes da
 * extração, copiada do branch 2.12. A única mudança é devolver as colunas em
 * vez de gravar. Não altere.
 */
final class DocumentoOraculo
{
    public function createOrUpdateDocumentos($pessoaId)
    {
        if (!is_numeric($pessoaId)) {
            // Inalcançável: a pessoa acabou de ser criada ou encontrada.
            // @codeCoverageIgnoreStart
            return;
            // @codeCoverageIgnoreEnd
        }

        // certidão civil
        //
        // o tipo certidão novo padrão é apenas para exibição ao usuário,
        // não precisa ser gravado no banco
        //
        // quando selecionado um tipo diferente do novo formato,
        // é removido o valor de certidao_nascimento.
        //
        if ($_REQUEST['tipo_certidao_civil'] == 'certidao_nascimento_novo_formato') {
            $tipoCertCivil = null;
            $certidaoCasamento = '';
            $certidaoNascimento = $_REQUEST['certidao_nascimento'];
        } elseif ($_REQUEST['tipo_certidao_civil'] == 'certidao_casamento_novo_formato') {
            $tipoCertCivil = null;
            $certidaoNascimento = '';
            $certidaoCasamento = $_REQUEST['certidao_casamento'];
        } else {
            $tipoCertCivil = $_REQUEST['tipo_certidao_civil'];
            $certidaoNascimento = '';
            $certidaoCasamento = '';
        }

        return
            [
                'rg' => $_REQUEST['rg'] ?: null,
                'data_exp_rg' => Portabilis_Date_Utils::brToPgSQL(date: $_REQUEST['data_emissao_rg']) ?: null,
                'idorg_exp_rg' => (is_numeric($_REQUEST['orgao_emissao_rg']) && !empty($_REQUEST['orgao_emissao_rg'])) ? $_REQUEST['orgao_emissao_rg'] : null,
                'sigla_uf_exp_rg' => $_REQUEST['uf_emissao_rg'] ?: null,
                'tipo_cert_civil' => $tipoCertCivil ?: null,
                'certidao_nascimento' => $certidaoNascimento,
                'certidao_casamento' => $certidaoCasamento,
                'num_termo' => (is_numeric($_REQUEST['termo_certidao_civil']) && !empty($_REQUEST['termo_certidao_civil'])) ? $_REQUEST['termo_certidao_civil'] : null,
                'num_livro' => $_REQUEST['livro_certidao_civil'] ?: null,
                'num_folha' => (is_numeric($_REQUEST['folha_certidao_civil']) && !empty($_REQUEST['folha_certidao_civil'])) ? $_REQUEST['folha_certidao_civil'] : null,
                'data_emissao_cert_civil' => Portabilis_Date_Utils::brToPgSQL(date: $_REQUEST['data_emissao_certidao_civil']) ?: null,
                'sigla_uf_cert_civil' => $_REQUEST['uf_emissao_certidao_civil'] ?: null,
                'cartorio_cert_civil' => pg_escape_string(connection: $_REQUEST['cartorio_emissao_certidao_civil']) ?: null,
                'cartorio_cert_civil_inep' => null,
                'passaporte' => pg_escape_string(connection: $_REQUEST['passaporte']),
                'num_cart_trabalho' => (is_numeric($_REQUEST['carteira_trabalho']) && !empty($_REQUEST['carteira_trabalho'])) ? $_REQUEST['carteira_trabalho'] : null,
                'serie_cart_trabalho' => (is_numeric($_REQUEST['serie_carteira_trabalho']) && !empty($_REQUEST['serie_carteira_trabalho'])) ? $_REQUEST['serie_carteira_trabalho'] : null,
                'data_emissao_cart_trabalho' => Portabilis_Date_Utils::brToPgSQL(date: $_REQUEST['data_emissao_carteira_trabalho']) ?: null,
                'sigla_uf_cart_trabalho' => $_REQUEST['uf_emissao_carteira_trabalho'] ?: null,
                'num_tit_eleitor' => (is_numeric($_REQUEST['titulo_eleitor']) && !empty($_REQUEST['titulo_eleitor'])) ? $_REQUEST['titulo_eleitor'] : null,
                'zona_tit_eleitor' => (is_numeric($_REQUEST['zona_titulo_eleitor']) && !empty($_REQUEST['zona_titulo_eleitor'])) ? $_REQUEST['zona_titulo_eleitor'] : null,
                'secao_tit_eleitor' => (is_numeric($_REQUEST['secao_titulo_eleitor']) && !empty($_REQUEST['secao_titulo_eleitor'])) ? $_REQUEST['secao_titulo_eleitor'] : null,
            ];
    }
}

/**
 * Todos os campos vazios, como a tela envia quando nada é preenchido.
 */
function documentosVazios(): array
{
    return array_fill_keys([
        'tipo_certidao_civil', 'certidao_nascimento', 'certidao_casamento', 'rg', 'data_emissao_rg', 'orgao_emissao_rg', 'uf_emissao_rg',
        'termo_certidao_civil', 'livro_certidao_civil', 'folha_certidao_civil', 'data_emissao_certidao_civil', 'uf_emissao_certidao_civil',
        'cartorio_emissao_certidao_civil', 'passaporte', 'carteira_trabalho', 'serie_carteira_trabalho', 'data_emissao_carteira_trabalho',
        'uf_emissao_carteira_trabalho', 'titulo_eleitor', 'zona_titulo_eleitor', 'secao_titulo_eleitor',
    ], '');
}

test('converte os documentos como a tela antiga, sem duplicar o apóstrofo', function () {
    $sorteio = new Randomizer(new Mt19937(20261226));
    $diferencas = [];
    $textos = ['', '', '0', '12', '0012', ' 7', 'abc', '1e3', '-5', '1.5', "D'Oeste", "''", 'a\\b', 'Ação', null, 34, 0];
    $datas = ['', '', '20/04/2015', '31/12/1999', '99/99/9999', null];
    $tipos = ['', '91', '92', 'certidao_nascimento_novo_formato', 'certidao_casamento_novo_formato', null];
    $um = fn (array $opcoes) => $opcoes[$sorteio->getInt(0, count($opcoes) - 1)];

    $calcular = function (callable $calculo): string {
        try {
            return var_export($calculo(), true);
        } catch (Throwable $erro) {
            return $erro::class . ': ' . $erro->getMessage();
        }
    };

    $erros = 0;

    for ($caso = 0; $caso < 5000; $caso++) {
        $form = [];
        foreach (array_keys(documentosVazios()) as $campo) {
            $form[$campo] = $um(match (true) {
                $campo === 'tipo_certidao_civil' => $tipos,
                // Uma ou outra data fora do formato, que é erro nas duas versões
                str_starts_with($campo, 'data_') => $sorteio->getInt(1, 100) === 1 ? ['2015-04-20'] : $datas,
                default => $textos,
            });
        }

        $_REQUEST = $form;
        $esperado = $calcular(fn () => (new DocumentoOraculo)->createOrUpdateDocumentos(1));
        // Única diferença proposital: o legado duplicava o apóstrofo
        $obtido = $calcular(function () use ($form) {
            $colunas = DocumentForm::toAttributes($form);

            foreach (['cartorio_cert_civil', 'passaporte'] as $coluna) {
                $colunas[$coluna] = is_string($colunas[$coluna]) ? str_replace("'", "''", $colunas[$coluna]) : $colunas[$coluna];
            }

            return $colunas;
        });
        $_REQUEST = [];

        $erros += (int) !str_starts_with($esperado, 'array');

        if ($esperado !== $obtido) {
            $diferencas[] = compact('form', 'esperado', 'obtido');
        }
    }

    expect(array_slice($diferencas, 0, 1))->toBe([])
        ->and($erros)->toBeLessThan(500);
});

test('troca o tipo de certidão e apaga o número do outro formato', function () {
    $pessoa = LegacyIndividualFactory::new()->create()->getKey();
    $gravar = fn (array $campos) => (new SaveIndividualDocument)($pessoa, $campos + documentosVazios())->refresh();

    expect($gravar(['tipo_certidao_civil' => 'certidao_nascimento_novo_formato', 'certidao_nascimento' => '123', 'certidao_casamento' => '456']))
        ->certidao_nascimento->toBe('123')
        ->certidao_casamento->toBe('')
        ->tipo_cert_civil->toBeNull();

    expect($gravar(['tipo_certidao_civil' => '91', 'certidao_nascimento' => '123', 'termo_certidao_civil' => '10']))
        ->certidao_nascimento->toBe('')
        ->tipo_cert_civil->toEqual(91)
        ->num_termo->toEqual(10);

    expect(LegacyDocument::query()->where('idpes', $pessoa)->count())->toBe(1);
});

test('salvar de novo não duplica o apóstrofo', function (string $campo, string $coluna, string $texto) {
    $pessoa = LegacyIndividualFactory::new()->create()->getKey();
    $gravar = fn (string $valor) => (new SaveIndividualDocument)($pessoa, [$campo => $valor] + documentosVazios())->refresh()->{$coluna};

    expect($gravar($texto))->toBe($texto)
        ->and($gravar($gravar($texto)))->toBe($texto);
})->with([
    'cartório' => ['cartorio_emissao_certidao_civil', 'cartorio_cert_civil', "Cartório D'Oeste"],
    'cartório com aspas e barra' => ['cartorio_emissao_certidao_civil', 'cartorio_cert_civil', "1\" Ofício \\ D'Ávila'); --"],
    'passaporte' => ['passaporte', 'passaporte', "AB'123"],
]);
