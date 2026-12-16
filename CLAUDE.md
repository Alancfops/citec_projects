# CLAUDE.md

## Projeto
Gerenciador de Projetos — CITEC (setor de Inovação/Tecnologia da CESMAC). MVP em Laravel 13 + Livewire 4 (PHP 8.4), reescrito a partir da versão Rails em 06/10/2026 — `docs/requisitos.md` e `docs/prd.md` são a fonte de verdade de escopo/stack.

## Onde procurar
- Frontend (views Blade, Tailwind, Alpine) → skill `frontend-citec` / subagente `frontend-dev`.
- Backend (models, componentes Livewire, rotas, migrations) → skill `backend-citec` / subagente `backend-dev`.
- Divisão de trabalho (desde 17/11/2026): todo código de backend vai para o `backend-dev` e todo código de frontend para o `frontend-dev`, inclusive mudanças pequenas. Os dois rodam um depois do outro, nunca em paralelo, porque usam os mesmos bancos de teste. A conversa principal escreve a especificação, revisa o que voltou, roda a suíte e cuida do git e da documentação.
- Registro de software, API do Hub de Aplicativos (`docs/api.md`) e Fotos do Hub: fora da primeira versão desde 04/12/2026, guardados só na branch `feat/registro`; o schema continua no banco, sem uso.
- Fim de sessão de trabalho → `/session` (loga localmente em `.claude/sessions/`, gitignored, nunca commitar).

## Git
- Remoto: `git@github.com:Alancfops/citec_projects.git`.
- Fluxo: features saem de `develop` (`feat/<nome>`) e voltam para ela por merge `--no-ff` quando o papel da branch termina. `main` só recebe `develop` em marcos estáveis.

## Ambiente
- `pip install` falha globalmente nesta máquina (PEP 668, ambiente gerenciado externamente) — usar venv para ferramentas Python pontuais (ex: análise de imagem/cor).
- Sem ImageMagick/PIL pré-instalado — instalar Pillow numa venv se precisar analisar imagem de novo.
- Banco: PostgreSQL 16 local na **porta 5432**, superusuário `alan` via socket, sem senha; `DB_PORT=5432` no `.env` (os testes usam o mesmo `.env`, só trocam o banco no `phpunit.xml`). Bancos `citec_development`/`citec_test`; `make db-setup` / `make migrate` / `make test` (paralelo). Produção: Coolify com build pack **Railpack** (`Caddyfile`, `php.ini`, `start-container.sh`, `mise.toml` na raiz; migrações rodam na subida) + Cloudflare + Resend, banco PostgreSQL do Coolify (`docs/deploy.md`). A `main` fica **sem** `Dockerfile`/`.dockerignore`/`docker/` (só na `develop`): a cada merge em `main`, manter a remoção. Os alvos `assets`/`migrate-prod`/`backup-prod` do Makefile são do deploy antigo. O Neon foi abandonado e apagado em 30/09/2026.
- PHP 8.4.26 fixado em `.tool-versions`, compilado à mão em `~/.asdf/installs/php/8.4.26` com `zip` e `gd` (só PNG/JPEG: `libfreetype-dev`/`libwebp-dev` não instalaram) e **sem sqlite** — o plugin asdf-php exige extensões que não compilam aqui. O build fica em `/tmp/.../scratchpad/phpbuild` só durante a sessão; para recompilar, baixar o fonte de php.net e repetir o `./configure` com `--with-zip --enable-gd --with-jpeg`. Fora da pasta do projeto o shim não acha a versão — use o caminho completo ou `PATH=~/.asdf/installs/php/8.4.26/bin:$PATH`.
- Limite de envio do PHP local (anexos de até 20 MB; .zip até 30 MB) em `~/.asdf/installs/php/8.4.26/conf.d/uploads.ini` (`upload_max_filesize=35M`, `post_max_size=36M`); recompilar o PHP perde esse arquivo. Produção: `docs/deploy.md`.
- Servidor de dev na **porta 3001** (a 3000 é de outro projeto local).
