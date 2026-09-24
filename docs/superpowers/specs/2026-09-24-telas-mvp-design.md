# Design — Telas do MVP (Gerenciador de Projetos CITEC)

**Data:** 2026-09-24
**Status:** aprovado em conversa; o usuário valida no localhost e ajusta depois
**Fontes:** `docs/requisitos.md`, `docs/prd.md`, modelo UML do `README.md`, foto do quadro físico "PROJETOS 2026."

## Contexto de uso

- A maior parte do uso é no **computador** dos funcionários do setor, mas a tela também precisa funcionar bem no **celular**. O layout é pensado para desktop sem perder o mobile-first do Tailwind: o estilo sem prefixo funciona no celular e os prefixos `md:`/`lg:` ampliam para telas maiores.
- A referência visual é o quadro físico: uma **planilha** com título grande, cabeçalho de colunas e linhas separadas por réguas azuis horizontais.
- A paleta e as regras de contraste seguem `.claude/skills/frontend-citec/SKILL.md`.

## Telas

O app tem uma rota principal, que é o quadro, e um painel lateral para detalhe, edição e cadastro. Não há outras páginas.

### 1. Quadro do semestre (`/` → quadro vigente, `/quadros/:id`)

- **Cabeçalho do app:** logo `docs/logo-cesmac-citec.png` à esquerda, sobre uma faixa branca com uma borda inferior fina em `primary`.
- **Título:** "PROJETOS" seguido do **seletor de semestre** ("2026.2 ▾"). À direita fica o botão **"+ Novo projeto"**, com `bg-primary text-white`.
- **Barra de ferramentas:**
  - Uma **busca por texto** que procura em nome do projeto, professor/cliente e dev(s). A busca espera a pessoa parar de digitar por um instante (Stimulus) antes de filtrar.
  - **Filtros de status:** Todos · Não iniciado · Em andamento · Concluído · Não finalizado. Cada filtro mostra o contador do semestre.
  - Busca, filtro e ordenação ficam na URL (`?q=&status=&sort=&dir=`) e são aplicados **no servidor**, com a tabela carregada dentro de um Turbo Frame.
- **Tabela em estilo planilha**, com as colunas **Nome do projeto · Professor/cliente · Dev(s) · Status**:
  - As colunas não mostradas aqui (aluno solicitante, curso/setor, finalidade, orientador) aparecem **só no detalhe**. Não há sigla de curso na tabela.
  - O cabeçalho usa texto `primary` em semibold. Os cabeçalhos são clicáveis para **ordenar** (↕, e ↑/↓ na coluna ativa).
  - As linhas ficam em fundo branco, separadas por uma régua `border-primary-200`, como as linhas azuis do quadro. Não há cara de card.
  - O nome quebra linha em no máximo 2 linhas (`line-clamp-2`).
  - Campo vazio aparece como "—" em `text-gray-400`. Dev vazio é comum.
  - A **linha inteira é clicável**, com hover em `bg-primary-50`, e abre o painel de detalhe. Ela também é navegável por teclado: é um link com foco visível.
- **Pílulas de status**, com cores dentro da paleta e contraste AA:
  - Não iniciado: `bg-gray-100 text-gray-700`
  - Em andamento: `bg-secondary-100 text-secondary-800`
  - Concluído: `bg-primary-100 text-primary-700`
  - Não finalizado: `bg-accent-100 text-accent-800`
- **Estado vazio:** quando o semestre não tem projetos, a tela mostra "Nenhum projeto neste semestre" e um botão "+ Novo projeto". Quando busca ou filtro não encontram nada, mostra "Nenhum projeto encontrado" e um link para limpar os filtros.
- **Celular** (abaixo de `md`):
  - Cada linha vira um bloco empilhado: o nome em cima, com professor e dev em texto menor embaixo e a pílula de status à direita.
  - Os filtros viram uma faixa com rolagem horizontal.
  - "+ Novo projeto" fica em largura total abaixo do título.

### 2. Painel de detalhe (`/projetos/:id`)

- Abre pela **direita**, com cerca de 420–480px no `md:+`, e ocupa a **tela inteira no celular**. A tabela continua atrás, sem recarregar.
- É implementado como Turbo Frame `painel`. A URL muda com `data-turbo-action="advance"`, então dá para copiar o link. Se o link for aberto direto, a página renderiza o quadro do semestre do projeto com o painel já aberto.
- Fecha com ✕, `Esc` ou clique no fundo (Stimulus). Ao fechar, a URL volta para a do quadro.
- **Topo:** nome do projeto, semestre e o **seletor de status**. Mudar o status salva **na hora**, sem precisar entrar em Editar. Isso atualiza a pílula da linha na tabela e os contadores via Turbo Stream.
- **Corpo:** pares rótulo/valor, nesta ordem: Curso/setor solicitante, Professor/cliente, Aluno solicitante, Dev(s) responsável(is), Finalidade, Orientador. Campo vazio aparece como "—".
- **Rodapé:** botão **Editar**.

### 3. Formulário (edição e cadastro, dentro do painel)

- **Editar** troca o conteúdo do painel pelo formulário, dentro do mesmo frame. Os botões são **Salvar** (primary) e **Cancelar**, que volta para a leitura.
- O formulário tem uma coluna só, com inputs em largura total e todos os campos do projeto.
- **Nome é obrigatório.** Os erros de validação aparecem embaixo de cada campo, com resposta `422` e o formulário re-renderizado no painel.
- **Dev(s):** um campo de texto livre separado por vírgula ("Ana, João"). No banco vira uma lista (`devs_responsaveis`, array), como no UML.
- **"+ Novo projeto"** abre o painel já no formulário vazio. O semestre vem do quadro selecionado e o status começa como "Não iniciado" (RF08). Ao salvar, a linha é inserida na tabela via Turbo Stream e o painel mostra o detalhe do projeto novo.
- **Sem exclusão de projeto no MVP**, porque não está nos requisitos.

### 4. Seletor e virada de semestre

Esta seção usa os padrões recomendados. O usuário vai revisar no localhost.

- O **dropdown do semestre** lista os quadros do mais novo para o mais antigo. O quadro **vigente** é o mais recente e fica marcado com ✓. Escolher um quadro navega para `/quadros/:id`.
- No fim da lista fica o item **"+ Novo semestre (2027.1)"**, que sugere o semestre seguinte ao mais recente (`.1 → .2`, `.2 → (ano+1).1`). Antes de criar, o app pede confirmação: "Criar quadro 2027.1? Os projetos de 2026.2 continuam no histórico."
- O quadro novo nasce vazio e vira o padrão da rota `/`. Os quadros antigos continuam intactos (RF09).
- Quadros antigos são **editáveis** como qualquer outro, porque os requisitos não pedem bloqueio. Um aviso discreto no topo informa quando o quadro aberto não é o vigente, junto com um link "Ir para o vigente".
- **Primeiro uso:** se não existir nenhum quadro, o app cria automaticamente o quadro do semestre da data atual. De janeiro a junho é `.1`, de julho a dezembro é `.2`. Isso evita uma tela vazia sem saída.

## Fase 1: dados mockados (decisão de 2026-09-24)

Por decisão do usuário, as telas são construídas **primeiro com dados em memória**, e o banco fica para depois. O motivo é que ainda não existe Postgres local nem conta no Neon.

- **Sem Active Record:** o app é gerado com `rails new --skip-active-record`.
- **`Quadro` e `Projeto` são ActiveModel** e guardam os dados num store em memória (`DadosMock`). A semente vem dos projetos reais da foto do quadro "PROJETOS 2026."
- **A interface pública é a mesma que os models reais terão:** `Quadro.vigente!`, `Quadro#projetos`, `Projeto.filtrar(...)`, `#save`, `#update` e `#persisted?`. Controllers, views e testes de integração não precisam mudar quando o mock for trocado por Active Record e Postgres.
- **Os dados se perdem ao reiniciar o servidor.** Isso é aceitável porque serve só para validar as telas.
- **Fase 2 (backend):** adicionar Active Record com `pg`, migrations e o `database.yml`, e reimplementar `Quadro` e `Projeto` como models Active Record, conforme a seção abaixo.

## Backend definitivo (fase 2)

A parte de backend fica com o subagente `backend-dev`, usando TDD e Minitest.

- **Modelos**, seguindo o UML do README:
  - `Quadro(semestre:string, único, formato AAAA.N)`, que tem muitos `Projeto`.
  - `Projeto`, com os campos do UML e `enum :status` (`nao_iniciado` como padrão). Os `devs_responsaveis` são um array de strings no Postgres.
- **Rotas e controllers:**
  - `quadros#show`, também usado como root para o quadro vigente, com busca, filtro e ordenação.
  - `quadros#create`, para a virada de semestre.
  - `projetos#show/new/create/edit/update`, aninhados ao quadro quando o projeto é criado.
  - A troca de status usa o próprio `update`.
- **Strong params** explícitos. A ordenação usa uma lista fixa de colunas permitidas, sem interpolar `sort` direto no SQL.

## Fora de escopo

Excluir projeto, autenticação, "loja de aplicativos", levar projetos pendentes para o semestre novo e bloquear edição de quadros antigos.

## Testes

- **Backend:** testes de model (validações, enum, sugestão do próximo semestre) e de controller/integração (filtros, ordenação, criar e editar, 422 em caso de erro).
- **Frontend:** testes de integração com Turbo cobrindo os fluxos principais (abrir detalhe, trocar status, criar projeto). Depois, validação manual do usuário no localhost, no desktop e no celular.
