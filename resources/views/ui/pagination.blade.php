{{--
    Paginação dos componentes Livewire com WithPagination. No componente:

        public function paginationView(): string
        {
            return 'ui.pagination';
        }
--}}
@if ($paginator->hasPages())
    @php
        $pageName = $paginator->getPageName();
        $link = 'tw:box-border tw:inline-flex tw:min-h-11 tw:items-center tw:m-0 tw:rounded tw:border tw:border-solid tw:border-aco tw:bg-branco tw:px-4 tw:py-2 tw:font-sans tw:text-base tw:font-semibold tw:text-aco tw:cursor-pointer tw:hover:bg-gelo tw:hover:text-aco-escuro tw:foco tw:disabled:cursor-not-allowed tw:disabled:border-linha tw:disabled:text-tinta tw:disabled:opacity-60';
    @endphp
    <nav aria-label="Paginação" class="tw:flex tw:flex-col tw:gap-3 tw:pt-4 tw:font-sans tw:sm:flex-row tw:sm:items-center tw:sm:justify-between">
        <p class="tw:m-0 tw:text-base tw:leading-6 tw:text-tinta" aria-live="polite">
            Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }}
        </p>
        <div class="tw:flex tw:items-center tw:gap-3">
            <button type="button" class="{{ $link }}" wire:click="previousPage('{{ $pageName }}')" @disabled($paginator->onFirstPage())>
                Anterior
            </button>
            <span class="tw:text-base tw:text-tinta-forte">
                Página <span aria-current="page" class="tw:font-semibold">{{ $paginator->currentPage() }}</span> de {{ $paginator->lastPage() }}
            </span>
            <button type="button" class="{{ $link }}" wire:click="nextPage('{{ $pageName }}')" @disabled(! $paginator->hasMorePages())>
                Próxima
            </button>
        </div>
    </nav>
@endif
