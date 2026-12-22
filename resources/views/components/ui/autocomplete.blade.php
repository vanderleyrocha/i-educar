{{--
    Campo com sugestões (padrão combobox do ARIA 1.2), no lugar do select2.

    Opções fixas, filtradas no navegador (sem diferenciar acentos):
        <x-ui.autocomplete name="escola" label="Escola" :options="$escolas" />

    Busca no servidor: a URL recebe ?q=termo e devolve
    [{"value": "1", "label": "Ana Souza"}, ...]
        <x-ui.autocomplete wire:model="form.aluno" label="Aluno" source="/api/alunos/busca" />

    Num formulário comum, o valor escolhido vai num campo oculto (name). Com
    Livewire, wire:model se liga ao valor pelo x-modelable, nos dois sentidos:
    se o componente zerar o campo, o texto visível também é limpo. Para mostrar
    um valor já escolhido, passe value e value-label.
--}}
@use('App\View\Ui\Field')
@props([
    'label',
    'name' => null,
    'options' => [],
    'source' => null,
    'value' => null,
    'valueLabel' => null,
    'minChars' => 2,
    'hint' => null,
    'required' => false,
    'columns' => 6,
])

@php
    $field = new Field($attributes, $name, $errors ?? null, $hint);
    $value = $field->livewire ? $value : old($field->key, $value);
    $list = collect($options)->map(fn ($text, $key) => ['value' => (string) $key, 'label' => (string) $text])->values();
    $valueLabel ??= $value !== null ? $list->firstWhere('value', (string) $value)['label'] ?? null : null;
    $config = [
        'id' => $field->id,
        'opcoes' => $list->all(),
        'fonte' => $source,
        'valor' => (string) ($value ?? ''),
        'rotulo' => (string) ($valueLabel ?? ''),
        'minimo' => (int) $minChars,
    ];
    $listId = $field->id . '-lista';
    $statusId = $field->id . '-status';
@endphp

<x-ui.field :field="$field" :label="$label" :required="$required" :columns="$columns">
    <div
        x-data="uiCombobox(@js($config))"
        x-modelable="valor"
        {{ $attributes->whereStartsWith('wire:model') }}
        x-on:click.outside="aberto && sair()"
        class="tw:relative"
    >
        <input
            type="hidden"
            x-ref="valor"
            value="{{ $value }}"
            x-bind:value="valor"
            @if ($name !== null) name="{{ $name }}" @endif
        >

        <input
            type="text"
            id="{{ $field->id }}"
            role="combobox"
            autocomplete="off"
            aria-autocomplete="list"
            aria-controls="{{ $listId }}"
            aria-expanded="false"
            x-bind:aria-expanded="aberto.toString()"
            x-bind:aria-activedescendant="ativo >= 0 ? idOpcao(ativo) : null"
            x-bind:aria-busy="carregando.toString()"
            x-model="termo"
            x-on:input.debounce.250ms="buscar()"
            x-on:keydown.down.prevent="mover(1)"
            x-on:keydown.up.prevent="mover(-1)"
            x-on:keydown.enter="escolherAtivo($event)"
            x-on:keydown.escape.prevent="escapar()"
            x-on:keydown.tab="sair()"
            value="{{ $valueLabel }}"
            @required($required)
            @if ($field->describedBy() !== null) aria-describedby="{{ $field->describedBy() }}" @endif
            @if ($field->error !== null) aria-invalid="true" @endif
            {{ $attributes->whereDoesntStartWith('wire:model')->except('id')->class([Field::CONTROL, 'tw:pr-10']) }}
        >

        <span aria-hidden="true" class="tw:pointer-events-none tw:absolute tw:right-3 tw:top-1/2 tw:-translate-y-1/2 tw:text-tinta">
            <svg viewBox="0 0 20 20" class="tw:size-5" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
        </span>

        <ul
            id="{{ $listId }}"
            role="listbox"
            aria-label="{{ $label }}"
            x-show="aberto && resultados.length > 0"
            x-cloak
            class="tw:box-border tw:absolute tw:inset-x-0 tw:top-full tw:z-20 tw:m-0 tw:mt-1 tw:max-h-64 tw:list-none tw:overflow-y-auto tw:rounded tw:border tw:border-solid tw:border-contorno tw:bg-branco tw:p-1 tw:shadow-lg"
        >
            <template x-for="(opcao, indice) in resultados" x-bind:key="opcao.value">
                <li
                    role="option"
                    x-bind:id="idOpcao(indice)"
                    x-bind:aria-selected="(indice === ativo).toString()"
                    x-on:mousedown.prevent="escolher(indice)"
                    x-on:mousemove="ativo = indice"
                    x-text="opcao.label"
                    x-bind:class="indice === ativo ? 'tw:bg-aco tw:text-branco' : 'tw:text-tinta-forte'"
                    class="tw:m-0 tw:cursor-pointer tw:rounded-sm tw:px-3 tw:py-2 tw:font-sans tw:text-base tw:leading-6"
                ></li>
            </template>
        </ul>

        <p id="{{ $statusId }}" aria-live="polite" class="tw:sr-only" x-text="anuncio"></p>
    </div>
</x-ui.field>
