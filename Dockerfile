# syntax=docker/dockerfile:1
# Imagem de produção do Gerenciador de Projetos (Coolify). Ver docs/deploy.md.
# Um container só: nginx + PHP-FPM (imagem serversideup/php), ouvindo HTTP na porta 8080.
# O TLS fica na Cloudflare e no proxy do Coolify; o banco é um recurso PostgreSQL separado do Coolify.

# --- 1. CSS/JS: Tailwind + Vite geram public/build (o Node não vai para a imagem final) ---
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
# O Tailwind lê as classes das views e de app/ (resources/css/app.css: @source).
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
RUN npm run build

# --- 2. Aplicação: PHP 8.4 + nginx ---
FROM serversideup/php:8.4-fpm-nginx

USER root
# Além das que a imagem já traz (pdo_pgsql, zip, mbstring, opcache...): intl, bcmath e gd (logo no PDF exportado).
RUN install-php-extensions intl bcmath gd
# Cria as pastas de storage/ no volume persistente antes das automações do Laravel (50-...).
COPY docker/entrypoint.d/45-pastas-storage.sh /etc/entrypoint.d/45-pastas-storage.sh
RUN chmod 755 /etc/entrypoint.d/45-pastas-storage.sh
USER www-data

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi

# Configuração da imagem (todas podem ser sobrescritas nas variáveis do Coolify).
ENV PHP_OPCACHE_ENABLE=1 \
    # Anexos de até 20 MB e .zip de até 30 MB, com folga para o resto do formulário (PHP e nginx com o mesmo limite).
    PHP_UPLOAD_MAX_FILE_SIZE=35M \
    PHP_POST_MAX_SIZE=36M \
    NGINX_CLIENT_MAX_BODY_SIZE=36M \
    # IP real do visitante: o nginx confia nas faixas da Cloudflare e nas redes privadas (Traefik)
    # e lê o CF-Connecting-IP. Os limites de tentativas do login dependem disso.
    TRUSTED_PROXY=cloudflare \
    # Na subida do container: storage:link, espera o banco, migrate --force e optimize (caches).
    AUTORUN_ENABLED=true \
    # Health check do container: a rota /up do Laravel (responde 200 quando a aplicação sobe).
    HEALTHCHECK_PATH=/up

EXPOSE 8080
