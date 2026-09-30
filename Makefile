.PHONY: install start db-setup migrate test lint assets migrate-prod
.DEFAULT_GOAL := install

# `make` instala as dependências
install:
	bundle install

# `make start` sobe o sistema (Rails + Tailwind em watch) em http://localhost:3000
start:
	bin/dev

# Prepara o banco de desenvolvimento (branch "dev" no Neon, que já existe — nada a criar):
# aplica as migrações e carrega os dados de exemplo. Pode rodar de novo sem apagar nada.
db-setup: migrate
	bin/rails db:seed

# Aplica migrações pendentes. Tarefas db:* usam a conexão direta (lib/tasks/conexao_direta.rake).
migrate:
	bin/rails db:migrate

# Recarrega db/schema.rb no branch "test" do Neon e roda a suíte.
test:
	RAILS_ENV=test bin/rails db:schema:load
	bin/rails test

lint:
	bin/rubocop

# --- Produção (no servidor, com as variáveis de ambiente do servidor; ver docs/deploy.md) ---

# Pré-compila CSS (Tailwind) e JS para public/assets. Não precisa das chaves nem do banco reais.
assets:
	RAILS_ENV=production SECRET_KEY_BASE_DUMMY=1 bin/rails assets:precompile

# Aplica migrações no branch "production" do Neon. Exige a URL direta: a pooled quebra o lock de migração.
migrate-prod:
	@test -n "$$DATABASE_URL_UNPOOLED" || { echo "Defina DATABASE_URL_UNPOOLED (conexão direta do branch production do Neon)."; exit 1; }
	RAILS_ENV=production bin/rails db:migrate
