# Plano de modernização do núcleo do i-Educar

> Status: **proposta para discussão** · Base: branch `2.12` (versão 2.12.0) · Dezembro de 2026

Este documento propõe como modernizar o núcleo do i-Educar, no backend e no
frontend, sem parar o sistema e sem uma reescrita do zero. Ele parte de um
levantamento do código atual, define o destino, organiza o trabalho em fases
que podem ser entregues uma a uma e lista as regras que valem para todo código
novo a partir de agora.

O plano não muda nenhum comportamento do sistema. Cada fase vira uma série de
pull requests pequenos, cada um com testes próprios.

---

## 1. Ponto de partida

### 1.1 O que já é moderno

A base de infraestrutura está atualizada, o que facilita muito o restante:

| Item | Situação |
|---|---|
| PHP | `^8.5` |
| Framework | Laravel 13, Horizon, Sanctum, Socialite |
| Testes | Pest 5 com plugin de browser, ~930 arquivos de teste, CI com PostgreSQL 18 |
| Estilo | Laravel Pint (preset `laravel`) com workflow `fixer.yml` |
| Build de frontend | Vite 8 + Tailwind CSS 4 + `laravel-vite-plugin` instalados, mas sem uso (veja abaixo) |
| Dependências | Dependabot ativo para Composer e npm |

### 1.2 Onde está o legado

Levantamento feito no branch `2.12` (apenas arquivos `.php`, sem `vendor/`):

| Pasta | Arquivos | Linhas | O que é |
|---|---:|---:|---|
| `ieducar/` | 621 | ~113 mil | Núcleo legado: `intranet/`, `lib/` (CoreExt, Portabilis), `modules/` |
| `app/` | 703 | ~57 mil | Código Laravel (controllers, models, services) |
| `src/` | 215 | ~11 mil | Namespace `iEducar\` com módulos de domínio |
| `packages/` | 1.052 | ~100 mil | Pacotes plug-and-play (Educacenso, relatórios, transporte, biblioteca) |
| `database/` | 928 | ~37 mil | Migrations, seeders e factories |

Sinais concretos de dívida técnica no núcleo:

- **246 páginas** em `ieducar/intranet/*.php`, servidas por
  `LegacyController` através das rotas curinga `intranet/{uri}`,
  `module/{uri}` e `modules/{uri}`. Delas, 97 estendem `clsCadastro`, 65
  `clsListagem` e 51 `clsDetalhe`: o formulário, a consulta e o HTML ficam na
  mesma classe.
- **507 leituras diretas de superglobais** em `ieducar/` (`$_GET` 409,
  `$_REQUEST` 54, `$_POST` 44), sem validação centralizada.
- **97 chamadas a `->Consulta(`** (`clsBanco`) em 53 arquivos, com SQL montado
  por concatenação de strings.
- **Autoload por `classmap` e `include-path`** para `ieducar/intranet/include`,
  `ieducar/lib` e `ieducar/modules/*`, além de `funcoes.inc.php` carregado em
  toda requisição.
- **38 views de API legada** em `ieducar/modules/Api/Views` (padrão
  `ApiCoreController`), paralelas à API Laravel em `routes/api.php`.
- **Frontend todo no estilo antigo**: as 105 views Blade e as páginas de
  `ieducar/intranet` usam os mesmos CSS globais (`custom.css`, `novo.css`...,
  cheios de `!important`), além de 58 arquivos JS próprios em `ieducar/` (24
  dependentes de jQuery) e 18 bibliotecas de terceiros copiadas no
  repositório (jQuery 1.8.3, jQuery UI 1.9.2, `select2`, `summernote`,
  `jquery.mask`, Vue, axios...). O Vite e o Tailwind estão configurados, mas
  nenhuma view usa `@vite`, `resources/css/app.css` está vazio e o `yarn
  build` falhava (o `bootstrap.js` importava o `axios` sem ele estar no
  `package.json`).
- **Tipagem quase ausente**: só 5 dos ~920 arquivos de `app/` e `src/` declaram
  `strict_types`, e há 6 enums nativos. Não há análise estática (PHPStan/Larastan)
  nem Rector no projeto.
- **Camada HTTP moderna ainda magra**: 44 Form Requests, mas só 1 API Resource
  e 1 Policy para 89 controllers e 264 models (103 deles `Legacy*`).

### 1.3 O que isso custa hoje

- Corrigir um bug numa tela legada exige entender `clsCadastro`, `clsCampos`,
  o SQL manual e o JS da página ao mesmo tempo.
- As superglobais e o SQL concatenado são a principal superfície de risco de
  injeção e de XSS.
- Sem tipos nem análise estática, erros só aparecem em produção ou nos testes
  de página, que são lentos.
- Contribuidores novos precisam aprender dois frameworks (o legado e o Laravel).

---

## 2. Princípios

1. **Estrangular, não reescrever** (*strangler fig*). Cada tela ou endpoint
   legado ganha uma versão moderna atrás de uma rota Laravel explícita; a rota
   curinga deixa de atendê-la; o arquivo legado é apagado. O sistema funciona
   o tempo todo.
2. **Teste de caracterização antes de mexer.** Antes de migrar uma tela, um
   teste Pest registra o comportamento atual (o que ela grava, o que ela
   lista). A versão nova precisa passar no mesmo teste.
3. **Banco é contrato.** O esquema PostgreSQL (`pmieducar`, `cadastro`,
   `modules`, `relatorio`...) é compartilhado com os pacotes e com integrações
   (i-Diário, Educacenso). Mudanças de esquema só por migration, nunca
   embutidas na migração de uma tela.
4. **Uma regra para código novo.** Todo código novo segue o padrão da seção 4,
   mesmo enquanto o legado existir.
5. **Entregas pequenas e reversíveis.** Um PR migra uma tela ou um caso de uso.
   Quando houver risco, a rota nova fica atrás de uma *feature flag*
   (`laravel/pennant`) por instituição.
6. **Compatibilidade com os pacotes.** `packages/` depende de classes legadas.
   Nada é removido do núcleo sem antes oferecer a alternativa e marcar o item
   como `@deprecated` por pelo menos uma versão menor.

---

## 3. Arquitetura de destino

### 3.1 Backend

```
src/Modules/<Contexto>/          ← domínio organizado por contexto (já existe)
    Actions/                     ← um caso de uso por classe, invocável
    Data/                        ← DTOs readonly (entrada e saída)
    Enums/                       ← enums nativos com rótulos
    Models/                      ← Eloquent do contexto
    Queries/                     ← consultas de leitura reutilizáveis
    Events/ Listeners/
app/Http/
    Controllers/                 ← finos: validam, chamam Action, respondem
    Requests/                    ← toda entrada passa por Form Request
    Resources/                   ← toda saída de API passa por Resource
app/Policies/                    ← autorização por recurso
```

Decisões:

- **Contextos de domínio em `src/Modules`** (Matrícula, Turma, Avaliação,
  Pessoas, Escola, Calendário, Educacenso...), aproveitando a estrutura que já
  existe em `src/Modules`. `app/Services` (65 classes) é absorvido aos poucos
  pelas `Actions` do contexto correspondente.
- **Actions** (`final readonly class EnrollStudent { public function __invoke(EnrollmentData $data): Registration }`)
  no lugar dos métodos `Novo()`/`Editar()`/`Excluir()` de `clsCadastro`.
  Transação, eventos e auditoria ficam na Action, não no controller.
- **DTOs `readonly`** para entrada e saída, montados a partir do Form Request.
  Nada de arrays associativos atravessando camadas.
- **Enums nativos** para os códigos mágicos espalhados pelo legado (situação
  da matrícula, tipo de regime, tipo de nota, etapa, turno...). Os 6 enums de
  `app/Models/Enums` são o ponto de partida; os enums passam a ser usados como
  `casts` nos models.
- **Eloquent e Query Builder em vez de `clsBanco`.** Os models `Legacy*` viram
  a fonte única de acesso às tabelas legadas; `src/Legacy/Model.php` e
  `InteractWithDatabase` servem de ponte enquanto houver chamadores antigos.
- **Autorização por Policy**, mapeando o modelo atual de permissões
  (`menu_tipo_usuario`, níveis de acesso) para *abilities* do Laravel. Hoje há
  1 Policy; a meta é uma por recurso exposto.
- **API**: `routes/api.php` (Sanctum) vira o único ponto de integração. A API
  legada (`module/Api/*`) é mantida congelada, documentada no `openapi.json`
  existente e substituída endpoint a endpoint, com versão (`api/v2`).
- **Recursos do PHP 8.5 que adotamos**: `readonly` classes e propriedades,
  enums, *property hooks* nos DTOs quando houver normalização (CPF, telefone),
  *first-class callable syntax*, `#[\Override]`, operador *pipe* (`|>`) em
  pipelines de transformação simples, `match` no lugar de `switch`.
- **Filas e eventos**: processos longos (unificação de alunos, exportações,
  importações, cópia de notas, rematrícula em lote) rodam em Jobs no Horizon,
  com progresso exposto ao usuário, em vez de requisições longas.

### 3.2 Frontend

**Recomendação: Blade + Livewire 4 + Alpine.js + Tailwind CSS 4**, com uma
biblioteca de componentes Blade própria.

Por quê esta e não uma SPA (Inertia + Vue/React):

- As 246 telas legadas são formulários, listagens e detalhes renderizados no
  servidor. Livewire mantém esse modelo (estado no servidor, validação com Form
  Request, autorização com Policy) e permite migrar tela a tela, convivendo
  com o layout atual.
- O time e a comunidade do i-Educar já trabalham em PHP/Blade; uma SPA exigiria
  duplicar validação e autorização no cliente e manter uma API para cada tela.
- O Vite e o Tailwind 4 já estão instalados. O CSS do design system entra sem
  o preflight, com prefixo (`tw:`) e utilidades `!important` dentro de
  `@layer`, para conviver com o CSS global das telas antigas sem alterá-las.

Componentes da camada de interface:

- **Design system em componentes Blade anônimos** (`<x-ui.input>`,
  `<x-ui.select>`, `<x-ui.table>`, `<x-ui.modal>`, `<x-ui.date>`...) com tokens
  de cor, espaçamento e tipografia definidos no `@theme` do Tailwind 4. Os
  componentes reproduzem os campos de `clsCampos` (campo texto, data, CPF,
  lista, *autocomplete*), para que a migração de uma tela seja troca de
  componentes e não redesenho.
- **Listagens** com um componente Livewire de tabela reutilizável (filtros,
  ordenação, paginação, exportação), substituindo o padrão `clsListagem`.
- **JavaScript em módulos ES servidos pelo Vite.** Scripts legados que
  sobreviverem são convertidos para módulos importados em
  `resources/js/`, sem variáveis globais, e escritos em **TypeScript** quando
  tiverem lógica própria. jQuery, `select2`, `summernote` e `jquery.mask` saem
  à medida que as telas que os usam forem migradas (substitutos: Alpine,
  `tom-select`, Tiptap e máscaras com Alpine).
- **Acessibilidade como requisito de aceite**: WCAG 2.2 nível AA e o modelo
  **eMAG** (obrigatório para sistemas de governo), com rótulos em todos os
  campos, navegação por teclado, foco visível e contraste validado.
- **Responsividade**: secretarias e professores usam o sistema em celular.
  Toda tela nova é testada em 360 px de largura.
- **Desempenho**: carregar só o JS da tela (*code splitting* do Vite),
  `wire:navigate` para navegação sem recarregar o layout e imagens servidas
  pelo storage com cache.

---

## 4. Regras para todo código novo (a partir da aprovação deste plano)

1. `declare(strict_types=1);` em todo arquivo PHP novo.
2. Tipos em todos os parâmetros, retornos e propriedades.
3. Nenhum acesso a `$_GET`, `$_POST`, `$_REQUEST` ou `$_SESSION`: use o
   `Request`, Form Requests e a sessão do Laravel.
4. Nenhum SQL concatenado: Eloquent, Query Builder ou *bindings*.
5. Nenhuma classe nova em `ieducar/`. Correções no legado são permitidas;
   funcionalidades novas, não.
6. Entrada validada por Form Request; saída de API por API Resource;
   autorização por Policy.
7. Regra de negócio em Action ou em serviço de domínio, nunca em controller,
   view ou model.
8. Todo PR que toca regra de negócio traz teste Pest.
9. Frontend novo usa os componentes do design system; nada de jQuery novo.

As regras 1 a 7 serão verificadas automaticamente (seção 6).

---

## 5. Fases

As fases se sobrepõem: a Fase 0 é pré-requisito, as demais podem andar em
paralelo por contexto de domínio. As estimativas são de ordem de grandeza para
uma equipe pequena e servem para planejar, não como prazo.

### Fase 0 — Fundações e trilhos de segurança (1 a 2 meses)

Objetivo: impedir que a dívida cresça e dar visibilidade do progresso.

- Adicionar **Larastan** (PHPStan) com *baseline* do estado atual; nível 5
  para `app/` e `src/`, subindo um nível por trimestre. Código novo não pode
  entrar no *baseline*.
- Adicionar **Rector** com conjuntos para PHP 8.5 e Laravel 13, rodado em modo
  `--dry-run` no CI e aplicado por pastas em PRs dedicados.
- **Testes de arquitetura** com `pestphp/pest-plugin-arch` (já presente como
  dependência do Pest):
  - `app` e `src` não dependem de classes `cls*`, `CoreExt_*` ou `Portabilis_*`
    (com lista de exceções que só pode diminuir);
  - controllers não acessam o banco diretamente;
  - `Actions` e `Data` são `final` e `readonly`;
  - arquivos novos têm `strict_types`.
- **Painel de progresso** gerado no CI: número de páginas em
  `ieducar/intranet`, de usos de superglobais, de `->Consulta(`, de arquivos
  JS com jQuery e erros no *baseline* do PHPStan. Esses números são o
  indicador principal do plano.
- Registrar no **`openapi.json`** a API legada atual, para que ela possa ser
  substituída com segurança.
- Instalar o **Livewire 4** e criar a primeira versão do design system
  (formulário, tabela, modal, alerta, campos de data, CPF e *autocomplete*),
  com uma página de catálogo visível só em ambiente local.

Critério de saída: CI barra código novo que viole as regras da seção 4;
painel publicado; design system com os componentes equivalentes a `clsCampos`.

### Fase 1 — Segurança do legado que ainda vive (2 a 3 meses, em paralelo)

Objetivo: reduzir o risco antes de terminar a migração.

- Substituir as 97 chamadas a `->Consulta(` com concatenação por consultas
  com *bindings*, começando pelas que recebem dados de `$_GET`/`$_REQUEST`.
- Encapsular o acesso às superglobais num *helper* único que lê do `Request`
  do Laravel e aplica tipagem (`int`, `string`, `date`), e trocar os 507 usos
  por ele. Isso prepara cada tela para a migração.
- Escape de saída padronizado nas classes de renderização (`clsCampos`,
  `clsListagem`, `clsDetalhe`).
- Cabeçalhos de segurança e **Content Security Policy** em modo
  *report-only*, depois em modo bloqueante quando os scripts *inline* das telas
  migradas saírem.

Critério de saída: zero SQL concatenado com entrada do usuário; zero leitura
direta de superglobais nas páginas legadas.

### Fase 2 — Domínio e camada de aplicação (contínua, 6 a 9 meses)

Objetivo: tirar a regra de negócio das páginas e dos serviços genéricos.

Ordem sugerida, pelo peso no dia a dia das escolas e pela cobertura de testes
já existente:

1. **Matrícula e enturmação** (`EnrollmentService`, `RegistrationService`,
   `educar_matricula*`).
2. **Avaliação, notas e faltas** (`ieducar/modules/Avaliacao`,
   `RegraAvaliacao`, `FormulaMedia`, `TabelaArredondamento`): é o módulo de
   maior risco; começa com testes de caracterização das fórmulas de média e
   arredondamento antes de qualquer mudança.
3. **Turmas, séries, cursos e calendário letivo.**
4. **Pessoas** (aluno, servidor, responsáveis), incluindo DTOs com
   normalização de CPF, telefone e endereço.
5. **Escola e instituição.**

Para cada contexto:

- Extrair Actions e DTOs a partir dos métodos `Novo()/Editar()/Excluir()` das
  páginas e dos `app/Services` correspondentes.
- Criar enums para os códigos do contexto e usá-los como `casts`.
- Cobrir as Actions com testes unitários e de integração.
- Fazer as páginas legadas chamarem as Actions novas, o que já reduz a
  duplicação antes mesmo da troca de tela.

### Fase 3 — Migração das telas (contínua, 9 a 18 meses)

Objetivo: substituir as 246 páginas legadas.

Ciclo por tela:

1. Teste de caracterização (Pest + plugin de browser) da tela legada.
2. Rota Laravel nomeada e explícita em `routes/web-authenticated.php`, antes
   das rotas curinga, com Policy.
3. Componente Livewire usando o design system e as Actions da Fase 2.
4. Links do menu e redirecionamentos (`301`) da URL antiga para a nova,
   preservando favoritos dos usuários.
5. Remoção do arquivo legado e dos scripts JS que só ele usava.

A ordem segue a Fase 2 e começa pelas listagens (65 `clsListagem`) e detalhes
(51 `clsDetalhe`), que são mais simples, antes dos cadastros (97
`clsCadastro`).

### Fase 4 — API e integrações (6 meses, em paralelo à Fase 3)

- Reescrever as 38 views de `ieducar/modules/Api/Views` como controllers de
  API com Form Requests, Resources, Policies e paginação padrão, sob versão
  `api/v2`.
- Manter a API legada como camada de compatibilidade que chama as mesmas
  Actions, até o i-Diário e demais integrações migrarem.
- Publicar o `openapi.json` gerado a partir dos atributos e testar o contrato
  no CI.

### Fase 5 — Desligamento do legado

- Remover as rotas curinga `intranet/{uri}`, `module/{uri}` e `modules/{uri}`.
- Remover `ieducar/intranet/include` (`clsBanco`, `clsBase`, `clsCadastro`,
  `clsCampos`, `clsListagem`, `clsDetalhe`) e `funcoes.inc.php` depois que
  `packages/` deixar de depender deles.
- Tirar `classmap` e `include-path` do `composer.json`, ficando só PSR-4.
- Remover jQuery e os plugins copiados em `ieducar/intranet/scripts`.
- Avaliar **Laravel Octane** só nesse ponto: o legado depende de estado global
  e de `include`, o que é incompatível com um servidor de aplicação
  persistente.

---

## 6. Qualidade, observabilidade e operação

| Área | Ferramenta | Uso |
|---|---|---|
| Estilo | Pint (já existe) | mantido; regra `declare_strict_types` ligada pasta a pasta, conforme cada uma for migrada (o teste de arquitetura cobre os arquivos novos) |
| Análise estática | Larastan | *baseline* + nível crescente, obrigatório no CI |
| Refatoração automática | Rector | conjuntos PHP 8.5 / Laravel 13 |
| Arquitetura | Pest Arch | regras da seção 4 |
| Mutação | Pest Mutate | nas Actions de Avaliação e Matrícula |
| Testes de interface | Pest Browser (já existe) | caracterização das telas |
| Frontend | ESLint + Prettier + `tsc --noEmit` | código em `resources/js` |
| Acessibilidade | axe-core nos testes de browser | telas migradas |
| Erros | Honeybadger (já existe) | manter |
| Desempenho | Laravel Pulse | consultas lentas, filas e uso por tela |
| Filas | Horizon (já existe) | processos em lote |

O CI de `tests.yml` passa a ter etapas separadas e rápidas para estilo,
análise estática, arquitetura e testes unitários, antes da suíte completa com
PostgreSQL.

---

## 7. Indicadores

Medidos em todo PR e a cada push pelo painel da Fase 0
(`composer metrics`; workflow `Modernization metrics`):

| Indicador | Hoje | Meta ao fim da Fase 3 |
|---|---:|---:|
| Páginas em `ieducar/intranet/*.php` | 246 | 0 |
| Leituras de superglobais em `ieducar/` | 507 | 0 |
| Chamadas `->Consulta(` em `ieducar/` | 97 | 0 |
| Arquivos de `app/` e `src/` que usam o legado | 60 | 0 |
| Arquivos JS próprios com jQuery | 24 | 0 |
| Bibliotecas JS de terceiros versionadas | 18 | 0 |
| Arquivos com `strict_types` em `app/` + `src/` | 5 | todos os arquivos novos e migrados |
| Policies | 1 | uma por recurso exposto |
| API Resources | 1 | todos os endpoints `api/v2` |
| Erros no *baseline* do PHPStan | 940 | queda a cada trimestre |

---

## 8. Riscos e mitigação

| Risco | Mitigação |
|---|---|
| Divergência de regra de negócio entre a tela antiga e a nova (notas, médias, situação do aluno) | testes de caracterização antes da migração; *feature flag* por instituição; comparação de resultados em homologação com bases reais anonimizadas |
| Quebra dos pacotes de `packages/` e de integrações (i-Diário, Educacenso) | API e classes legadas marcadas `@deprecated` por uma versão menor antes da remoção; testes de contrato da API |
| Usuários perderem favoritos e atalhos | redirecionamentos `301` das URLs antigas; menu atualizado junto com a tela |
| Conflito com o upstream (`portabilis/i-educar`) | migração em PRs pequenos, por tela, propostos também ao upstream; nada de mudanças de formatação em massa misturadas com mudanças de comportamento |
| Plano parar no meio | cada fase entrega valor isolado (segurança, testes, telas novas); o painel torna o avanço visível |
| Equipe pequena | regras automáticas no CI fazem o trabalho de revisão repetitivo; telas simples primeiro, para formar o padrão |

---

## 9. Próximos passos

1. Discutir e aprovar este plano (este PR).
2. Abrir os PRs da Fase 0, nesta ordem: Larastan com *baseline*; testes de
   arquitetura; painel de indicadores no CI; Rector em modo *dry-run*;
   Livewire e primeiros componentes do design system.
3. Escolher uma tela piloto de listagem com baixo risco (por exemplo, uma
   listagem de cadastro auxiliar) para validar o ciclo completo da Fase 3 e
   ajustar este documento com o que for aprendido.
