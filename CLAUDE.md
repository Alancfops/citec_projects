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
- Banco: PostgreSQL no Neon (São Paulo), credenciais em `.env` (branch `dev`) e `.env.test` (branch `test`), gitignored — nunca imprimir valores. `make db-setup` / `make migrate` / `make test` (suíte ~1m30s, latência remota).
- Ruby 3.3.6 (fixado em `.tool-versions`/`.ruby-version` via asdf) — 3.3.0 quebra o actionview do Rails 8.1.
