<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\View\Ui\Demo\StudentDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catálogo do design system (/ui), só em ambiente local. Não usa banco nem
 * login: os dados dos exemplos são fictícios.
 */
final class UiCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureLocal();

        return view('ui.catalog', [
            'withLegacyCss' => $request->boolean('legado'),
            'schools' => [
                '101' => 'EMEF Professora Maria da Glória',
                '102' => 'EMEF São José',
                '103' => 'Escola Estadual Joaquim Nabuco',
                '104' => 'CMEI Pequeno Príncipe',
                '105' => 'EMEIEF Água Branca',
            ],
        ]);
    }

    /** Fonte do exemplo de autocomplete com busca no servidor. */
    public function students(Request $request): JsonResponse
    {
        $this->ensureLocal();

        return response()->json(
            StudentDirectory::search((string) $request->query('q', ''))
                ->take(20)
                ->map(fn (array $student): array => [
                    'value' => (string) $student['id'],
                    'label' => $student['name'] . ' (' . $student['class'] . ')',
                ])
                ->values()
        );
    }

    private function ensureLocal(): void
    {
        abort_unless(app()->isLocal(), 404);
    }
}
