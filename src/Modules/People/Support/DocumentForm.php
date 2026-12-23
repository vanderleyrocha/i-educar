<?php

declare(strict_types=1);

namespace iEducar\Modules\People\Support;

/**
 * Converte os documentos informados no cadastro de pessoa para as colunas de
 * cadastro.documento.
 *
 * Era parte de atendidos_cad.php. O resultado é o mesmo, garantido por teste
 * contra o código antigo
 * (tests/Unit/Modules/People/SaveIndividualDocumentTest.php).
 */
final class DocumentForm
{
    /** Tipos de certidão que só existem na tela: o banco guarda o número. */
    private const string NEW_BIRTH_CERTIFICATE = 'certidao_nascimento_novo_formato';

    private const string NEW_MARRIAGE_CERTIFICATE = 'certidao_casamento_novo_formato';

    /**
     * @param  array<array-key, mixed>  $form  campos da tela, todos presentes
     * @return array<string, mixed>
     */
    public static function toAttributes(array $form): array
    {
        $certificate = $form['tipo_certidao_civil'];
        $isNewBirth = $certificate == self::NEW_BIRTH_CERTIFICATE;
        $isNewMarriage = $certificate == self::NEW_MARRIAGE_CERTIFICATE;

        return [
            'rg' => $form['rg'] ?: null,
            'data_exp_rg' => self::date($form['data_emissao_rg']),
            'idorg_exp_rg' => self::number($form['orgao_emissao_rg']),
            'sigla_uf_exp_rg' => $form['uf_emissao_rg'] ?: null,

            // Trocar o tipo de certidão apaga o número do novo formato
            'tipo_cert_civil' => $isNewBirth || $isNewMarriage ? null : ($certificate ?: null),
            'certidao_nascimento' => $isNewBirth ? $form['certidao_nascimento'] : '',
            'certidao_casamento' => $isNewMarriage ? $form['certidao_casamento'] : '',
            'num_termo' => self::number($form['termo_certidao_civil']),
            'num_livro' => $form['livro_certidao_civil'] ?: null,
            'num_folha' => self::number($form['folha_certidao_civil']),
            'data_emissao_cert_civil' => self::date($form['data_emissao_certidao_civil']),
            'sigla_uf_cert_civil' => $form['uf_emissao_certidao_civil'] ?: null,
            'cartorio_cert_civil' => self::escaped($form['cartorio_emissao_certidao_civil']) ?: null,
            'cartorio_cert_civil_inep' => null,

            'passaporte' => self::escaped($form['passaporte']),

            'num_cart_trabalho' => self::number($form['carteira_trabalho']),
            'serie_cart_trabalho' => self::number($form['serie_carteira_trabalho']),
            'data_emissao_cart_trabalho' => self::date($form['data_emissao_carteira_trabalho']),
            'sigla_uf_cart_trabalho' => $form['uf_emissao_carteira_trabalho'] ?: null,

            'num_tit_eleitor' => self::number($form['titulo_eleitor']),
            'zona_tit_eleitor' => self::number($form['zona_titulo_eleitor']),
            'secao_tit_eleitor' => self::number($form['secao_titulo_eleitor']),
        ];
    }

    /**
     * Zero, vazio e texto não numérico viram nulo.
     */
    private static function number(mixed $value): mixed
    {
        return is_numeric($value) && !empty($value) ? $value : null;
    }

    /**
     * De dd/mm/aaaa para aaaa-mm-dd. A tela só envia esse formato; outro é
     * erro, como era no legado.
     */
    private static function date(mixed $value): ?string
    {
        if (!$value || !is_scalar($value)) {
            return null;
        }

        [$day, $month, $year] = explode('/', (string) $value);

        return "{$year}-{$month}-{$day}";
    }

    /**
     * O legado escapava o texto para SQL e depois o gravava por parâmetro, o
     * que duplica o apóstrofo a cada gravação ("D'Oeste" vira "D''Oeste").
     * Mantido como era; para corrigir, basta devolver o texto recebido.
     */
    private static function escaped(mixed $value): string
    {
        return str_replace("'", "''", is_scalar($value) ? (string) $value : '');
    }
}
