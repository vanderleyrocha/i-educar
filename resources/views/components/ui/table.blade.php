{{--
    Tabela de dados. A legenda (caption) é obrigatória: é ela que diz ao leitor
    de tela o que a tabela mostra. Use hide-caption para escondê-la só da vista.
    Em telas estreitas a tabela rola na horizontal, e a área de rolagem recebe
    foco pelo teclado.

    <x-ui.table caption="Alunos da turma 5º A">
        <x-slot:head>
            <x-ui.th>Nome</x-ui.th>
            <x-ui.th align="right">Idade</x-ui.th>
        </x-slot:head>
        @forelse ($alunos as $aluno)
            <tr><x-ui.td>{{ $aluno->nome }}</x-ui.td><x-ui.td align="right">{{ $aluno->idade }}</x-ui.td></tr>
        @empty
            <x-ui.empty-row colspan="2">Nenhum aluno nesta turma.</x-ui.empty-row>
        @endforelse
    </x-ui.table>
--}}
@props([
    'caption',
    'hideCaption' => false,
])

<div
    role="region"
    aria-label="{{ $caption }}"
    tabindex="0"
    class="tw:box-border tw:w-full tw:overflow-x-auto tw:rounded tw:border tw:border-solid tw:border-linha tw:bg-branco tw:foco"
>
    <table {{ $attributes->class(['tw:m-0 tw:w-full tw:border-collapse tw:font-sans tw:text-base tw:leading-6 tw:text-tinta-forte tw:zebra']) }}>
        <caption @class([
            'tw:px-4 tw:py-3 tw:text-left tw:font-sans tw:text-lg tw:font-semibold tw:text-tinta-forte',
            'tw:sr-only' => $hideCaption,
        ])>{{ $caption }}</caption>
        @isset($head)
            <thead class="tw:bg-gelo">
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
