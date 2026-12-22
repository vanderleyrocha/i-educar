# Guia de contribuição

Que bom que você resolveu contribuir conosco. Obrigado! A proposta do i-Educar é
ambiciosa e precisamos de toda ajuda possível para alcançar nossos objetivos.
Neste guia vamos explicar como funcionam os nossos processos internos e como
podemos trabalhar juntos da melhor forma possível.

## Como contribuir

Existem diversas formas de contribuir com o projeto:

- [Reportando bugs](#reportando-bugs)
- [Indicando melhorias](#indicando-melhorias)
- [Pedindo recursos](#pedindo-recursos)
- [Discutindo as issues](#discutindo-as-issues)
- [Fazendo pull requests](#fazendo-pull-requests)
- [Outras formas de contribuir](#outras-formas-de-contribuir)

### Reportando bugs

Se encontrou um bug no i-Educar você pode reportá-lo usando a ferramenta de
[issues do GitHub](https://github.com/portabilis/i-educar/issues). Porém antes
de enviar seu bug é importante fazer as seguintes verificações:

1. Atualize seu repositório local no branch `master` mais recente. Talvez seu
   bug já tenha sido corrigido na versão mais recente;
2. Verifique se o bug já foi reportado por outra pessoa fazendo uma busca pelas
   issues.

Se o bug realmente não foi resolvido ou acolhido então está na hora de
[criar uma nova issue](https://github.com/portabilis/i-educar/issues/new). No
título da issue tente resumir da melhor forma o problema evitando títulos
genéricos como *"Falha no sistema"* ou *"Problemas na instalação"*. No corpo da
issue, tente seguir o seguinte formato:

```
**MENU:** Nesta seção deve ser apontado qual o menu no sistema deve ser
realizada a alteração.

**DESCRIÇÃO:** Nesta seção deve ser colocado uma descrição do problema ou
necessidade.

**OBSERVAÇÕES:** Observações em geral sobre o problema apontado.
```

Exemplo:

```
**MENU:**

i-Educar - Escola > Cadastro > Turma > Cadastrar

**DESCRIÇÃO:**

No cadastro de turmas, ao selecionar a opção Multisseriada, todas as séries
aparecem para seleção, quando deveria ser somente as da escola e curso
selecionado.

**OBSERVAÇÕES:**

Não se aplica.

```

Se possível inclua imagens ou vídeos à descrição do bug para facilitar o
processo de reprodução. Use um software como
[LICEcap](https://www.cockos.com/licecap/) para criar um gif animado de sua
tela. Informe também detalhes sobre o seu ambiente: plataforma de execução,
sistema operacional, navegador e versão, etc. Você também deve adicionar o
label **bug** à issue.

#### Nota sobre falhas de segurança

Se você encontrou alguma falha de segurança **não use as issues para reportar o
bug**. Escreva o seu report diretamente para o endereço de e-mail
`comunidade@portabilis.com.br`. Ele será analisado, validado e corrigido de
acordo com as necessidades. Pedimos que **não torne a falha pública** para
segurança de todos que utilizam a plataforma em seu estado atual.

### Indicando melhorias

Outra ótima forma de contribuir é indicando melhorias ao código do i-Educar e em
como ele está estruturado. Se você tem qualquer ideia de como podemos melhorar
alguma abordagem na solução de problemas, refatoração de código, melhoria em
algum recurso ou qualquer outra coisa relacionada, siga estes passos:

1. Certifique-se de que sua ideia já não esteja sendo abordada em nosso
   [roadmap](./README.md#roadmap-de-tecnologia);
2. Também verifique se a ideia já não está pressente em nossas
   [issues do GitHub](https://github.com/portabilis/i-educar/issues);
3. Defenda a sua ideia e explique de forma convincente porque ela deve ser
   acolhida. Eis algumas questões a considerar:
   1. Você realmente esta propondo uma ideia só ou um conjunto de ideias?
   2. Qual é o problema que sua ideia resolve?
   3. Por que sua sugestão é melhor do que o que já existe no código?
   4. Realmente vale a pena demandar tempo para implementar sua ideia dentro de
      nossas prioridades?

Tendo passado pelo crivo de todos estes questionamentos basta
[criar uma nova issue](https://github.com/portabilis/i-educar/issues/new)
descrevendo as melhorias e usando o label **melhorias**.

### Pedindo recursos

Tendo em vista o que estamos construindo junto com a comunidade, novos recursos
tem baixa prioridade no nosso fluxo. Vale a pena enviar sua sugestão de recurso
apenas se:

1. O recurso em questão resolve um problema que não é resolvido por nada que já
   exista no projeto;
2. O recurso resolve um problema real validado por pessoas que estão em contato
   direto com a utilização da plataforma: secretários, gestores, professores,
   alunos, etc.

Um exemplo de um bom recurso implementado para o i-Educar é o módulo do **censo
escolar** que visa resolver todo o processo de exportação de dados para o censo
escolar com apenas alguns cliques, otimizando de forma radical este processo que
antes poderia demorar semanas envolvendo o trabalho de muitas pessoas.

Para criar seu pedido de recurso basta
[criar uma nova issue](https://github.com/portabilis/i-educar/issues/new) usando
o label **recurso**.

### Discutindo as issues

Antes de partirmos para o código em si é muito importante discutirmos com a
comunidade como cada issue será abordada. Toda e qualquer questão deve ser
colocada em discussão para que qualquer pessoa que deseje solucionar aquele
problema tenha o máximo de informações para executar uma solução.

Idealmente todas as issues devem ter um plano de ação claro antes que qualquer
código seja escrito. Sabemos que muitas vezes isto não é possível, sendo
necessário explorar e analisar melhor o que foi indicado. Nestes casos, publique
todas as suas descobertas nas discussões indicando caminhos e recebendo o
feedback da comunidade a respeito do que está sendo proposto.

Issues que estão em processo de discussão devem receber o label **discussão**
indicando que aquela issue precisa dos inputs e feedbacks dos membros da
comunidade. Nós te encorajamos a participar o máximo possível mas fique atento
ao nosso [código de conduta](./CODE_OF_CONDUCT.md) antes de realizar qualquer
interação com os outros membros da comunidade.

### Fazendo pull requests

Depois de ter um plano de ação relativamente claro você deve estar pronto para
contribuir com código. Para isso faça um fork do i-Educar e trabalhe em cima de
um branch diferente de master implementando suas soluções. Para saber mais sobre
pull requests e como eles funcionam, veja
[este link](https://help.github.com/articles/about-pull-requests/).

Antes de abrir seu PR (pull request) certique-se que:

- O código realmente resolve um problema real (de preferência baseado em alguma
  issue levantada);
- Seu PR resolve uma issue apenas. Se você quiser fazer mais de uma coisa,
  divida em vários PRs;
- Seu código é funcional (ou algo próximo disso). Providencie testes se
  possível;
- Seu código adere às convenções do [PSR-2](https://www.php-fig.org/psr/psr-2/);
- Seus commits englobam bem as funcionalidades desenvolvidas. Evite espalhar o
  desenvolvimento de um recurso em múltiplos commits;
- Se for inevitável criar vários commits intermediários, por favor execute um
  [squash](https://git-scm.com/book/pt-br/v1/Ferramentas-do-Git-Reescrevendo-o-Hist%C3%B3rico#Achatando-um-Commit)
  antes de abrir seu PR;
- As mensagens de seus commits são claras e descrevem bem o trabalho. Para
  maiores dicas sobre como escrever mensagens de commit adequadas, veja
  [este guia](https://chris.beams.io/posts/git-commit/);
- A análise estática, os testes de arquitetura e o Rector passam sem erros (veja abaixo).

#### Análise estática

O projeto usa o [PHPStan](https://phpstan.org/) com o
[Larastan](https://github.com/larastan/larastan) para analisar `app/` e `src/`.
O CI roda a análise em todo PR (workflow `Static analysis`). Para rodar
localmente:

```bash
composer analyse
```

Os erros que já existiam quando a análise foi adotada estão registrados em
`phpstan-baseline.neon` e não bloqueiam o PR. Código novo ou alterado não pode
acrescentar erros a esse arquivo:

- Se a análise acusar um erro no código que você escreveu, corrija o código.
- Se você corrigir um erro que estava no baseline, a análise avisa que a entrada
  não é mais necessária. Nesse caso, rode `composer analyse:baseline` para
  atualizar o arquivo e inclua a mudança no PR. Confira no diff que o baseline
  só **diminuiu**.

Para ajustar a análise só na sua máquina (por exemplo, mais memória ou um nível
maior para testar), crie um `phpstan.neon` que inclua o `phpstan.neon.dist`. Ele
fica fora do Git.

#### Testes de arquitetura

Os testes em `tests/Arch` (suíte `Arch`) verificam regras de organização do
código de `app/` e `src/`. Eles rodam em poucos segundos, sem banco:

```bash
composer test:arch
```

As regras para todo código novo:

- não usar classes do legado de `ieducar/` (`clsBanco`, `CoreExt_*`,
  `Portabilis_*`, `App_Model_*`...);
- começar todo arquivo com `declare(strict_types=1);`;
- não consultar o banco (`DB`) direto nos controllers;
- não ler `env()` fora de `config/`;
- não deixar funções de depuração (`dd`, `dump`, `var_dump`...) nem `die`/`exit`;
- Actions em `src/Modules/<Contexto>/Actions` e DTOs em
  `src/Modules/<Contexto>/Data` são classes `final` e `readonly`.

O código que já existia está registrado como exceção: em
`tests/Arch/baseline/` (dependências do legado e arquivos sem `strict_types`) e
nas listas no início de `tests/Arch/ConventionsTest.php`. Essas exceções só
diminuem. Se você remover o uso do legado de um arquivo, ou acrescentar
`strict_types` a um arquivo antigo, o teste avisa: rode
`composer test:arch:baseline` (ou tire a classe da lista correspondente) e
inclua a mudança no PR.

#### Rector

O [Rector](https://getrector.com/) aponta o que pode usar recursos mais novos do
PHP (até a versão do `composer.json`) e do Laravel 13: promoção de propriedades
no construtor, `readonly`, `#[\Override]`, atributos de model e de comando,
arrow functions, entre outros. No CI ele só simula (`--dry-run`); nada é
gravado.

As mudanças que ele faria no código que já existia estão em
`rector-baseline.php` e são ignoradas. Código novo precisa estar de acordo:

```bash
composer rector            # mostra o que mudaria no seu código
composer rector:check      # o mesmo que o CI roda
```

Se o CI apontar código seu, aplique a mudança (à mão ou com
`composer rector:fix -- caminho/do/arquivo.php`) e confira o diff.

Para modernizar código antigo, faça um PR dedicado, sem misturar com mudança
de comportamento, e de preferência por pasta:

```bash
composer rector:fix -- app/Console/Commands
composer rector:baseline
```

O `rector:fix` aplica **todas** as regras, inclusive as do baseline, nos
caminhos indicados. Sem caminho, ele muda o projeto inteiro. Revise o diff e
rode os testes antes de abrir o PR.

#### Indicadores de modernização

Em todo PR, o workflow `Modernization metrics` mede o legado que falta migrar
(páginas de `ieducar/intranet`, leituras de `$_GET`/`$_POST`, SQL via
`->Consulta(`, JS com jQuery...) e o código moderno que já existe, compara com
a branch base e publica o resultado num comentário do PR. Ele não bloqueia o
merge. Para ver os números na sua máquina:

```bash
composer metrics
```

#### Design system (telas novas)

Telas novas usam os componentes Blade de `resources/views/components/ui`
(`<x-ui.input>`, `<x-ui.select>`, `<x-ui.table>`, `<x-ui.modal>`...) e, quando
precisam de interação com o servidor, componentes Livewire em `app/Livewire`.
Não use jQuery, select2 nem os plugins de `ieducar/intranet/scripts` em código
novo.

Para ver todos os componentes, com exemplos de código, compile os assets e abra
`/ui` (a página só existe com `APP_ENV=local`):

```bash
corepack yarn install
corepack yarn build      # ou corepack yarn dev, para recompilar ao salvar
```

Regras:

- **Classes do Tailwind sempre com o prefixo `tw:`** (`tw:flex`, `tw:bg-aco`).
  O CSS das telas antigas é global, e o prefixo evita colisões.
- **Só as cores do design system** (`aco`, `tinta`, `nevoa`, `erro`...). A
  paleta padrão do Tailwind está desligada. Os contrastes estão no catálogo.
- **Todo campo tem rótulo** (`label`). Use `hint` para instruções e deixe o
  erro com o componente: ele liga rótulo, ajuda e erro ao campo para leitores
  de tela.
- **Valide no servidor** (Form Request ou `rules()` do Livewire). Para CPF, use
  `App\Rules\Cpf`.
- Teste a tela com o teclado (Tab, Enter, Esc) e a 360 px de largura.

Caso seu PR não atenda a uma destas demandas ele poderá ser fechado. Isto inclui
PRs que tentam resolver problemas reais mas que contém código cheio de erros ou
soluções incompletas. Para que a nossa lista de PRs não fique poluída,
dificultando o trabalho de outros membros da comunidade que podem ajudar
revisando as mudanças, pedimos que PRs sejam abertos quando sua solução estiver
a mais completa possível. Por isso é imprescindível usar a discussão nas issues
para a criação de soluções mais assertivas.

#### Sobre mudanças cosméticas

PRs que realizam apenas mudanças cosméticas como remoção de espaços em branco,
ajustes de indentação, etc., não serão aceitos. Nós valorizamos um código bem
escrito e queremos padronizar nossas práticas, mas PRs que não entregarem
nenhuma melhoria na estabilidade, funcionalidade, testabilidade do projeto ou
compatibilidade com os padrões sendo adotados (PSR-2) serão fechados. Para
entender melhor sobre esta decisão veja
[esta discussão](https://github.com/rails/rails/pull/13771#issuecomment-32746700).

### Outras formas de contribuir

Se você não trabalha com código mas quer ajudar o i-Educar, existe muitas outras
formas de contribuir:

- Ajude com a documentação do projeto (mais informações em breve);
- Fale sobre o i-Educar nas suas redes sociais, blogs, etc. Espalhe a palavra;
- Organize eventos e dê palestras sobre o i-Educar;
- Crie material promocional como apresentações, screencasts, mídia para
  compartilhamento em redes sociais, etc;
- Viu alguma discussão que te interessa e onde você pode acrescentar mesmo sem
  conhecimento técnico? Não se acanhe e participe também nas issues do GitHub.

Pensou em alguma outra forma de contribuir? Compartilha com a gente! Escreva
para `comunidade@portabilis.com.br` e conte sua história.

# Créditos

Este documento foi escrito com o auxílio de outros documentos similares
utilizados em outras comunidades. Destacamos:

- [Metabase](https://github.com/metabase/metabase/blob/master/docs/contributing.md)
- [Ghost](https://docs.ghost.org/v1/docs/contributing)
- [Ember.js](https://github.com/emberjs/ember.js/blob/master/CONTRIBUTING.md)
- [Ruby on Rails](https://github.com/rails/rails/blob/master/CONTRIBUTING.md)
- [Propostas de William Espindola](https://github.com/portabilis/i-educar/issues/201)

... dentre outros!
