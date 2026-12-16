#!/bin/bash
# Início do container (Railpack), no lugar do padrão do Railpack para Laravel
# (https://github.com/railwayapp/railpack/blob/main/core/providers/php/start-container.laravel.sh). Mudanças:
# - cria as pastas de storage/: ele é um volume persistente no Coolify (anexos, sessões, cache) e um volume
#   novo pode vir vazio (sem storage/framework/sessions, ninguém consegue entrar);
# - config:clear antes do migrate (ver abaixo).
set -e
cd /app

mkdir -p storage/app/private/anexos storage/app/public \
  storage/framework/cache/data storage/framework/sessions storage/framework/views \
  storage/logs bootstrap/cache

# O build do Railpack deixa o config:cache feito sem as variáveis de produção (banco = sqlite): apaga antes de
# migrar, senão o migrate usa a configuração do build. (Não o optimize:clear: ele roda o cache:clear ainda com
# a configuração do build carregada.) O optimize, no fim, refaz todos os caches com as variáveis de produção.
php artisan config:clear

# Migração que falha impede o container de subir (o Coolify mantém a versão anterior no ar).
if [ "$RAILPACK_SKIP_MIGRATIONS" != "true" ]; then
  echo "Running migrations ..."
  php artisan migrate --force
fi

php artisan storage:link
php artisan optimize

echo "Starting Laravel server ..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1
