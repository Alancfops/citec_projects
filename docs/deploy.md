# Arquitetura e deploy — Coolify + Cloudflare

Este documento descreve **o Gerenciador de Projetos da CITEC na primeira versão**: como ele é montado (backend e
frontend) e como sobe em produção no **Coolify**, com o domínio atrás da **Cloudflare**.

> **Estado (14/12/2026):** tudo pronto para o primeiro deploy, mas nada foi executado no servidor ainda. O projeto
> continua recebendo mudanças pequenas: o fluxo previsto é *push na branch de produção → o Coolify reconstrói a imagem
> e sobe a versão nova sozinho* (seção 7).

## 1. Escopo: o sistema, sem a API

O deploy é **só do gerenciador** (as telas internas usadas pela CITEC, professores, alunos e professoras clientes).

Ficam **de fora** da primeira versão (decisão de 04/12/2026), guardados na branch `feat/registro`:

| Fora da v1 | O que é | Onde está |
|---|---|---|
| API do Hub de Aplicativos | API pública JSON (`/api/aplicativos`), sem login, com CORS aberto, lida pelo site do Hub | `feat/registro`, documentada em [`api.md`](api.md) |
| Fotos do Hub | Logo e prints dos aplicativos servidos pela API | `feat/registro` |
| Registro de software | Etapas do INPI, certificado, formulário do NIT | `feat/registro` |

Consequências para o deploy:

- **Não existe rota `/api`** nesta versão: não há CORS, token nem endpoint público para configurar, e a Cloudflare não
  precisa de regra especial para a API.
- As **tabelas do registro e das fotos continuam no banco** (as migrações rodam), só sem uso. Quando o registro voltar,
  é um merge de `feat/registro` e um novo deploy; a API passa a responder no mesmo domínio, em `/api/aplicativos`, e aí
  vale rever cache e limites na Cloudflare para ela (seção 6).
- Tudo o que é público na v1 é a tela de entrar. O resto pede login.

## 2. Visão geral

```
                       HTTPS                         HTTP (rede interna do Docker)
 navegador ──────────> Cloudflare ─────────> Traefik (proxy do Coolify) ──────────> container "app"
                       (DNS, TLS,             (TLS de origem,                         nginx :8080
                        proteção)              roteamento pelo domínio)               └─ PHP-FPM (Laravel)
                                                                                         │
                                                                    rede interna ────────┤
                                                                                         ▼
                                                                         container PostgreSQL 16 (Coolify)

 volume persistente "storage" ── montado em /var/www/html/storage (anexos, sessões, logs)
 SSO CESMAC (sso.cesmac.edu.br) e API do Resend (e-mail) ── chamados de dentro do container "app"
```

São **dois recursos no Coolify**: a aplicação (construída pelo `Dockerfile` da raiz do repositório) e um banco
PostgreSQL. Não há fila, worker, agendador (cron), Redis nem serviço de arquivos externo: o sistema é pequeno, com
poucos usuários ao mesmo tempo, e tudo roda no mesmo container.

## 3. Backend

| Item | Escolha |
|---|---|
| Linguagem/framework | PHP 8.4, Laravel 13 |
| Telas interativas | Livewire 4 (componentes PHP em `app/Livewire`, renderizados no servidor) |
| Banco | PostgreSQL 16 (usa a extensão `unaccent` para busca sem acento, criada pela primeira migração) |
| Login | SSO CESMAC (OAuth2 com PKCE, token JWT RS256 via `firebase/php-jwt`) e e-mail/senha para a CITEC e parceiros |
| E-mail | Resend (API), remetente no domínio do sistema (senha temporária e código de "esqueci a senha") |
| Planilhas | `openspout/openspout` (CSV/Excel) e `barryvdh/laravel-dompdf` (PDF, usa a extensão `gd`) |
| Sessão, cache, fila | Sessão e cache em arquivo (`storage/`), fila `sync` (nada roda em segundo plano) |

Organização do código:

- `routes/web.php` — todas as rotas; a raiz (`/`) é o quadro do semestre. Não há `routes/api.php` nesta versão.
- `app/Livewire/` — as telas: quadro (tabela e kanban), formulário do projeto, etapas, anexos, recados,
  confirmações do cliente, importação, painel de dados, usuários e permissões, entrar e trocar senha.
- `app/Http/Controllers/` — o que não é tela Livewire: download de anexo, exportação (CSV/Excel/PDF), login pelo SSO
  (ida e volta), sair, criar semestre.
- `app/Models/` — `Quadro` (semestre), `Projeto`, `Etapa`, `Recado`, `Anexo`, `ConfirmacaoCliente`, `Usuario`.
- `app/Support/` — regras de apoio: permissões por perfil (`PreviaAcessos`), cliente do SSO (`SsoCesmac`), números do
  painel.
- `app/Planilhas/` — importação e exportação.
- Permissões: cada permissão é um *Gate* (`AppServiceProvider`), conferido nas rotas (`can:...`) e nas ações dos
  componentes. O middleware `VerificarConta` barra conta inativa ou com senha temporária, inclusive nas ações do
  Livewire.

Arquivos: os **anexos** (PDF, DOC, DOCX, ODT, até 20 MB) ficam em `storage/app/private/anexos`, nunca em `public/`.
O banco guarda só o nome e o caminho, e o download passa pelo `AnexoController`, que confere a permissão.

## 4. Frontend

Não existe um frontend separado (React, Vue, SPA): o HTML sai do próprio Laravel, e o navegador só recebe CSS e um
pouco de JS.

| Item | Escolha |
|---|---|
| Templates | Blade (`resources/views`: `layouts/`, `livewire/`, `partials/`, `projetos/`, `quadro/`) |
| Interatividade | Livewire 4 + Alpine.js (o Alpine vem junto com o Livewire) |
| CSS | Tailwind 4, compilado pelo Vite (`resources/css/app.css`) |
| JS próprio | `resources/js/app.js`: SortableJS (arrastar e soltar no kanban e nas etapas) e Chart.js (painel de dados) |
| Fonte | Manrope, carregada do Google Fonts |
| Tema | Claro e escuro (classe `.dark` no `<html>`), pensado primeiro para o celular |

O **Node só existe no build**: o `Dockerfile` roda `npm ci && npm run build` num estágio separado e copia apenas
`public/build` (arquivos com hash no nome) para a imagem final. Em produção não há servidor Node nem Vite.

Comunicação com o servidor: as ações das telas vão por requisições do Livewire (`POST /livewire/update`), e os envios
de anexo usam o upload temporário do Livewire (`/livewire/upload-file`, URL assinada). Por isso o Laravel precisa saber
que a requisição original é HTTPS (seção 6).

## 5. A imagem (Dockerfile)

Arquivos no repositório:

- `Dockerfile` — dois estágios: `node:22` compila o CSS/JS; a imagem final é `serversideup/php:8.4-fpm-nginx`
  (Debian, nginx + PHP-FPM, usuário `www-data`), com as extensões `intl`, `bcmath` e `gd` além das que ela já traz
  (`pdo_pgsql`, `zip`, `mbstring`, `opcache`...). Dependências do Composer sem as de desenvolvimento.
- `.dockerignore` — fora da imagem: `.env`, `vendor`, `node_modules`, `tests`, `docs`, `.git`, o conteúdo de `storage/`.
- `docker/entrypoint.d/45-pastas-storage.sh` — recria a estrutura de `storage/` quando o volume está vazio.

O que acontece **toda vez que o container sobe** (automações da imagem, `AUTORUN_ENABLED=true`):

1. `php artisan storage:link`;
2. espera o banco responder (até 30 s) e roda `php artisan migrate --force`;
3. `php artisan optimize` (cache de config, rotas, views e eventos);
4. só então o nginx começa a atender. Se a migração falhar, o container não sobe e o Coolify mantém a versão anterior
   no ar.

Padrões já definidos na imagem (dá para sobrescrever nas variáveis do Coolify):

| Variável | Valor | Para quê |
|---|---|---|
| `PHP_OPCACHE_ENABLE` | `1` | Desempenho |
| `PHP_UPLOAD_MAX_FILE_SIZE` / `PHP_POST_MAX_SIZE` | `25M` / `26M` | Anexos de até 20 MB |
| `NGINX_CLIENT_MAX_BODY_SIZE` | `26M` | O mesmo limite no nginx |
| `TRUSTED_PROXY` | `cloudflare` | O nginx confia nas faixas da Cloudflare e na rede interna, e lê o IP real do `CF-Connecting-IP` |
| `AUTORUN_ENABLED` | `true` | Migrações e caches na subida |
| `HEALTHCHECK_PATH` | `/up` | Health check do container (rota do Laravel, 200 quando a aplicação sobe) |

Para testar a imagem na máquina de desenvolvimento:

```
docker build -t citec-projetos .
```

## 6. Cloudflare

- **DNS:** registro `A` (ou `CNAME`) do domínio do sistema apontando para o servidor do Coolify, **com proxy ligado**
  (nuvem laranja).
- **SSL/TLS → modo `Full (strict)`**. O Traefik do Coolify emite o certificado de origem pelo Let's Encrypt (funciona
  com a nuvem laranja). Alternativa: um *Origin Certificate* da Cloudflare instalado no Coolify. Nunca use o modo
  `Flexible`: a Cloudflare falaria HTTP com a origem e o Traefik entraria em loop de redirecionamento.
- **Always Use HTTPS:** ligado.
- **Rocket Loader:** **desligado**. Ele reescreve os `<script>` e quebra o Livewire e o Alpine.
- **Cache:** o padrão da Cloudflare já está certo: guarda só arquivos estáticos (`/build/*`, imagens) e não guarda
  HTML. Não crie regra de "Cache Everything": as páginas dependem de quem está logado.
- **Limite de upload:** o plano gratuito aceita até 100 MB por requisição, acima dos 26 MB usados aqui.
- **IP real e limites de tentativas:** o login tem limites por IP (`throttle`) e o campus inteiro sai por poucos IPs.
  O nginx do container já troca o IP da Cloudflare pelo do visitante (`TRUSTED_PROXY=cloudflare`), e o Laravel confia
  no cabeçalho do proxy só para o protocolo (`X-Forwarded-Proto`, em `bootstrap/app.php`), nunca para IP, host ou
  porta.
- **Links sempre no `APP_URL`:** em produção, todas as URLs geradas (links dos e-mails, retorno do SSO) saem do
  `APP_URL` (`AppServiceProvider`), nunca do `Host` da requisição. O `APP_URL` precisa ser exatamente o domínio
  público, com `https://`.
- **Origem fechada (recomendado):** no firewall do servidor, aceitar 80/443 só das faixas da Cloudflare
  (<https://www.cloudflare.com/ips/>). Sem isso, quem descobrir o IP do servidor pode falar direto com ele e
  forjar o `CF-Connecting-IP`. Alternativa mais simples: *Cloudflare Tunnel*, que o Coolify suporta, sem abrir
  portas.

## 7. Coolify — passo a passo do primeiro deploy

### 7.1 Banco

1. *New Resource → Database → PostgreSQL*, versão **16**, no mesmo servidor e projeto da aplicação.
2. Anote o **nome do serviço** (host interno), o usuário, a senha e o banco. **Não** marque "Make it publicly
   available": o banco só é acessado pela rede interna do Docker.
3. Em *Backups*, agende backup diário (ex.: `0 3 * * *`), de preferência enviando para um S3 externo. Os backups locais
   protegem contra erro humano, não contra perda do servidor.

### 7.2 Aplicação

1. *New Resource → Application → GitHub (private repository)* com o repositório
   `Alancfops/citec_projects`, branch de produção (`main`).
2. **Build Pack:** `Dockerfile` (o da raiz).
3. **Ports Exposes:** `8080`.
4. **Domains:** `https://<domínio do sistema>`.
5. **Health check:** caminho `/up`, porta `8080`.
6. **Persistent Storage:** volume com destino `/var/www/html/storage`. Guarda os anexos, as sessões e os logs entre
   um deploy e outro. Sem ele, cada deploy apaga os anexos e desloga todo mundo.
7. **Variáveis de ambiente** (seção 8). Marque `APP_KEY`, `DB_PASSWORD` e `RESEND_API_KEY` como segredos. Desmarque
   "Build Variable" nelas: a imagem não precisa delas no build, só na execução.
8. *Deploy*. Acompanhe em *Deployments* (build) e *Logs* (subida: migrações e caches).

### 7.3 Primeira conta

Depois do primeiro deploy, no *Terminal* do Coolify (container da aplicação):

```
php artisan usuarios:criar-citec nome.sobrenome@cesmac.edu.br "Equipe CITEC"
```

A conta recebe a senha temporária por e-mail e cadastra as demais na tela de Usuários e permissões. **Não** rode
`db:seed` em produção: os dados de exemplo são só de desenvolvimento (o `DatabaseSeeder` recusa
`APP_ENV=production`).

### 7.4 Verificação

```
curl -sI https://<domínio>/up      # 200
curl -sI https://<domínio>/login   # 200, com cookie "secure"
```

No navegador: entrar, abrir um projeto, enviar um anexo (testa o upload do Livewire atrás do proxy) e baixá-lo.

## 8. Variáveis de ambiente

Não existe `.env` dentro da imagem: o Laravel lê as variáveis que o Coolify passa para o container.

```
APP_NAME="Projetos CITEC"
APP_ENV=production
APP_KEY=base64:...            # gere uma vez: php artisan key:generate --show (guarde fora do servidor)
APP_DEBUG=false
APP_URL=https://<domínio do sistema>

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR

# Logs na saída do container (aba Logs do Coolify) e em arquivo no volume.
LOG_CHANNEL=stack
LOG_STACK=daily,stderr
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=<nome do serviço do Postgres no Coolify>
DB_PORT=5432
DB_DATABASE=<banco>
DB_USERNAME=<usuário>
DB_PASSWORD=<senha>

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

MAIL_MAILER=resend
RESEND_API_KEY=re_...         # chave de API do Resend (só permissão de envio)
MAIL_FROM_ADDRESS=nao-responda@<domínio do sistema>
MAIL_FROM_NAME="CITEC · Gerenciador de Projetos"

SSO_CESMAC_BASE_URL=https://sso.cesmac.edu.br
SSO_CESMAC_CLIENT_ID=
SSO_CESMAC_REDIRECT_URI=https://<domínio do sistema>/login/cesmac/retorno
SSO_CESMAC_ISSUER=https://sso.citeccesmac.com.br
```

- **`APP_KEY`** assina sessões e o estado das telas do Livewire. Não troque depois de publicado (desloga todo mundo,
  sem perder dados).
- **Variável alterada no Coolify só vale depois de um *Restart*** (as automações refazem o cache de config na subida).
- Logs em arquivo: `storage/logs/laravel-AAAA-MM-DD.log` no volume. Falhas do SSO aparecem com `SSO CESMAC: ...`.

### Login com a conta CESMAC (SSO)

- **Client ID:** o SSO emite um `client_id` para este sistema, em `SSO_CESMAC_CLIENT_ID`. Sem ele, o botão
  "Entrar com CESMAC" não aparece.
- **Endereço de retorno:** `https://<domínio>/login/cesmac/retorno`, cadastrado no SSO **exatamente igual** ao
  `SSO_CESMAC_REDIRECT_URI` (protocolo, domínio e caminho).
- **Emissor:** `SSO_CESMAC_ISSUER` é o `issuer` de `https://sso.cesmac.edu.br/.well-known/openid-configuration`.
- Só entra quem já tem conta acadêmica criada pela CITEC. O "Entrar como" do ambiente local responde 404 em produção.

### Envio de e-mail (Resend)

Os e-mails saem pelo **Resend** (resend.com), de um endereço do **domínio do sistema** (ex.:
`nao-responda@<domínio>`), que está na Cloudflare. Não depende da TI da CESMAC.

1. No Resend, *Domains → Add domain*: o domínio do sistema (ou um subdomínio só para e-mail, ex.: `mail.<domínio>`).
2. O Resend mostra os registros de DNS (SPF/`TXT`, DKIM/`TXT` e um `MX` de retorno). Crie cada um na Cloudflare
   **sem proxy** (nuvem cinza) e espere o domínio ficar *Verified*.
3. *API Keys → Create*: permissão **Sending access**, restrita a esse domínio. Vai em `RESEND_API_KEY`.
4. `MAIL_FROM_ADDRESS` precisa ser desse domínio verificado; senão o Resend recusa o envio.
5. Recomendado: um registro `TXT` de DMARC em `_dmarc.<domínio>` (ex.: `v=DMARC1; p=none;`), para os e-mails não
   caírem no spam dos endereços da CESMAC.

Sem e-mail, ninguém recebe senha temporária nem código. Para testar depois de configurar:
`php artisan usuarios:criar-citec` (seção 7.3) com um e-mail de teste; os envios aparecem em *Emails* no painel do
Resend.

## 9. Atualizações (o dia a dia)

O projeto ainda vai mudar. O fluxo:

1. A mudança entra em `develop` (como hoje: `feat/<nome>` → `develop`, com a CI verde).
2. Quando for para produção: merge de `develop` em `main` e push.
3. O Coolify (com *Auto Deploy* ligado no webhook do GitHub) reconstrói a imagem e sobe o container novo. Na subida, as
   migrações novas rodam sozinhas. A troca é sem downtime: o container antigo só sai quando o novo passa no health
   check `/up`.

Antes de um deploy **com migração**, rode um backup manual do banco no Coolify (*Backups → Backup now*).

**Voltar uma versão:** em *Deployments*, *Redeploy* de um deploy anterior (ou `git revert` e push). Se a versão
desfeita tinha migração, prefira restaurar o backup feito antes dela a desfazer migração à mão.

Comandos avulsos (Terminal do container no Coolify):

```
php artisan down / php artisan up     # manutenção
php artisan migrate:status
php artisan optimize:clear            # se algo ficou preso no cache
```

## 10. Backup

| O quê | Onde | Como |
|---|---|---|
| Banco | Recurso PostgreSQL do Coolify | *Backups* agendados do Coolify (enviar para S3 externo) |
| Anexos | Volume `storage` (`storage/app/private/anexos`) | Copiar o volume para fora do servidor (ex.: `rsync` do diretório do volume no host, ou backup do servidor) |

**Os anexos não estão no banco.** Restaurar só o banco deixa os anexos apontando para arquivos que não existem: os
dois backups andam juntos.

Restaurar o banco: pelo Coolify (*Backups → Restore*) ou, no terminal do Postgres,
`pg_restore --clean --if-exists --no-owner -d <banco> <arquivo>.dump`, com a aplicação em `php artisan down`.
