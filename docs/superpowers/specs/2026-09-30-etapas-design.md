# Etapas do projeto — design

Data: 30/09/2026 · Branch: `feat/etapas` · Status: aguardando revisão do usuário

## Objetivo

Acompanhar o andamento de cada projeto por etapas, em vez de só um status geral. Ao abrir um projeto,
o painel lateral mostra um card por etapa, cada um com o estado dela. O quadro do semestre continua
como está: a lista de projetos com o status geral.

## Decisões (confirmadas com o usuário)

1. **Cards dentro do projeto**: as etapas aparecem no painel lateral de detalhe, não como colunas no
   quadro.
2. **Cinco etapas fixas para todo projeto**, nesta ordem: Requisitos → Design → Desenvolvimento →
   Validação → Publicação. Não dá para criar, remover ou renomear etapas por projeto.
3. **Quatro estados por etapa**: Pendente → Em andamento → Em revisão → Concluída. A lista pode mudar
   no futuro, então fica definida num lugar só.
4. **O card guarda só o estado**. Não tem observação nem prazo. Mostra o nome da etapa, o estado e a
   data da última alteração.
5. **O status geral é calculado pelas etapas**, com uma exceção manual ("Não finalizado").

## Dados

Nova tabela `etapas`:

| Coluna | Tipo | Regras |
|---|---|---|
| `projeto_id` | bigint | obrigatória, FK para `projetos` com `on_delete: :cascade` |
| `nome` | string | obrigatória; check constraint: `requisitos`, `design`, `desenvolvimento`, `validacao`, `publicacao` |
| `estado` | string | obrigatória, padrão `pendente`; check constraint: `pendente`, `em_andamento`, `em_revisao`, `concluida` |
| `created_at` / `updated_at` | datetime | o `updated_at` alimenta o "atualizado em" do card |

Índice único em `(projeto_id, nome)`: no máximo uma etapa de cada tipo por projeto.

Model `Etapa` (`belongs_to :projeto`):
- `NOMES` e `ESTADOS` são constantes com os rótulos em português, no mesmo padrão de
  `Projeto::ROTULOS_STATUS`. As check constraints ficam escritas por extenso na migration (padrão
  das migrations existentes), e um teste confere que o banco aceita exatamente os valores das
  constantes. Mudar um estado depois = editar a constante + migration que troca a constraint.
- Validações de inclusão para `nome` e `estado`, e de unicidade de `nome` por projeto.

`Projeto`:
- `has_many :etapas, -> { in_order_of(:nome, Etapa::NOMES) }, dependent: :destroy`: as etapas
  sempre saem na ordem do fluxo.
- Todo projeto novo nasce com as 5 etapas (`after_create`), coerentes com o status inicial dele
  (`Etapa.estados_iniciais(status)`, mesma tabela da migração de dados abaixo). Pela tela o status
  inicial é sempre "Não iniciado" (RF08), então na prática nascem as 5 pendentes; seeds e fixtures
  que criam projetos já concluídos ganham etapas coerentes sem código extra.

## Status geral

A coluna `projetos.status` continua existindo e com os mesmos 4 valores. Os filtros, os contadores,
a ordenação e a busca do quadro dependem dela e não mudam. O que muda é quem define o valor.

**Cálculo** (`Projeto#status_pelas_etapas`):
- todas as etapas pendentes → `nao_iniciado`
- todas concluídas → `concluido`
- qualquer outra combinação → `em_andamento`

**Quando recalcula:** sempre que o estado de uma etapa muda. `Etapa` tem um `after_update` que chama
`projeto.recalcular_status!`, dentro da mesma transação, então a etapa e o status nunca ficam
dessincronizados. O recálculo lê os estados do banco (não da associação em memória) e grava só o
status (`update_columns`), sem passar pelas validações do projeto: um projeto antigo com algum
campo inválido não trava a troca de etapa.

**Exceção "Não finalizado"** (projeto abandonado ou encerrado sem terminar):
- É marcada à mão no painel. Enquanto estiver marcada, `recalcular_status!` não mexe no status, e as
  etapas continuam editáveis (o histórico fica registrado).
- Ao desmarcar, o status volta a ser o calculado pelas etapas.
- Interface do model: o atributo `Projeto#nao_finalizado=` (booleano; `true` marca, `false` volta ao
  calculado), usado pelo `update` comum. O controller deixa de aceitar `status` livre e passa a
  aceitar só `nao_finalizado`.

**Invariante:** fora do "Não finalizado", `status == status_pelas_etapas`. Os testes garantem isso.

## Projetos que já existem

Uma migration de dados cria as 5 etapas de cada projeto existente, de forma coerente com o status
atual, para que o invariante já valha no dia da migração:

| Status atual | Etapas criadas |
|---|---|
| `nao_iniciado` | todas pendentes |
| `em_andamento` | Requisitos em andamento, demais pendentes |
| `concluido` | todas concluídas |
| `nao_finalizado` | todas pendentes (o status fica "Não finalizado") |

A migration usa SQL puro (sem depender do model), é reversível (o `down` apaga as etapas) e tem teste
em `test/db/`, no mesmo padrão de `converte_finalidade_para_lista_test.rb`.

## Rotas e controller

- `resources :projetos` ganha `resources :etapas, only: :update` →
  `PATCH /projetos/:projeto_id/etapas/:id`.
- `EtapasController#update` recebe só `etapa[estado]`. Busca a etapa pelo projeto
  (`projeto.etapas.find`), para uma etapa nunca ser alterada pela URL de outro projeto.
  - Com sucesso, responde via Turbo Stream substituindo: o card da etapa, o bloco de status do painel,
    a linha do projeto no quadro (a pílula de status muda) e os contadores. Sem Turbo, redireciona para
    o projeto.
  - Com estado inválido (só acontece forjando a requisição), responde 422: via Turbo Stream mostra
    de novo o card com a mensagem de erro; sem Turbo, só o 422.
- `ProjetosController#update`: `status` sai dos parâmetros permitidos e entra `nao_finalizado`
  (booleano). O caminho "troca só de status", que renderiza `show` quando dá erro, passa a valer para
  essa troca.

## Tela (painel de detalhe)

- **No topo**, no lugar do seletor de status: a pílula do status geral, só para leitura, e um
  controle "Marcar como não finalizado" / "Retomar projeto" que envia sozinho.
- **Abaixo, a seção "Etapas"** com os 5 cards na ordem do fluxo. Cada card mostra:
  - o nome da etapa;
  - um seletor de estado colorido como os badges atuais, que envia sozinho ao trocar (reaproveita o
    Stimulus `envio-automatico`, igual ao seletor de status de hoje);
  - "atualizado em dd/mm", escondido enquanto a etapa nunca foi alterada.
- Depois vêm os campos de detalhe que já existem, sem mudança.
- **Cores dos estados:** pendente = cinza (como "Não iniciado"), em andamento = ciano (como "Em
  andamento"), concluída = verde (como "Concluído"). "Em revisão" ganha uma cor nova, amarela,
  alinhada à paleta da marca (#FFCC29). O layout e o grid dos cards ficam com o `frontend-dev`
  (`frontend-design`), respeitando o mobile-first: 1 coluna no celular e mais colunas se o painel
  tiver largura.
- **O formulário de edição** não muda: ele já não tem campo de status.

## Fixtures e seeds

- As fixtures não disparam callbacks. Por isso entra um `test/fixtures/etapas.yml` com as etapas dos
  projetos de fixture que os testes usam, coerentes com o status de cada um.
- `db/seeds.rb` cria as etapas por meio do `after_create` e ajusta alguns estados, para o dev ter
  exemplos de cada situação.

## Testes (TDD)

- **`Etapa`**: validações, unicidade por projeto, ordem pelo fluxo e constraints do banco (inserir um
  valor inválido direto no banco falha).
- **`Projeto`**:
  - nasce com 5 etapas pendentes;
  - cálculo do status em cada combinação;
  - recálculo ao salvar uma etapa;
  - trava do "Não finalizado" e `retomar!` volta ao calculado;
  - apagar o projeto apaga as etapas.
- **Migration de dados**: cada status atual gera as etapas da tabela acima, e o `down` remove.
- **`EtapasController`**:
  - update com Turbo Stream (card, status, linha, contadores);
  - update em HTML;
  - estado inválido → 422;
  - etapa de outro projeto → 404.
- **`ProjetosController`**: marcar e desmarcar "Não finalizado"; `status` enviado direto é ignorado;
  se o projeto tiver outro campo inválido, responde 422 com a mensagem e a pílula mostra o status
  que continua valendo.

## Fora do escopo

- Observação e prazo por etapa (descartados pelo usuário em 30/09/2026).
- Etapas por projeto (criar, remover, renomear) e visão em colunas no quadro.
- Importação e exportação CSV: próxima spec. A exportação vai incluir o estado de cada etapa.

## Documentação a atualizar na implementação

`docs/requisitos.md` e `docs/prd.md`: a funcionalidade sai de "Próximas funcionalidades" e vira
requisito (RF12), com as decisões acima.

---

## Revisão 2 (30/09/2026) — página do projeto e resumo no painel

Aprovado pelo usuário depois de testar a primeira versão. Sem observação por etapa (confirmado de
novo) e sem mudança no banco.

### Um endereço, duas visões
- `GET /projetos/:id` pedido pelo frame `painel` (clique na linha do quadro) → **painel de resumo**.
- `GET /projetos/:id` direto (botão "Abrir projeto", link enviado, recarregar, busca geral) →
  **página completa do projeto**, sem o quadro atrás. Substitui o comportamento antigo ("quadro com o
  painel aberto"). A edição (`/projetos/:id/edit`) não muda.

### Página completa
- Cabeçalho do app (marca + "Projetos") e o link "← Voltar ao quadro <semestre>", que mantém busca,
  filtro, ordem e página vindos da URL.
- Título do projeto. Ao lado (embaixo, no celular), uma coluna com o bloco de status (pílula + botão
  Não finalizado), os dados do projeto e o botão Editar.
- **Linha do tempo** das 5 etapas: marcador numerado por etapa, na cor do estado (✓ quando
  concluída), ligados por um traço, com nome e estado. Horizontal a partir de `md`, vertical no
  celular. Mostra "N de 5 concluídas".
- **Cards** numerados ("2 · Design") com estado, "atualizado em" e os **4 botões de estado** lado a
  lado. O atual fica destacado na cor dele (`aria-pressed="true"`) e um clique salva.

### Painel de resumo
- Bloco de status, depois "Etapas" com a **barra de progresso** ("N de 5") e a **lista compacta**:
  ponto colorido, nome e um seletor pequeno de estado que salva sozinho.
- Botão **"Abrir projeto"** (sai do frame, vai para a página completa), dados do projeto e Editar.

### Atualização
A troca de estado de uma etapa responde com Turbo Stream substituindo os blocos inteiros das etapas:
o resumo do painel (`etapas_resumo_projeto_<id>`) e o da página (`etapas_pagina_projeto_<id>`).
Também substitui o bloco de status, a linha do quadro e os contadores. Alvos que não estão na tela
são ignorados pelo Turbo. Com estado inválido (requisição forjada), os blocos voltam com a mensagem
de erro junto da etapa. Marcar ou retomar "Não finalizado" também substitui o bloco de status, que
é o que atualiza a página completa.
