<?php

use App\Models\LegacyInstitution;
use iEducar\Modules\People\Enums\PhoneProblem;
use iEducar\Modules\People\Support\Phone;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Oráculo: a validação de cada tela como era antes da extração, copiada do
 * branch 2.12 (atendidos_cad.php e empresas_cad.php). Não altere.
 */
final class TelefoneOraculo
{
    public ?string $mensagem = null;

    public function pessoaFisica($valorDDD, $valorTelefone, $nomeCampo)
    {
        $validator = Validator::make(
            [
                'ddd' => $valorDDD,
                'telefone' => preg_replace('/[^0-9]/', '', $valorTelefone),
            ],
            [
                'ddd' => ['required_with:telefone', 'regex:/^(?!0+$)[0-9]+$/'],
                'telefone' => ['required_with:ddd', 'regex:/^(?!0+$)[0-9]+$/'],
            ],
            [
                'telefone.required_with' => "O campo: {$nomeCampo}, deve ser preenchido quando o DDD estiver preenchido.",
                'ddd.required_with' => "O campo: DDD, deve ser preenchido quando o {$nomeCampo} estiver preenchido.",
                'ddd.regex' => 'O campo: DDD não pode conter apenas zeros.',
                'telefone.regex' => "O campo: {$nomeCampo} não pode conter apenas zeros.",
            ]
        );
        if ($validator->fails()) {
            $this->mensagem = $validator->errors()->first();

            return false;
        }

        return true;
    }

    public function pessoaJuridica($valorDDD, $valorTelefone, $nomeCampo)
    {
        $msgRequereTelefone = "O campo: {$nomeCampo}, deve ser preenchido quando o DDD estiver preenchido.";
        $msgRequereDDD = "O campo: DDD, deve ser preenchido quando o {$nomeCampo} estiver preenchido.";

        if (!empty($valorDDD) && empty($valorTelefone)) {
            $this->mensagem = $msgRequereTelefone;

            return false;
        }

        if (empty($valorDDD) && !empty($valorTelefone)) {
            $this->mensagem = $msgRequereDDD;

            return false;
        }

        return true;
    }
}

const DDDS = [null, '', ' ', '0', '00', '000', '48', '048', '4a', '(48)', '-', 48, 0, "48\n", ['48'], []];

const NUMEROS = [null, '', ' ', '0', '0000', '00000000', '34320001', '3432-0001', '(48) 3432-0001', '-', 'abc', 'ramal 0', 34320001, 0, "34320001\n"];

test('cada tela aceita e recusa os mesmos telefones, com a mesma mensagem', function (string $tela, string $metodo) {
    $diferencas = $mensagens = [];

    foreach (DDDS as $ddd) {
        foreach (NUMEROS as $numero) {
            $oraculo = new TelefoneOraculo;
            $aceito = $oraculo->{$tela}($ddd, $numero, 'Celular');
            $obtido = Phone::{$metodo}($ddd, $numero)?->message('Celular');
            $mensagens[$oraculo->mensagem ?? 'aceito'] = true;

            if ($aceito !== ($obtido === null) || $oraculo->mensagem !== $obtido) {
                $diferencas[] = compact('ddd', 'numero', 'obtido') + ['esperado' => $oraculo->mensagem];
            }
        }
    }

    expect($diferencas)->toBe([])
        ->and(count($mensagens))->toBe($tela === 'pessoaFisica' ? 5 : 3);
})->with([
    'pessoa física' => ['pessoaFisica', 'check'],
    'pessoa jurídica' => ['pessoaJuridica', 'checkMissing'],
]);

test('as duas telas discordam sobre telefone só com zeros', function () {
    expect(Phone::check('00', '00000000'))->toBe(PhoneProblem::InvalidAreaCode)
        ->and(Phone::check('48', '00000000'))->toBe(PhoneProblem::InvalidNumber)
        ->and(Phone::checkMissing('00', '00000000'))->toBeNull();
});

test('exibição', function () {
    expect(Phone::format('48', '34320001'))->toBe('(48) 34320001')
        ->and(Phone::format(null, 34320001))->toBe('() 34320001')
        ->and((new LegacyInstitution)->setRawAttributes(['ddd_telefone' => 48, 'telefone' => 34320001])->phone)->toBe('(48) 34320001')
        ->and((new LegacyInstitution)->setRawAttributes(['telefone' => null])->phone)->toBe('(##) ####-####');
});
