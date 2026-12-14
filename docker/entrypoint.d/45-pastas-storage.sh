#!/bin/sh
# storage/ é um volume persistente no Coolify (anexos, sessões, logs). Um volume novo pode vir vazio:
# recria a estrutura que o Laravel espera antes das automações (migrate/optimize).
set -e
cd "${APP_BASE_DIR:-/var/www/html}"
mkdir -p storage/app/private/anexos storage/app/public \
  storage/framework/cache/data storage/framework/sessions storage/framework/views \
  storage/logs
