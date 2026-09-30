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
- Marcar/alterar o status do projeto.
- Ao final de um semestre, iniciar um novo quadro (ex: 2027.1) sem apagar os
  projetos do quadro anterior — eles ficam no histórico.
- Buscar (sem diferenciar acento/maiúsculas), filtrar por status e ordenar a tabela
  do quadro; a tabela é paginada (50 projetos por página).
- Buscar projetos em **todos os semestres** de uma vez (página "Buscar projetos",
  `/projetos`), com o semestre de cada resultado.

### Fora de escopo por enquanto

- Link do projeto como se fosse uma "loja de aplicativos" desenvolvidos pelo setor
  (feature sugerida, mas fica para uma fase futura).

### Próximas funcionalidades (registradas em 28/09/2026, ainda não implementadas)

- **Etapas do projeto** — *confirmada, será aplicada.* Cada projeto passa por
  etapas: entrega de requisitos → design → desenvolvimento → validação →
  publicação (e possivelmente outras). Cada etapa tem o próprio status
  (ex: pendente, em andamento, finalizada). O painel lateral do projeto passa a
  mostrar o acompanhamento dessas etapas. Lista final de etapas, status de etapa
  e relação com o status geral do projeto ainda a definir.
- **Contato do desenvolvedor** — *ideia, ainda será pensada.* Registrar contato
  (ex: e-mail/telefone) dos devs responsáveis.
- **Galeria do projeto finalizado** — *ideia, ainda será pensada.* Após concluir,
  adicionar imagens do projeto: telas, logo e outros. Conversa com a vitrine de
  apps.
- **Importar/exportar CSV e Excel** — importar projetos a partir de uma planilha
  modelo (adaptando para a tabela) e exportar a tabela nesses formatos. Aguarda
  o Excel usado pelo setor, que define as colunas.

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

- **Ruby on Rails** — escolha justificada pelo perfil do sistema: CRUD interno,
  poucos usuários simultâneos, gestão de registros com status. Rails + Active
  Record cobre bem o modelo de dados relacional.
- **Banco de dados**: Postgres via **Neon** (serverless, acorda sozinho na primeira
  conexão, sem reativação manual como no Supabase). Capacidade do free tier
  (0,5 GB) avaliada como largamente suficiente mesmo em cenário de ~50
  projetos/semestre por décadas. Decisão sujeita a troca futura se necessário.
- **Sem Docker** — nem no ambiente de desenvolvimento, nem no deploy.
- **Frontend/UI**: Hotwire (Turbo + Stimulus), padrão do Rails — evita precisar de
  um frontend separado em React/Vue e de build com Node.
- **CSS**: Tailwind (via gem, sem build Node separado).
- **Autenticação**: nenhuma no MVP (ver seção "Acesso").
- **Hospedagem da aplicação**: inicialmente em servidor próprio da faculdade, com
  Puma gerenciado pelo systemd atrás de um proxy reverso (passo a passo em
  `docs/deploy.md`). Domínio e SO exatos ainda a confirmar com a faculdade.
- **Automação de tarefas**: Makefiles (ex: setup, rodar servidor, migrations,
  testes) em vez de scripts Rails/rake diretos na mão.

## Decisões em aberto

- Domínio e certificado HTTPS no servidor da faculdade (o processo de deploy já está
  definido: systemd + Puma + proxy reverso, ver `docs/deploy.md`).

## Status deste documento

Levantamento inicial de requisitos, em construção junto com o usuário.
