.PHONY: install start db-setup migrate test lint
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
