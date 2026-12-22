<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Security\ContentSecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança de todas as respostas, inclusive das telas legadas.
 * Substitui o antigo PreventIframe. Configuração em config/security-headers.php.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (!config('security-headers.enabled')) {
            return $response;
        }

        $headers = $response->headers;
        $policy = ContentSecurityPolicy::fromConfig();

        // Impede que o sistema seja aberto em iframe de outro site
        // (X-Frame-Options para navegadores antigos, frame-ancestors na CSP).
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Content-Security-Policy', $policy->enforced());

        if (config('security-headers.csp.report_only')) {
            $headers->set('Content-Security-Policy-Report-Only', $policy->reportOnly());
        }

        // O navegador não tenta adivinhar o tipo do arquivo (um upload .jpg
        // com HTML dentro não é executado como página).
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Links para fora levam só a origem, não o caminho com ids e filtros.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Recursos do navegador que o sistema não usa ficam desligados.
        $headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=(), payment=(), usb=(), serial=(), bluetooth=(), browsing-topics=()');

        // Janelas de outros sites abertas a partir do sistema não acessam a
        // janela dele; as janelas do próprio sistema (pesquisas do legado)
        // continuam funcionando.
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        $maxAge = (int) config('security-headers.hsts_max_age');

        if ($maxAge > 0 && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', "max-age={$maxAge}");
        }

        return $response;
    }
}
