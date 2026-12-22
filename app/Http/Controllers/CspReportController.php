<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Recebe as violações da CSP em modo de relatório e grava no canal de log
 * "csp" (storage/logs/csp-*.log). Veja config/security-headers.php.
 *
 * Aceita os dois formatos dos navegadores:
 * - report-uri: {"csp-report": {"document-uri": ..., "violated-directive": ...}}
 * - Reporting API: [{"type": "csp-violation", "body": {"documentURL": ...}}]
 *
 * Das URLs, guarda só a origem e o caminho: a query string pode ter ids,
 * filtros e tokens.
 */
final class CspReportController extends Controller
{
    private const int MAX_BODY_BYTES = 16384;

    private const int MAX_REPORTS = 20;

    public function __invoke(Request $request): Response
    {
        $raw = $request->getContent();

        if (strlen($raw) > self::MAX_BODY_BYTES) {
            return response()->noContent(413);
        }

        $payload = json_decode($raw, true);

        if (!is_array($payload)) {
            return response()->noContent(400);
        }

        foreach (array_slice(self::reports($payload), 0, self::MAX_REPORTS) as $report) {
            $this->record($report);
        }

        return response()->noContent();
    }

    /**
     * @param  array<mixed>  $payload
     * @return list<array<string, string>>
     */
    private static function reports(array $payload): array
    {
        if (isset($payload['csp-report']) && is_array($payload['csp-report'])) {
            $report = $payload['csp-report'];

            return [self::normalize(
                $report['document-uri'] ?? null,
                $report['effective-directive'] ?? $report['violated-directive'] ?? null,
                $report['blocked-uri'] ?? null,
                $report['source-file'] ?? null,
                $report['line-number'] ?? null,
                $report['disposition'] ?? null,
            )];
        }

        if (!array_is_list($payload)) {
            return [];
        }

        $reports = [];

        foreach ($payload as $item) {
            if (!is_array($item) || ($item['type'] ?? null) !== 'csp-violation' || !is_array($item['body'] ?? null)) {
                continue;
            }

            $body = $item['body'];
            $reports[] = self::normalize(
                $body['documentURL'] ?? null,
                $body['effectiveDirective'] ?? null,
                $body['blockedURL'] ?? null,
                $body['sourceFile'] ?? null,
                $body['lineNumber'] ?? null,
                $body['disposition'] ?? null,
            );
        }

        return $reports;
    }

    /**
     * @return array<string, string>
     */
    private static function normalize(mixed $document, mixed $directive, mixed $blocked, mixed $source, mixed $line, mixed $disposition): array
    {
        return [
            'page' => self::location($document),
            'directive' => self::text($directive, 64),
            'blocked' => self::location($blocked),
            'source' => self::location($source),
            'line' => is_numeric($line) ? (string) (int) $line : '',
            'disposition' => self::text($disposition, 16),
        ];
    }

    /**
     * URL → origem + caminho, sem query nem fragmento. Valores especiais
     * da CSP ("inline", "eval", "data") ficam como estão.
     */
    private static function location(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }

        $parts = parse_url($value);

        if (!is_array($parts) || !isset($parts['scheme'])) {
            return self::text($value, 32);
        }

        if (!isset($parts['host'])) {
            return self::text($parts['scheme'], 16);
        }

        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return self::text($origin . ($parts['path'] ?? ''), 255);
    }

    private static function text(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(preg_replace('/[^\P{C}\t]/u', '', $value) ?? '', 0, $max) : '';
    }

    /**
     * @param  array<string, string>  $report
     */
    private function record(array $report): void
    {
        if ($report['directive'] === '') {
            return;
        }

        $key = 'csp-report:' . sha1($report['directive'] . '|' . $report['blocked'] . '|' . $report['page']);

        if (!Cache::add($key, true, (int) config('security-headers.csp.report_dedupe_ttl', 86400))) {
            return;
        }

        Log::channel('csp')->info('Violação da CSP', $report);
    }
}
