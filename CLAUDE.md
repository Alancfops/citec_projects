# CLAUDE.md

## Projeto
Gerenciador de Projetos — CITEC (setor de Inovação/Tecnologia da CESMAC). Rails 8.1 MVP em desenvolvimento — `docs/requisitos.md` e `docs/prd.md` são a fonte de verdade de escopo/stack.

## Onde procurar
- Frontend (views, Tailwind, Stimulus) → skill `frontend-citec` / subagente `frontend-dev`.
- Backend (models, controllers, migrations) → skill `backend-citec` / subagente `backend-dev`.
- Fim de sessão de trabalho → `/session` (loga localmente em `.claude/sessions/`, gitignored, nunca commitar).

## Git
- Remoto: `git@github.com:Alancfops/citec_projects.git`.
- Fluxo: features saem de `develop` (`feat/<nome>`) e voltam para ela por merge `--no-ff` quando o papel da branch termina. `main` só recebe `develop` em marcos estáveis.

## Ambiente
- `pip install` falha globalmente nesta máquina (PEP 668, ambiente gerenciado externamente) — usar venv para ferramentas Python pontuais (ex: análise de imagem/cor).
- Sem ImageMagick/PIL pré-instalado — instalar Pillow numa venv se precisar analisar imagem de novo.
- Banco: PostgreSQL 16 local na **porta 5433** (a 5432 é de outro serviço), superusuário `alan` via socket, sem senha; `PGPORT=5433` em `.env` **e** `.env.test` (o dotenv não lê o `.env` nos testes). Bancos `citec_development`/`citec_test`; `make db-setup` / `make migrate` / `make test` (paralelo, ~10 s). Produção também em Postgres próprio no servidor (`docs/deploy.md`). Saímos do Neon em 30/09/2026 — as credenciais antigas estão em `.env.neon`/`.env.test.neon` (gitignored, nunca imprimir).
- Ruby 3.3.6 (fixado em `.tool-versions`/`.ruby-version` via asdf) — 3.3.0 quebra o actionview do Rails 8.1.
