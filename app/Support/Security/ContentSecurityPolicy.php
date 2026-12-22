<?php

declare(strict_types=1);

namespace App\Support\Security;

/**
 * Monta as duas políticas de conteúdo (CSP) do i-Educar. Veja
 * config/security-headers.php.
 */
final readonly class ContentSecurityPolicy
{
    /**
     * Aplicada em todas as respostas. Não quebra nenhuma tela: nada usa
     * <object>, <embed> ou <base>, e o sistema não pode ser aberto em
     * iframe de outro site.
     */
    private const array ENFORCED = [
        'frame-ancestors' => ["'self'"],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
    ];

    /**
     * Política de destino, em modo de relatório. Scripts só de arquivos do
     * próprio sistema e das integrações conhecidas: nada de script inline,
     * atributos on*="" nem eval. Estilos inline continuam permitidos.
     */
    private const array TARGET = [
        'default-src' => ["'self'"],
        'script-src' => [
            "'self'",
            'https://www.google.com',              // reCAPTCHA do login
            'https://www.gstatic.com',             // reCAPTCHA
            'https://maps.google.com',             // Google Maps (layout.blank)
            'https://maps.googleapis.com',
            'https://cdnjs.cloudflare.com',        // Prototype e Swagger UI
            'https://www.googletagmanager.com',    // GTM, quando configurado
        ],
        'style-src' => [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://unpkg.com',                   // vue-multiselect (layout.default)
            'https://cdnjs.cloudflare.com',
        ],
        'img-src' => ["'self'", 'data:', 'blob:', 'https://maps.gstatic.com', 'https://maps.googleapis.com', 'https://www.googletagmanager.com'],
        'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com'],
        'connect-src' => ["'self'", 'https://maps.googleapis.com', 'https://www.google.com'],
        'frame-src' => ["'self'", 'https://www.google.com', 'https://www.googletagmanager.com'],
        'form-action' => ["'self'"],
        'frame-ancestors' => ["'self'"],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
    ];

    /**
     * @param  array<string, list<string>>  $extra  origens extras por diretiva
     * @param  list<string>  $storageOrigins  origens de onde vêm arquivos do storage (S3)
     */
    public function __construct(
        private array $extra = [],
        private array $storageOrigins = [],
        private ?string $reportPath = null,
    ) {}

    public static function fromConfig(): self
    {
        $storage = array_filter([self::origin((string) config('filesystems.disks.s3.url'))]);

        return new self(
            (array) config('security-headers.csp.extra', []),
            array_values($storage),
            config('security-headers.csp.report_path'),
        );
    }

    public function enforced(): string
    {
        return self::render(self::ENFORCED);
    }

    public function reportOnly(): string
    {
        $directives = self::TARGET;

        foreach ($this->extra as $directive => $sources) {
            if (isset($directives[$directive])) {
                $directives[$directive] = [...$directives[$directive], ...$sources];
            }
        }

        $directives['img-src'] = [...$directives['img-src'], ...$this->storageOrigins];
        $directives['connect-src'] = [...$directives['connect-src'], ...$this->storageOrigins];

        $policy = self::render($directives);

        // Só report-uri, sem report-to: com report-to o Chrome passa a usar
        // apenas a Reporting API, que entrega em lote e com atraso, e o
        // Firefox e o Safari não a suportam. O report-uri é entregue na hora
        // por todos.
        if ($this->reportPath !== null) {
            $policy .= "; report-uri {$this->reportPath}";
        }

        return $policy;
    }

    /**
     * @param  array<string, list<string>>  $directives
     */
    private static function render(array $directives): string
    {
        $parts = [];

        foreach ($directives as $name => $sources) {
            $parts[] = $name . ' ' . implode(' ', array_values(array_unique($sources)));
        }

        return implode('; ', $parts);
    }

    /** https://bucket.s3.amazonaws.com/pasta → https://bucket.s3.amazonaws.com */
    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);

        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
