<?php

use App\Support\Security\ContentSecurityPolicy;
use Database\Factories\LegacyUserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

/*
 * Cabeçalhos de segurança (App\Http\Middleware\SecurityHeaders) e o endpoint
 * que recebe as violações da CSP em modo de relatório.
 */

/** Registros gravados no canal csp durante o teste. */
function cspLog(): TestHandler
{
    config(['logging.channels.csp' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    Log::forgetChannel('csp');

    return Log::channel('csp')->getLogger()->getHandlers()[0];
}

function csp(string $header, string $directive): ?string
{
    foreach (explode(';', $header) as $part) {
        $part = trim($part);

        if (str_starts_with($part, $directive . ' ')) {
            return substr($part, strlen($directive) + 1);
        }
    }

    return null;
}

it('manda os cabeçalhos de segurança nas telas', function () {
    $response = $this->get('/login');

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Content-Security-Policy'))->toBe("frame-ancestors 'self'; object-src 'none'; base-uri 'self'")
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin-allow-popups')
        ->and($response->headers->get('Permissions-Policy'))->toContain('microphone=()')
        ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('manda os cabeçalhos também na API e nas telas legadas', function () {
    $this->getJson('/api/resource/country')->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(LegacyUserFactory::new()->admin()->create());
    $this->get('/intranet/educar_raca_lst.php')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy-Report-Only');
});

it('relata, sem bloquear, a política de destino sem scripts inline', function () {
    $header = $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');

    expect(csp($header, 'script-src'))->not->toContain("'unsafe-inline'")->not->toContain("'unsafe-eval'")
        ->and(csp($header, 'default-src'))->toBe("'self'")
        ->and(csp($header, 'form-action'))->toBe("'self'")
        ->and(csp($header, 'report-uri'))->toBe('/api/csp-report')
        ->and(csp($header, 'report-to'))->toBeNull();
});

it('acrescenta as origens extras da instalação e a origem do S3', function () {
    $policy = (new ContentSecurityPolicy(
        ['script-src' => ['https://analytics.prefeitura.test'], 'diretiva-inexistente' => ['https://x.test']],
        ['https://bucket.s3.amazonaws.com'],
    ))->reportOnly();

    expect(csp($policy, 'script-src'))->toContain('https://analytics.prefeitura.test')
        ->and(csp($policy, 'img-src'))->toContain('https://bucket.s3.amazonaws.com')
        ->and($policy)->not->toContain('diretiva-inexistente')
        ->and($policy)->not->toContain('report-uri');

    config(['filesystems.disks.s3.url' => 'https://bucket.s3.amazonaws.com/pasta/arquivos']);
    expect(csp(ContentSecurityPolicy::fromConfig()->reportOnly(), 'img-src'))->toContain('https://bucket.s3.amazonaws.com')
        ->not->toContain('/pasta');
});

it('manda HSTS só em HTTPS e quando configurado', function () {
    config(['security-headers.hsts_max_age' => 300]);

    $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=300');

    config(['security-headers.hsts_max_age' => 0]);
    $this->get('https://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
});

it('pode desligar os cabeçalhos ou só o modo de relatório', function () {
    config(['security-headers.csp.report_only' => false]);
    $this->get('/login')
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');

    config(['security-headers.enabled' => false]);
    $this->get('/login')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('X-Content-Type-Options');
});

it('grava a violação relatada sem query string e sem repetir', function () {
    $log = cspLog();

    $report = ['csp-report' => [
        'document-uri' => 'https://escola.test/intranet/educar_aluno_lst.php?nm_aluno=Maria&token=abc',
        'violated-directive' => 'script-src-elem',
        'effective-directive' => 'script-src-elem',
        'blocked-uri' => 'inline',
        'source-file' => 'https://escola.test/intranet/scripts/padrao.js?v=3',
        'line-number' => 12,
        'disposition' => 'report',
    ]];

    $send = fn (array $body) => $this->call('POST', '/api/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], json_encode($body));

    $send($report)->assertNoContent();
    $send($report)->assertNoContent();

    expect($log->getRecords())->toHaveCount(1)
        ->and($log->getRecords()[0]->message)->toBe('Violação da CSP')
        ->and(array_diff_key($log->getRecords()[0]->context, ['requestId' => true]))->toBe([
            'page' => 'https://escola.test/intranet/educar_aluno_lst.php',
            'directive' => 'script-src-elem',
            'blocked' => 'inline',
            'source' => 'https://escola.test/intranet/scripts/padrao.js',
            'line' => '12',
            'disposition' => 'report',
        ]);
});

it('aceita o formato da Reporting API', function () {
    $log = cspLog();

    $this->call('POST', '/api/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/reports+json'], json_encode([
        ['type' => 'csp-violation', 'body' => [
            'documentURL' => 'https://escola.test/ui',
            'effectiveDirective' => 'img-src',
            'blockedURL' => 'https://imagens.externas.test/foto.png?x=1',
            'disposition' => 'report',
        ]],
        ['type' => 'deprecation', 'body' => ['id' => 'outra-coisa']],
    ]))->assertNoContent();

    expect($log->getRecords())->toHaveCount(1)
        ->and($log->getRecords()[0]->context['blocked'])->toBe('https://imagens.externas.test/foto.png')
        ->and($log->getRecords()[0]->context['directive'])->toBe('img-src');
});

it('recusa corpo inválido ou grande demais', function () {
    $send = fn (string $body) => $this->call('POST', '/api/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], $body);

    $send('não é json')->assertStatus(400);
    $send(str_repeat('a', 20000))->assertStatus(413);
});
