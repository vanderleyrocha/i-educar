{{--
    Botão, ou link com cara de botão quando recebe href.

    Variantes:
      primario   ação principal da tela (azul-aço)
      salvar     gravar o formulário (o verde do "Salvar" do legado)
      secundario ação alternativa (Cancelar, Voltar)
      perigo     ação destrutiva (Excluir)
      discreto   ação de pouco peso, sem contorno

    <x-ui.button variant="salvar" type="submit">Salvar matrícula</x-ui.button>
    <x-ui.button variant="secundario" href="{{ route('home') }}">Voltar</x-ui.button>

    Com Livewire, o botão que disparou a requisição fica esmaecido até a
    resposta (atributo data-loading, que o Livewire 4 põe sozinho).
--}}
@props([
    'variant' => 'primario',
    'size' => 'normal',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'tw:box-border tw:inline-flex tw:items-center tw:justify-center tw:gap-2 tw:m-0 tw:rounded tw:border tw:border-solid tw:font-sans tw:font-semibold tw:no-underline tw:cursor-pointer tw:transition-colors tw:foco tw:disabled:cursor-not-allowed tw:disabled:opacity-60 tw:data-loading:cursor-wait tw:data-loading:opacity-70';

    $variants = [
        'primario' => 'tw:border-aco tw:bg-aco tw:text-branco tw:hover:border-aco-escuro tw:hover:bg-aco-escuro',
        'salvar' => 'tw:border-salvar tw:bg-salvar tw:text-branco tw:hover:border-salvar-escuro tw:hover:bg-salvar-escuro',
        'secundario' => 'tw:border-aco tw:bg-branco tw:text-aco tw:hover:bg-gelo tw:hover:text-aco-escuro',
        'perigo' => 'tw:border-erro tw:bg-branco tw:text-erro tw:hover:bg-erro-fundo',
        'discreto' => 'tw:border-transparent tw:bg-transparent tw:text-aco tw:underline tw:underline-offset-4 tw:hover:bg-gelo tw:hover:text-aco-escuro',
    ];

    $sizes = [
        'normal' => 'tw:min-h-11 tw:px-5 tw:py-2 tw:text-base tw:leading-6',
        'compacto' => 'tw:min-h-9 tw:px-3 tw:py-1.5 tw:text-sm tw:leading-5',
    ];

    $classes = [$base, $variants[$variant] ?? $variants['primario'], $sizes[$size] ?? $sizes['normal']];
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
