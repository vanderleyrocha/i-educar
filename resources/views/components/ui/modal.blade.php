{{--
    Janela modal sobre o <dialog> nativo: o foco fica preso dentro dela, Esc
    fecha e o foco volta para quem a abriu.

    <x-ui.button variant="perigo" x-data x-on:click="$dispatch('ui-modal-abrir', { id: 'excluir-aluno' })">
        Excluir aluno
    </x-ui.button>

    <x-ui.modal id="excluir-aluno" title="Excluir Ana Souza?">
        A matrícula e o histórico continuam guardados.
        <x-slot:footer>
            <x-ui.button variant="perigo" wire:click="excluir">Excluir aluno</x-ui.button>
            <x-ui.button variant="secundario" x-on:click="$el.closest('dialog').close()">Cancelar</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    Do Livewire: $this->dispatch('ui-modal-abrir', id: 'excluir-aluno') e
    'ui-modal-fechar' do mesmo jeito.
--}}
@props([
    'id',
    'title',
])

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-titulo"
    x-data="uiModal(@js($id))"
    x-on:ui-modal-abrir.window="abrir($event.detail)"
    x-on:ui-modal-fechar.window="fecharSe($event.detail)"
    x-on:click="clicarFora($event)"
    {{ $attributes->class(['tw:veu tw:box-border tw:m-auto tw:w-[min(36rem,calc(100%-2rem))] tw:max-h-[calc(100dvh-2rem)] tw:overflow-y-auto tw:rounded-lg tw:border-0 tw:bg-branco tw:p-0 tw:font-sans tw:text-tinta-forte tw:shadow-xl']) }}
>
    <div class="tw:flex tw:items-start tw:justify-between tw:gap-4 tw:border-0 tw:border-b tw:border-solid tw:border-linha tw:px-6 tw:py-4">
        <h2 id="{{ $id }}-titulo" class="tw:m-0 tw:font-sans tw:text-xl tw:font-semibold tw:leading-7 tw:text-tinta-forte">{{ $title }}</h2>
        <button
            type="button"
            aria-label="Fechar"
            x-on:click="$el.closest('dialog').close()"
            class="tw:-mr-2 tw:-mt-1 tw:inline-flex tw:size-11 tw:shrink-0 tw:items-center tw:justify-center tw:rounded tw:border-0 tw:bg-transparent tw:p-0 tw:text-2xl tw:leading-none tw:text-tinta tw:cursor-pointer tw:hover:bg-gelo tw:foco"
        ><span aria-hidden="true">×</span></button>
    </div>

    <div class="tw:px-6 tw:py-5 tw:text-base tw:leading-6">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="tw:flex tw:flex-col-reverse tw:gap-3 tw:border-0 tw:border-t tw:border-solid tw:border-linha tw:bg-nevoa tw:px-6 tw:py-4 tw:sm:flex-row tw:sm:justify-end">
            {{ $footer }}
        </div>
    @endisset
</dialog>
