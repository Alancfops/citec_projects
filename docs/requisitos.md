# Gerenciador de Projetos — CITEC

## Contexto

O setor de inovação e tecnologia da faculdade mantém, hoje, o controle dos projetos
de cada semestre em um quadro físico (whiteboard). Nele constam:

- Nome do projeto
- Professor/cliente que solicitou (docente ou setor)
- Aluno que participa do pedido/solicitação
- Aluno(s) desenvolvedor(es) responsável(is) (curso de Sistemas de Informação)
- Curso/setor solicitante (ex: Odontologia, Financeiro, Marketing...)
- Finalidade (ex: mestrado, pós-graduação, uso interno...) — no sistema, lista fixa (ver
  "Modelo de dados")

Há também uma planilha complementar com o orientador de cada projeto.

## Objetivo

Substituir/complementar o quadro físico por um gerenciador web interno, permitindo
cadastrar, visualizar, editar e acompanhar o status de cada projeto, organizados por
semestre.

## Funcionalidades (MVP)

- Listar projetos organizados por **quadros de semestre** (ex: quadro "2026.2",
  quadro "2027.1"...). O quadro do semestre vigente é o padrão exibido; deve ser
  possível navegar entre quadros de semestres diferentes.
- Cadastrar novo projeto (sem limite de quantidade por semestre).
- Clicar em um projeto específico para ver/editar seus dados.
- Acompanhar o projeto por **etapas**: Requisitos → Design → Desenvolvimento →
  Validação → Publicação (fixas para todo projeto), cada uma com o próprio estado
  (Pendente, Em andamento, Em revisão, Concluída) e a data da última alteração. O
  painel lateral mostra um resumo com barra de progresso e troca rápida; o botão
  "Abrir projeto" leva à página do projeto, com a linha do tempo das etapas.
- O status geral do projeto é **calculado pelas etapas** (todas pendentes = Não
  iniciado; todas concluídas = Concluído; senão Em andamento). "Não finalizado" é
  marcado à mão e trava o cálculo até o projeto ser retomado.
- Ao final de um semestre, iniciar um novo quadro (ex: 2027.1) sem apagar os
  projetos do quadro anterior — eles ficam no histórico.
- Buscar (sem diferenciar acento/maiúsculas), filtrar por status e ordenar a tabela
  do quadro; a tabela é paginada (50 projetos por página).
- Buscar projetos em **todos os semestres** de uma vez (página "Buscar projetos",
  `/projetos`), com o semestre de cada resultado.

### Fora de escopo por enquanto

- Link do projeto como se fosse uma "loja de aplicativos" desenvolvidos pelo setor
  (feature sugerida, mas fica para uma fase futura).

### Próximas funcionalidades (registradas em 28/09 e 30/09/2026, ainda não implementadas)

- **Designer responsável** — *sugestão da apresentação (30/09/2026).* Registrar
  quem fez a prototipagem no Figma (análogo aos devs responsáveis).
- **Prazos** — *sugestão (30/09/2026), formato ainda a pensar* (prazo do projeto?
  por etapa? alertas de atraso?).
- **Observação — implementada em 06/10/2026, por projeto** (não por etapa): texto
  livre opcional (até 2.000 caracteres), editável direto na janela do projeto e na
  página dele, também no formulário e nas planilhas de importação/exportação.
- **Papéis de acesso** — *sugestão (30/09/2026), a desenhar.* Separar quem só
  visualiza (ex: alguém de fora que quer ver como está um projeto — sem editar
  nada), a equipe (edita tudo) e os estagiários (só algumas funções). Exige
  **login**, que estava fora do MVP (acesso por link) — é a mudança de maior
  impacto das sugestões e deve ser planejada antes das outras que dependam dela.
- **Contato do desenvolvedor** — *ideia, ainda será pensada.* Registrar contato
  (ex: e-mail/telefone) dos devs responsáveis.
- **Galeria do projeto finalizado** — *ideia, ainda será pensada.* Após concluir,
  adicionar imagens do projeto: telas, logo e outros. Conversa com a vitrine de
  apps.
- **Importar/exportar CSV, Excel e PDF — implementado em 06/10/2026.** Exporta os
  projetos do semestre (com a busca/filtro da tela) em CSV, Excel e PDF. Importa
  CSV/Excel com prévia antes de gravar; as colunas são reconhecidas pelo nome e
  aceitam o layout da planilha que o setor já usa ("Projetos TCC 2026 - 2026.1.csv":
  professora com "(aluno X)", devs com "e"; Categoria, Contato e Resumo são
  ignoradas). Um segundo modelo de planilha ainda pode chegar e pedir ajuste.

- **Filtro por finalidade e transferência entre semestres — implementados em 06/10/2026.**
  O quadro filtra por uma ou várias finalidades (inclusive "não informada"). Um projeto
  pode ser transferido para outro semestre pela janela dele: leva etapas, status e
  observação, e passa a mostrar "Transferido de AAAA.N" (tabela, kanban, janela, busca
  e planilha exportada). A página própria do projeto saiu (redundante com a janela);
  o endereço antigo abre a janela no quadro do semestre do projeto.

## Modelo de dados — Projeto

| Campo | Descrição |
|---|---|
| Nome do projeto | Título do projeto |
| Professor/cliente | Quem solicitou (docente ou setor) |
| Aluno solicitante | Aluno que participa do pedido |
| Dev(s) responsável(is) | Aluno(s) desenvolvedor(es) (S.I.) |
| Curso/setor solicitante | Ex: Odontologia, Financeiro, Marketing |
| Finalidade | Opcional. Lista fixa: TCC, Mestrado, Pós-graduação, Uso interno ou Outro — com "Outro", um texto livre (obrigatório) diz qual |
| Orientador | Vem da planilha complementar hoje usada |
| Semestre | Ex: "2026.2" — define a qual quadro o projeto pertence |
| Status | Ver abaixo |

## Status do projeto

- **Não iniciado** — padrão ao criar um projeto
- **Em andamento**
- **Concluído**
- **Não finalizado**

## Acesso

Sem autenticação no MVP. Acesso via link direto, usado apenas pelos funcionários
do setor — não há tela de login. Autenticação fica como possível evolução futura
caso o link circule além do público pretendido.

## Stack

- **Laravel (PHP)** — trocado pelo usuário em 06/10/2026 (antes: Ruby on Rails).
  Atende o mesmo perfil: CRUD interno, poucos usuários simultâneos, gestão de
  registros com status; Eloquent cobre bem o modelo de dados relacional.
- **Banco de dados**: **PostgreSQL próprio**, instalado direto na máquina de
  desenvolvimento e no servidor da faculdade (sem serviço externo). Backup diário
  com `pg_dump` no servidor. Substituiu o Neon em 30/09/2026 por decisão do usuário.
- **Sem Docker** — nem no ambiente de desenvolvimento, nem no deploy.
- **Frontend/UI**: Blade + Livewire (com Alpine.js, que vem junto) — telas
  renderizadas no servidor e interativas sem um frontend separado em React/Vue.
- **CSS**: Tailwind, compilado pelo Vite (Node/npm só como ferramenta de build).
- **Autenticação**: nenhuma no MVP (ver seção "Acesso").
- **Hospedagem da aplicação**: inicialmente em servidor próprio da faculdade, com
  PHP-FPM atrás de um servidor web (nginx), gerenciados pelo systemd (passo a passo em
  `docs/deploy.md`). Domínio e SO exatos ainda a confirmar com a faculdade.
- **Automação de tarefas**: Makefiles (ex: setup, rodar servidor, migrations,
  testes) em vez de comandos `artisan`/`composer`/`npm` diretos na mão.

## Decisões em aberto

- Domínio e certificado HTTPS no servidor da faculdade (o processo de deploy já está
  definido: nginx + PHP-FPM, ver `docs/deploy.md`).

## Status deste documento

Levantamento inicial de requisitos, em construção junto com o usuário.
