@extends('ui.layout')

@section('title', 'Design system')

@php
    $sections = [
        'cores' => 'Cores',
        'botoes' => 'Botões',
        'campos' => 'Campos',
        'formulario' => 'Formulário com Livewire',
        'tabela' => 'Tabela com Livewire',
        'modal' => 'Modal',
        'mensagens' => 'Alertas e selos',
    ];

    $colors = [
        ['aco', '#47728f', 'Ações principais, foco, títulos de seção', '5,16:1 com branco'],
        ['aco-escuro', '#375a72', 'Botão principal com o ponteiro em cima', '7,32:1 com branco'],
        ['tinta-forte', '#2f3e47', 'Texto dos campos, títulos', '11,05:1 com branco'],
        ['tinta', '#495c67', 'Texto corrido, ajudas', '6,98:1 com branco'],
        ['contorno', '#6f899b', 'Borda dos campos', '3,67:1 com branco'],
        ['linha', '#ccdce6', 'Divisores (decorativo)', '—'],
        ['gelo', '#e9f0f8', 'Cabeçalho de tabela, campo bloqueado', '—'],
        ['nevoa', '#f5f9fd', 'Fundo da página, linhas alternadas', '—'],
        ['salvar', '#087f2c', 'Botão de gravar', '5,14:1 com branco'],
        ['link', '#1670a8', 'Links no texto', '5,36:1 com branco'],
        ['erro', '#b42318', 'Erros e ações destrutivas', '6,57:1 com branco'],
        ['aviso', '#8a5a00', 'Avisos', '5,93:1 com branco'],
        ['info', '#1d5f86', 'Informações', '6,92:1 com branco'],
    ];

    $samples = require resource_path('views/ui/samples.php');
    $code = 'tw:m-0 tw:overflow-x-auto tw:rounded tw:border tw:border-solid tw:border-linha tw:bg-branco tw:p-4 tw:font-mono tw:text-sm tw:leading-6 tw:text-tinta-forte';
    $sectionTitle = 'tw:m-0 tw:font-sans tw:text-2xl tw:font-semibold tw:leading-8 tw:text-tinta-forte';
    $lead = 'tw:m-0 tw:max-w-prose tw:font-sans tw:text-base tw:leading-6 tw:text-tinta';
    $panel = 'tw:flex tw:flex-col tw:gap-6 tw:rounded-lg tw:border tw:border-solid tw:border-linha tw:bg-branco tw:p-6 tw:max-sm:px-4';
@endphp

@section('content')
<header class="tw:border-0 tw:border-t-4 tw:border-solid tw:border-aco tw:bg-branco">
    <div class="tw:mx-auto tw:flex tw:max-w-6xl tw:flex-col tw:gap-3 tw:px-6 tw:py-8 tw:max-sm:px-4">
        <p class="tw:m-0 tw:font-sans tw:text-base tw:font-semibold tw:text-aco">i-Educar</p>
        <h1 class="tw:m-0 tw:font-sans tw:text-3xl tw:font-semibold tw:leading-10 tw:text-tinta-forte">Design system</h1>
        <p class="{{ $lead }}">
            Componentes para as telas novas, em Blade e Livewire. Eles seguem as cores das telas antigas,
            atendem ao WCAG 2.2 nível AA e funcionam a partir de 360 px de largura.
        </p>
        <p class="tw:m-0 tw:font-sans tw:text-base">
            @if ($withLegacyCss)
                Você está vendo a página com o CSS das telas antigas carregado.
                <a href="{{ route('ui.catalog') }}" class="tw:font-semibold tw:text-link tw:underline tw:underline-offset-4 tw:foco">Ver sem o CSS antigo</a>
            @else
                <a href="{{ route('ui.catalog', ['legado' => 1]) }}" class="tw:font-semibold tw:text-link tw:underline tw:underline-offset-4 tw:foco">Ver com o CSS das telas antigas</a>,
                para conferir que os componentes não mudam.
            @endif
        </p>
    </div>
</header>

<div class="tw:mx-auto tw:flex tw:max-w-6xl tw:gap-10 tw:px-6 tw:py-10 tw:max-sm:px-4 tw:max-lg:flex-col">
    <nav aria-label="Seções do catálogo" class="tw:shrink-0 tw:lg:w-56">
        <ul class="tw:m-0 tw:flex tw:list-none tw:flex-wrap tw:gap-x-4 tw:gap-y-1 tw:p-0 tw:lg:sticky tw:lg:top-6 tw:lg:flex-col">
            @foreach ($sections as $anchor => $name)
                <li class="tw:m-0">
                    <a href="#{{ $anchor }}" class="tw:inline-block tw:rounded tw:py-1.5 tw:font-sans tw:text-base tw:text-link tw:underline tw:underline-offset-4 tw:hover:text-aco-escuro tw:foco">{{ $name }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <main id="conteudo" tabindex="-1" class="tw:flex tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-14 tw:outline-none">

        {{-- Cores --}}
        <section id="cores" aria-labelledby="cores-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="cores-titulo" class="{{ $sectionTitle }}">Cores</h2>
            <p class="{{ $lead }}">
                As cores das telas antigas, com três ajustes para o contraste mínimo do WCAG: o verde do
                botão Salvar, o azul dos links e a borda dos campos ficaram mais escuros. A paleta do
                Tailwind fica restrita a estas cores; use as classes <code>tw:bg-aco</code>, <code>tw:text-tinta</code> e assim por diante.
            </p>
            <x-ui.table caption="Cores do design system">
                <x-slot:head>
                    <x-ui.th>Cor</x-ui.th>
                    <x-ui.th>Nome</x-ui.th>
                    <x-ui.th>Uso</x-ui.th>
                    <x-ui.th>Contraste</x-ui.th>
                </x-slot:head>
                @foreach ($colors as [$name, $hex, $use, $contrast])
                    <tr>
                        <x-ui.td>
                            <span class="tw:flex tw:items-center tw:gap-2">
                                <span aria-hidden="true" class="tw:inline-block tw:size-6 tw:shrink-0 tw:rounded tw:border tw:border-solid tw:border-linha" style="background-color: {{ $hex }}"></span>
                                <span class="tw:tabular-nums">{{ $hex }}</span>
                            </span>
                        </x-ui.td>
                        <x-ui.td><code>{{ $name }}</code></x-ui.td>
                        <x-ui.td>{{ $use }}</x-ui.td>
                        <x-ui.td>{{ $contrast }}</x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>

        {{-- Botões --}}
        <section id="botoes" aria-labelledby="botoes-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="botoes-titulo" class="{{ $sectionTitle }}">Botões</h2>
            <p class="{{ $lead }}">
                O texto diz o que acontece: "Salvar matrícula", não "Enviar". Uma ação principal por tela.
                Todos têm 44 px de altura, para o toque no celular; o compacto, 36 px, é para tabelas.
            </p>
            <div class="{{ $panel }}">
                <div class="tw:flex tw:flex-wrap tw:gap-3">
                    <x-ui.button>Emitir boletim</x-ui.button>
                    <x-ui.button variant="salvar">Salvar matrícula</x-ui.button>
                    <x-ui.button variant="secundario">Voltar</x-ui.button>
                    <x-ui.button variant="perigo">Excluir turma</x-ui.button>
                    <x-ui.button variant="discreto">Ver histórico</x-ui.button>
                </div>
                <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-3">
                    <x-ui.button size="compacto">Editar</x-ui.button>
                    <x-ui.button size="compacto" variant="secundario">Copiar</x-ui.button>
                    <x-ui.button disabled>Indisponível</x-ui.button>
                    <x-ui.button variant="secundario" href="#botoes">Link com cara de botão</x-ui.button>
                </div>
<pre class="{{ $code }}"><code>{{ $samples['botoes'] }}</code></pre>
            </div>
        </section>

        {{-- Campos --}}
        <section id="campos" aria-labelledby="campos-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="campos-titulo" class="{{ $sectionTitle }}">Campos</h2>
            <p class="{{ $lead }}">
                Rótulo em cima, ajuda antes do campo e erro depois, todos ligados ao campo para o leitor
                de tela. Campos obrigatórios dizem "obrigatório" no rótulo. Os mesmos componentes
                funcionam em formulários comuns (name) e no Livewire (wire:model).
            </p>
            <div class="{{ $panel }}">
                <x-ui.fieldset legend="Equivalentes ao clsCampos" description="Formulário comum, sem Livewire.">
                    <x-ui.input name="exemplo_nome" label="Nome da escola" required columns="8" />
                    <x-ui.input name="exemplo_inep" label="Código INEP" inputmode="numeric" maxlength="8" hint="8 dígitos." columns="4" />
                    <x-ui.cpf name="exemplo_cpf" label="CPF do responsável" />
                    <x-ui.date name="exemplo_data" label="Início do ano letivo" />
                    <x-ui.select name="exemplo_turno" label="Turno" :options="\App\Livewire\Ui\EnrollmentForm::SHIFTS" columns="4" />
                    <x-ui.autocomplete name="exemplo_escola" label="Escola de origem" :options="$schools" hint="Lista fixa: digite “jose” para achar “São José”." />
                    <x-ui.autocomplete name="exemplo_aluno" label="Aluno" :source="route('ui.catalog.students')" hint="Busca no servidor a partir de 2 letras." />
                    <x-ui.textarea name="exemplo_obs" label="Observações" rows="3" />
                    <x-ui.checkbox name="exemplo_ativo" label="Escola ativa" checked />
                    <x-ui.input name="exemplo_bloqueado" label="Código do município" value="1200401" readonly columns="6" hint="Vem do cadastro da instituição." />
                    <x-ui.input name="exemplo_inativo" label="Campo desativado" disabled columns="6" />
                </x-ui.fieldset>
<pre class="{{ $code }}"><code>{{ $samples['campos'] }}</code></pre>
            </div>
        </section>

        {{-- Formulário com Livewire --}}
        <section id="formulario" aria-labelledby="formulario-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="formulario-titulo" class="{{ $sectionTitle }}">Formulário com Livewire</h2>
            <p class="{{ $lead }}">
                No lugar do clsCadastro: validação no servidor, mensagens junto de cada campo e um resumo no
                topo. Tente salvar vazio, ou com um CPF inválido.
            </p>
            <div class="{{ $panel }}">
                <livewire:ui.enrollment-form />
<pre class="{{ $code }}"><code>{{ $samples['formulario'] }}</code></pre>
            </div>
        </section>

        {{-- Tabela com Livewire --}}
        <section id="tabela" aria-labelledby="tabela-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="tabela-titulo" class="{{ $sectionTitle }}">Tabela com Livewire</h2>
            <p class="{{ $lead }}">
                No lugar do clsListagem: busca, ordenação por coluna e paginação, sem recarregar a página.
                Em telas estreitas a tabela rola na horizontal.
            </p>
            <div class="{{ $panel }}">
                <livewire:ui.student-table />
            </div>
        </section>

        {{-- Modal --}}
        <section id="modal" aria-labelledby="modal-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="modal-titulo" class="{{ $sectionTitle }}">Modal</h2>
            <p class="{{ $lead }}">
                Para confirmar ações que não se desfazem. O foco vai para dentro da janela, Esc fecha e o
                foco volta para o botão que a abriu.
            </p>
            <div class="{{ $panel }}">
                <div>
                    <x-ui.button variant="perigo" x-data x-on:click="$dispatch('ui-modal-abrir', { id: 'exemplo-excluir' })">
                        Excluir turma 5º ano A
                    </x-ui.button>
                </div>
                <x-ui.modal id="exemplo-excluir" title="Excluir a turma 5º ano A?">
                    <p class="tw:m-0">Os 28 alunos ficam sem turma e precisam ser enturmados de novo. Esta ação não pode ser desfeita.</p>
                    <x-slot:footer>
                        <x-ui.button variant="secundario" x-on:click="$el.closest('dialog').close()">Manter turma</x-ui.button>
                        <x-ui.button variant="perigo" x-on:click="$el.closest('dialog').close()">Excluir turma</x-ui.button>
                    </x-slot:footer>
                </x-ui.modal>
<pre class="{{ $code }}"><code>{{ $samples['modal'] }}</code></pre>
            </div>
        </section>

        {{-- Alertas e selos --}}
        <section id="mensagens" aria-labelledby="mensagens-titulo" class="tw:flex tw:flex-col tw:gap-4">
            <h2 id="mensagens-titulo" class="{{ $sectionTitle }}">Alertas e selos</h2>
            <p class="{{ $lead }}">
                A mensagem diz o que aconteceu e o que fazer. A cor reforça, mas nunca é o único sinal:
                o texto basta sozinho.
            </p>
            <div class="{{ $panel }}">
                <x-ui.alert variant="info">O período de rematrícula vai de 1º a 15 de fevereiro.</x-ui.alert>
                <x-ui.alert variant="sucesso">Notas do 1º bimestre lançadas.</x-ui.alert>
                <x-ui.alert variant="aviso" title="3 alunos sem enturmação">Eles não aparecem no diário até serem enturmados.</x-ui.alert>
                <x-ui.alert variant="erro" title="O boletim não foi emitido">A turma não tem regra de avaliação. Defina a regra na série e tente de novo.</x-ui.alert>
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                    <x-ui.badge>Rascunho</x-ui.badge>
                    <x-ui.badge variant="aco">2026</x-ui.badge>
                    <x-ui.badge variant="info">Cursando</x-ui.badge>
                    <x-ui.badge variant="sucesso">Aprovado</x-ui.badge>
                    <x-ui.badge variant="aviso">Em exame</x-ui.badge>
                    <x-ui.badge variant="erro">Abandono</x-ui.badge>
                </div>
<pre class="{{ $code }}"><code>{{ $samples['mensagens'] }}</code></pre>
            </div>
        </section>
    </main>
</div>
@endsection
