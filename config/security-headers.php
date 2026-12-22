<?php

/*
 * Cabeçalhos de segurança das respostas (App\Http\Middleware\SecurityHeaders).
 *
 * A política de conteúdo (CSP) tem duas partes:
 *
 * - aplicada: só o que já vale para todas as telas sem quebrar nada
 *   (frame-ancestors, object-src e base-uri);
 * - em modo de relatório: a política de destino, sem scripts inline. O
 *   navegador não bloqueia nada, só avisa cada violação em /api/csp-report,
 *   que grava em storage/logs/csp-*.log. É o inventário do que falta migrar
 *   para a política de destino virar a aplicada.
 */

$list = static fn (?string $value): array => array_values(array_filter(preg_split('/[\s,]+/', (string) $value) ?: []));

return [

    'enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),

    /*
     * Strict-Transport-Security, em segundos. Só é enviado em requisições
     * HTTPS. Comece baixo (por exemplo 300) e aumente para 31536000 depois de
     * confirmar que todo o domínio funciona em HTTPS. 0 desliga.
     */
    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 0),

    'csp' => [

        'report_only' => (bool) env('CSP_REPORT_ONLY_ENABLED', true),

        'report_path' => '/api/csp-report',

        /*
         * Origens extras de cada instalação (integrações próprias, CDN,
         * analytics), separadas por espaço ou vírgula. Entram na política em
         * modo de relatório.
         */
        'extra' => [
            'script-src' => $list(env('CSP_EXTRA_SCRIPT_SRC')),
            'style-src' => $list(env('CSP_EXTRA_STYLE_SRC')),
            'img-src' => $list(env('CSP_EXTRA_IMG_SRC')),
            'font-src' => $list(env('CSP_EXTRA_FONT_SRC')),
            'connect-src' => $list(env('CSP_EXTRA_CONNECT_SRC')),
            'frame-src' => $list(env('CSP_EXTRA_FRAME_SRC')),
        ],

        /*
         * Quantas vezes por dia a mesma violação (diretiva, origem bloqueada
         * e página) é gravada. Evita que uma tela muito acessada encha o log.
         */
        'report_dedupe_ttl' => (int) env('CSP_REPORT_DEDUPE_SECONDS', 86400),
    ],

];
