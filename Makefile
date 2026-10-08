.PHONY: install start db-setup migrate test lint assets migrate-prod backup-prod
.DEFAULT_GOAL := install

PORT ?= 3001
# Porta do Postgres lida do .env (DB_PORT), para os comandos psql/createdb acharem o mesmo servidor.
PGPORT := $(shell grep -s '^DB_PORT=' .env | cut -d= -f2)
export PGPORT

# `make` (ou `make install`) deixa o projeto pronto para usar: os pacotes PHP (composer) e JS (npm), o
# .env a partir do .env.example (com a chave da aplicação), o CSS compilado e o banco de desenvolvimento
# com os dados de exemplo e de demonstração (make db-setup). Pode rodar de novo a qualquer momento. O PHP
# e o PostgreSQL são do sistema (ver README); o Postgres precisa estar rodando.
install:
	@php -r 'exit(PHP_VERSION === trim(explode(" ", file(".tool-versions")[0])[1]) ? 0 : 1);' || { echo "PHP $$(php -r 'echo PHP_VERSION;') ativo, o projeto pede o do .tool-versions (ver README)."; exit 1; }
	@php -m | grep -qx pdo_pgsql || { echo "Falta a extensão pdo_pgsql do PHP (ver README)."; exit 1; }
	composer install
	@test -f .env || { cp .env.example .env && sed -i "s/^DB_USERNAME=$$/DB_USERNAME=$$USER/" .env && php artisan key:generate; }
	npm install
	npm run build
	@$(MAKE) --no-print-directory db-setup
	@echo "Pronto: dependências instaladas e banco com dados de exemplo. Suba com: make start"

# `make start` sobe o sistema em http://localhost:3001 (servidor do Laravel + Vite recompilando o CSS ao salvar).
start:
	npx concurrently -k -n web,css -c blue,magenta "php artisan serve --port=$(PORT)" "npm run dev"

# Prepara o banco local de desenvolvimento: cria se não existir, aplica as migrações e carrega os
# dados de exemplo e de demonstração. Pode rodar de novo sem apagar nem duplicar nada.
db-setup:
	@createdb citec_development 2>/dev/null || true
	php artisan migrate --force
	php artisan db:seed --force

# Aplica migrações pendentes no banco de desenvolvimento.
migrate:
	php artisan migrate

# Roda a suíte em paralelo (um banco por processo, citec_test_test_N, criados e recriados sozinhos).
test:
	@createdb citec_test 2>/dev/null || true
	php artisan config:clear --quiet
	php artisan test --parallel

lint:
	vendor/bin/pint --test

# --- Produção (no servidor, com o .env de produção; ver docs/deploy.md) ---

# Dependências sem as de desenvolvimento, CSS compilado em public/build e caches do Laravel.
assets:
	composer install --no-dev --optimize-autoloader
	npm ci
	npm run build
	php artisan optimize

# Aplica migrações no banco de produção (o do .env do servidor).
migrate-prod:
	@grep -qx 'APP_ENV=production' .env || { echo "O .env não é o de produção (APP_ENV=production; ver docs/deploy.md)."; exit 1; }
	php artisan migrate --force

# Cópia do banco de produção com data no nome; apaga as mais velhas que BACKUP_DIAS.
# Restaurar: pg_restore --clean --if-exists --no-owner -d $(BACKUP_BANCO) <arquivo>.dump (ver docs/deploy.md).
BACKUP_DIR ?= /var/backups/citec_projetos
BACKUP_DIAS ?= 14
BACKUP_BANCO ?= citec_production
backup-prod:
	mkdir -p $(BACKUP_DIR)
	pg_dump --format=custom --no-owner --file=$(BACKUP_DIR)/citec-$$(date +%Y%m%d-%H%M%S).dump $(BACKUP_BANCO)
	find $(BACKUP_DIR) -name 'citec-*.dump' -mtime +$(BACKUP_DIAS) -delete
