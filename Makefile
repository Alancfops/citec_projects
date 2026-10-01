.PHONY: install start db-setup migrate test lint assets migrate-prod backup-prod
.DEFAULT_GOAL := install

# `make` instala todas as dependências do projeto: o Ruby da versão fixada (se usar asdf), as gems,
# o foreman (usado pelo `make start`) e gera o CSS do Tailwind. Pode rodar de novo a qualquer momento.
# O PostgreSQL é do sistema (ver README); depois rode `make db-setup`.
install:
	@command -v pg_config >/dev/null || { echo "Falta a libpq (cabeçalhos do PostgreSQL): sudo apt install libpq-dev"; exit 1; }
	@if command -v asdf >/dev/null; then asdf plugin list | grep -qx ruby || asdf plugin add ruby; asdf install ruby; fi
	@ruby -e 'exit RUBY_VERSION == File.read(".ruby-version").strip.delete_prefix("ruby-")' || { echo "Ruby $$(ruby -e 'print RUBY_VERSION') ativo, o projeto pede $$(cat .ruby-version) (ver README)."; exit 1; }
	bundle install
	@gem list foreman -i --silent || gem install foreman
	bin/rails tailwindcss:build
	@echo "Dependências instaladas. Próximo passo: make db-setup && make start"

# `make start` sobe o sistema (Rails + Tailwind em watch) em http://localhost:3000
start:
	bin/dev

# Prepara o banco local de desenvolvimento: cria se não existir, aplica as migrações e carrega os
# dados de exemplo. Pode rodar de novo sem apagar nada.
db-setup:
	bin/rails db:prepare
	bin/rails db:seed

# Aplica migrações pendentes no banco de desenvolvimento.
migrate:
	bin/rails db:migrate

# Recria o banco de teste a partir do db/schema.rb e roda a suíte (em paralelo, um banco por processo).
test:
	bin/rails db:test:prepare
	bin/rails test

lint:
	bin/rubocop

# --- Produção (no servidor, com as variáveis de ambiente do servidor; ver docs/deploy.md) ---

# Pré-compila CSS (Tailwind) e JS para public/assets. Não precisa das chaves nem do banco reais.
assets:
	RAILS_ENV=production SECRET_KEY_BASE_DUMMY=1 bin/rails assets:precompile

# Aplica migrações no banco de produção (DATABASE_URL do servidor).
migrate-prod:
	@test -n "$$DATABASE_URL" || { echo "Defina DATABASE_URL (banco de produção; ver docs/deploy.md)."; exit 1; }
	RAILS_ENV=production bin/rails db:migrate

# Cópia do banco de produção com data no nome; apaga as mais velhas que BACKUP_DIAS.
# Restaurar: pg_restore --clean --if-exists --no-owner -d "$$DATABASE_URL" <arquivo>.dump (ver docs/deploy.md).
BACKUP_DIR ?= /var/backups/citec_projetos
BACKUP_DIAS ?= 14
backup-prod:
	@test -n "$$DATABASE_URL" || { echo "Defina DATABASE_URL (banco de produção; ver docs/deploy.md)."; exit 1; }
	mkdir -p $(BACKUP_DIR)
	pg_dump --format=custom --no-owner --file=$(BACKUP_DIR)/citec-$$(date +%Y%m%d-%H%M%S).dump "$$DATABASE_URL"
	find $(BACKUP_DIR) -name 'citec-*.dump' -mtime +$(BACKUP_DIAS) -delete
