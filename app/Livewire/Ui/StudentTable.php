<?php

declare(strict_types=1);

namespace App\Livewire\Ui;

use App\View\Ui\Demo\StudentDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Exemplo do catálogo (/ui): listagem com busca, ordenação e paginação, no
 * lugar do padrão clsListagem.
 */
final class StudentTable extends Component
{
    use WithPagination;

    private const array SORTABLE = ['name', 'class', 'age'];

    private const int PER_PAGE = 8;

    public string $search = '';

    public string $sort = 'name';

    public string $direction = 'asc';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (!in_array($column, self::SORTABLE, true)) {
            return;
        }

        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    public function paginationView(): string
    {
        return 'ui.pagination';
    }

    public function render(): View
    {
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'name';
        $students = StudentDirectory::search($this->search)
            ->sortBy($sort, SORT_NATURAL | SORT_FLAG_CASE, $this->direction === 'desc')
            ->values();

        $page = $this->getPage();

        return view('livewire.ui.student-table', [
            'students' => new LengthAwarePaginator(
                $students->forPage($page, self::PER_PAGE)->values(),
                $students->count(),
                self::PER_PAGE,
                $page,
            ),
        ]);
    }
}
