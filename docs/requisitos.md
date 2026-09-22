# Gerenciador de Projetos — CITEC

## Contexto

O setor de inovação e tecnologia da faculdade mantém, hoje, o controle dos projetos
de cada semestre em um quadro físico (whiteboard). Nele constam:

- Nome do projeto
- Professor/cliente que solicitou (docente ou setor)
- Aluno que participa do pedido/solicitação
- Aluno(s) desenvolvedor(es) responsável(is) (curso de Sistemas de Informação)
- Curso/setor solicitante (ex: Odontologia, Financeiro, Marketing...)
- Finalidade (ex: mestrado, pós-graduação, uso interno...)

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

### Fora de escopo por enquanto

- Link do projeto como se fosse uma "loja de aplicativos" desenvolvidos pelo setor
  (feature sugerida, mas fica para uma fase futura).

## Modelo de dados — Projeto

| Campo | Descrição |
|---|---|
| Nome do projeto | Título do projeto |
| Professor/cliente | Quem solicitou (docente ou setor) |
| Aluno solicitante | Aluno que participa do pedido |
| Dev(s) responsável(is) | Aluno(s) desenvolvedor(es) (S.I.) |
| Curso/setor solicitante | Ex: Odontologia, Financeiro, Marketing |
| Finalidade | Ex: mestrado, pós-graduação, uso interno |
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
- **Hospedagem da aplicação**: inicialmente em servidor próprio da faculdade.
  Detalhes (SO, processo de deploy, domínio) ainda a decidir.
- **Automação de tarefas**: Makefiles (ex: setup, rodar servidor, migrations,
  testes) em vez de scripts Rails/rake diretos na mão.

## Decisões em aberto

- Detalhes da hospedagem no servidor da faculdade (deploy sem Docker: systemd +
  Puma, Capistrano, ou outro processo).

## Status deste documento

Levantamento inicial de requisitos, em construção junto com o usuário.
