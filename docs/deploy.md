# Deploy — Coolify (Railpack) + Cloudflare + Resend

Como o Gerenciador de Projetos da CITEC sobe em produção: **Coolify** construindo direto do código com o build pack
**Railpack** (sem Dockerfile), domínio atrás da **Cloudflare** e e-mails pelo **Resend**.

> **Estado (16/12/2026):** configuração pronta e testada localmente com o Railpack (build, migrações na subida, login,
> upload de 20 MB, IP real). Ainda não foi executado no servidor. A branch de produção é a `main`, **sem** os arquivos
> do Docker (`Dockerfile`, `.dockerignore`, `docker/`), que ficam só na `develop` (seção 9).

---

## 1. Visão por parte

| Parte | O que é | Onde roda |
|---|---|---|
| Sistema (telas + backend) | Laravel 13 + Livewire 4, PHP 8.4 | Aplicação no Coolify, build pack **Railpack** (FrankenPHP/Caddy na porta 80) |
| Assets (JS/CSS) | Vite + Tailwind | Compilados no build pelo próprio Railpack (`npm run build` → `public/build`) |
| Banco | PostgreSQL 16 | Recurso PostgreSQL do Coolify, mesma rede interna |
| Arquivos (anexos, sessões, cache, logs) | `storage/` | **Volume persistente** montado em `/app/storage` |
| E-mail | Senha temporária e código de recuperação | API do Resend, remetente no domínio do sistema |
| Login institucional | SSO CESMAC (OAuth2 + PKCE) | `sso.cesmac.edu.br`, chamado de dentro da aplicação |
| DNS, HTTPS, proteção | Cloudflare | Proxy na frente do Traefik do Coolify |

Não há fila, worker, agendador (cron) nem Redis: `QUEUE_CONNECTION=sync`, sessão e cache em arquivo. Fora da v1
(guardados na branch `feat/registro`): API do Hub de Aplicativos, Fotos do Hub e registro de software. As tabelas deles
continuam no banco, sem uso.

## 2. Caminho de uma atualização

```mermaid
flowchart LR
    DEV["develop\n(validada e testada)"]
    MAIN["main\n(sem arquivos Docker)"]
    COOLIFY["Coolify\nRailpack build"]
    START["Subida do container\nmigrate --force + optimize"]
    CF["Cloudflare\n(HTTPS, proxy)"]
    USER["Navegador"]

    DEV -->|"merge + push"| MAIN -->|"webhook Auto Deploy"| COOLIFY --> START
    USER --> CF --> START
```

```
 navegador ──HTTPS──> Cloudflare ──HTTPS──> Traefik (Coolify) ──HTTP──> container app (FrankenPHP :80, Laravel)
                                                                              │
                                                    rede interna ─────────────┴──> PostgreSQL 16 (Coolify)
 volume persistente ── /app/storage (anexos, sessões, cache, logs)
```

## 3. Arquivos do deploy (raiz do repositório)

| Arquivo | Para quê |
|---|---|
| `composer.json` | `php ^8.4` e as extensões (`ext-bcmath`, `ext-gd`, `ext-mbstring`, `ext-pdo_pgsql`, `ext-zip`): o Railpack monta o PHP a partir delas |
| `start-container.sh` | Subida do container: cria as pastas de `storage/` (volume novo vem vazio), `config:clear`, **`migrate --force`**, `storage:link`, `optimize` e inicia o servidor |
| `Caddyfile` | Servidor web: raiz `/app/public`, corpo até 36 MB (anexos de 20 MB; .zip de 30 MB), IP real vindo da Cloudflare, esconde `.env` e `.git` |
| `php.ini` | Upload de 35 MB, post de 36 MB, memória 256 MB, `expose_php` desligado |
| `mise.toml` | Impede o Railpack de tentar compilar o PHP do `.tool-versions` (sem ele o build quebra) |

**Migrações:** rodam **sozinhas a cada deploy**, na subida do container (`start-container.sh`). Se uma migração falhar,
o container novo não sobe e o Coolify mantém a versão anterior no ar; o erro aparece em *Logs*. Para pular uma vez:
variável `RAILPACK_SKIP_MIGRATIONS=true` (e *Restart*). O `config:clear` antes do `migrate` é necessário: o build do
Railpack deixa um cache de configuração feito sem as variáveis de produção.

## 4. Cloudflare

- **DNS:** registro `A` do domínio apontando para o servidor do Coolify, **com proxy** (nuvem laranja).
- **SSL/TLS → `Full (strict)`**. O Traefik do Coolify emite o certificado de origem (Let's Encrypt). Nunca `Flexible`
  (loop de redirecionamento).
- **Always Use HTTPS:** ligado.
- **Rocket Loader: desligado.** Ele reescreve os `<script>` e quebra o Livewire e o Alpine.
- **Cache:** o padrão (só estáticos). Nada de "Cache Everything": as páginas dependem de quem está logado.
- **IP real:** o `Caddyfile` confia no `CF-Connecting-IP` só quando a requisição vem das faixas da Cloudflare ou da
  rede privada do Traefik; de qualquer outro lugar o cabeçalho é ignorado. Os limites de tentativa do login usam esse
  IP. Se a Cloudflare publicar faixas novas (<https://www.cloudflare.com/ips/>), atualize o `Caddyfile`.
- **Origem fechada (fazer):** no firewall do servidor, aceitar 80/443 **só das faixas da Cloudflare**, ou usar
  *Cloudflare Tunnel* (o Coolify suporta). Sem isso, quem descobrir o IP do servidor fala direto com o Traefik, forja o
  `CF-Connecting-IP` e contorna os limites de tentativa.

## 5. Coolify — primeiro deploy

### 5.1 Banco
1. *New Resource → Database → PostgreSQL 16*, no mesmo projeto/servidor da aplicação.
2. Anote host interno, porta, banco, usuário e senha (vão nas variáveis `DB_*`). Não exponha a porta publicamente.
3. *Backups*: agende backup diário, de preferência para um S3 externo.

### 5.2 Aplicação
1. *New Resource → Application → GitHub* (`Alancfops/citec_projects`), branch **`main`**.
2. **Build pack: Railpack** (Beta no Coolify; o servidor precisa de Docker Buildx). Tipo: aplicação web, **porta 80**.
3. **Domínio:** `https://<domínio>`.
4. **Volume persistente:** *Storages → Add* → caminho no container **`/app/storage`** (o `storage/` inteiro: anexos,
   sessões, cache e limites de tentativa sobrevivem ao deploy).
5. **Health check:** caminho `/up`, porta 80.
6. **Variáveis** (seção 6). Marque como *Build time* **só** o `COMPOSER_NO_DEV`.
7. **Auto Deploy** ligado (webhook do GitHub).
8. *Deploy*. O primeiro build leva ~10 minutos.

### 5.3 Conta CITEC (uma só, a do setor)

Ela **não vem cadastrada**: em produção os dados de exemplo não rodam. Depois do primeiro deploy, no *Terminal* do
container da aplicação no Coolify, rode uma vez:

```
php artisan usuarios:criar-citec roboticacesmac@gmail.com "CITEC" --senha
```

O comando pede a senha duas vezes (8+ caracteres, com pelo menos 4 letras, 1 maiúscula e 1 minúscula, e 4 números) e
cria a conta já com ela, sem depender do e-mail. É uma conta externa: entra por **e-mail e senha** na tela de entrar.

- O sistema tem **uma só conta CITEC**: o comando recusa criar outra, e a tela de Usuários não oferece o perfil CITEC.
- Sem `--senha`, o comando cria a conta com senha temporária enviada por e-mail (exige o Resend funcionando).
- As outras contas (professoras, equipes, desenvolvedores, clientes, parceiros) a CITEC cria na tela **Usuários**.

### 5.4 Conferir
- [ ] `https://<domínio>/up` responde 200.
- [ ] A tela de entrar carrega com o visual (CSS/JS do `/build`).
- [ ] Login com a conta CITEC entra no quadro.
- [ ] Criar uma conta externa de teste: o e-mail da senha temporária chega (painel do Resend, *Emails*).
- [ ] Anexar um PDF de ~20 MB e um .zip de ~25 MB num projeto de teste e baixar de volta.
- [ ] Depois de um *Redeploy*, você continua logado e o anexo continua lá (volume funcionando).

## 6. Variáveis de ambiente

| Variável | Valor | Quando |
|---|---|---|
| `COMPOSER_NO_DEV` | `1` | **Build time** (não instala pacotes de desenvolvimento) |
| `APP_NAME` | `Gerenciador CITEC` | execução |
| `APP_ENV` | `production` | execução |
| `APP_DEBUG` | `false` | execução |
| `APP_KEY` | `base64:...` (gere com `php artisan key:generate --show`) | execução — **nunca** build time |
| `APP_URL` | `https://<domínio>` (exato, com https: links dos e-mails e retorno do SSO saem dele) | execução |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `pt_BR` / `pt_BR` (obrigatório: a imagem vem com `en`) | execução |
| `DB_CONNECTION` | `pgsql` | execução |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | do recurso PostgreSQL (5.1) | execução |
| `SESSION_DRIVER` / `CACHE_STORE` | `file` / `file` | execução |
| `QUEUE_CONNECTION` | `sync` | execução |
| `FILESYSTEM_DISK` | `local` | execução |
| `MAIL_MAILER` | `resend` | execução |
| `RESEND_API_KEY` | chave do Resend (seção 7) | execução |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | `nao-responda@<domínio>` / `Gerenciador CITEC` | execução |
| `SSO_CESMAC_BASE_URL` | `https://sso.cesmac.edu.br` | execução |
| `SSO_CESMAC_CLIENT_ID` | emitido pelo SSO (sem ele o botão "Entrar com CESMAC" aparece, mas avisa que o login CESMAC ainda não está disponível) | execução |
| `SSO_CESMAC_REDIRECT_URI` | `https://<domínio>/login/cesmac/retorno` (igual ao cadastrado no SSO) | execução |
| `SSO_CESMAC_ISSUER` | o `issuer` de `https://sso.cesmac.edu.br/.well-known/openid-configuration` | execução |
| `LOG_LEVEL` | `info` (a imagem vem com `debug`; o log sai na aba *Logs*) | execução |
| `RAILPACK_SKIP_MIGRATIONS` | só `true` se quiser **pular** as migrações | execução, opcional |

Segredos (`APP_KEY`, `DB_PASSWORD`, `RESEND_API_KEY`) **nunca** como *Build time*: o build grava a configuração numa
camada da imagem. Variável alterada só vale depois de um *Restart*. Não precisa de `RAILPACK_PHP_EXTENSIONS` nem de
`RAILPACK_PHP_ROOT_DIR` (já resolvidos pelo `composer.json` e pelo `Caddyfile`). "Entrar como" não existe em produção
(só funciona com `APP_ENV=local`, `APP_DEBUG=true` e acesso pelo próprio computador).

## 7. E-mail (Resend)

Os e-mails saem de um endereço do **domínio do sistema** (ex.: `nao-responda@<domínio>`), que está na Cloudflare.

1. No Resend, *Domains → Add domain*: o domínio do sistema (ou um subdomínio, ex.: `mail.<domínio>`).
2. Crie na Cloudflare os registros que o Resend mostrar (SPF/`TXT`, DKIM/`TXT`, `MX` de retorno), **sem proxy**
   (nuvem cinza). Espere ficar *Verified*.
3. *API Keys → Create*, permissão **Sending access** restrita a esse domínio → `RESEND_API_KEY`.
4. `MAIL_FROM_ADDRESS` precisa ser desse domínio verificado; senão o Resend recusa.
5. Recomendado: `TXT` de DMARC em `_dmarc.<domínio>` (ex.: `v=DMARC1; p=none;`), para não cair no spam da CESMAC.

Sem e-mail, ninguém recebe senha temporária nem código de recuperação (a conta CITEC criada com `--senha` entra mesmo
assim).

## 8. SSO CESMAC

- `SSO_CESMAC_CLIENT_ID` é emitido pela TI da CESMAC para este sistema.
- Endereço de retorno cadastrado no SSO: `https://<domínio>/login/cesmac/retorno`, **exatamente igual** ao
  `SSO_CESMAC_REDIRECT_URI`.
- Só entra pelo SSO quem já tem conta acadêmica criada pela CITEC na tela Usuários.

## 9. Atualizações e branches

| Branch | Para quê | Arquivos Docker |
|---|---|---|
| `develop` | Desenvolvimento; `feat/<nome>` → `develop` por merge `--no-ff` | **ficam** (`Dockerfile`, `.dockerignore`, `docker/`) |
| `main` | Produção; o Coolify constrói dela | **não existem** |

Fluxo de uma atualização:
1. A mudança entra na `develop` com a suíte verde (`make test`) e é validada.
2. Backup manual do banco no Coolify (*Backups → Backup now*) se houver migração nova.
3. Merge de `develop` em `main` **mantendo a main sem Docker**: se o git acusar conflito *modify/delete* nesses
   arquivos, resolva com `git rm` (a remoção vence). Antes do push, `git ls-files Dockerfile .dockerignore docker`
   na `main` tem de sair vazio.
4. Push da `main`: o Coolify reconstrói, o container novo sobe, roda as migrações e só substitui o antigo depois de
   passar no `/up`.

**Voltar uma versão:** em *Deployments*, *Redeploy* de um deploy anterior (ou `git revert` na `main` e push). Se a
versão desfeita tinha migração, prefira restaurar o backup feito antes dela.

Comandos avulsos (*Terminal* do container):

```
php artisan down / php artisan up     # manutenção
php artisan migrate:status
php artisan optimize:clear && php artisan optimize   # se algo ficou preso no cache
```

## 10. Backup

| O quê | Onde | Como |
|---|---|---|
| Banco | Recurso PostgreSQL do Coolify | *Backups* agendados (para S3 externo) |
| Anexos | Volume `/app/storage` (`storage/app/private/anexos`) | Copiar o diretório do volume no host para fora do servidor (ex.: `rsync`) |

Os anexos **não estão no banco**: restaurar só o banco deixa anexos apontando para arquivos inexistentes. Os dois
backups andam juntos. Restaurar o banco: *Backups → Restore* no Coolify, ou
`pg_restore --clean --if-exists --no-owner -d <banco> <arquivo>.dump` com a aplicação em `php artisan down`.

## 11. Checklist antes de abrir para os usuários

- [ ] Cloudflare: proxy ligado, `Full (strict)`, Always HTTPS, **Rocket Loader desligado**
- [ ] Origem fechada às faixas da Cloudflare (firewall) ou Cloudflare Tunnel
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` próprio (não o do desenvolvimento)
- [ ] `APP_URL` exato, com `https://`
- [ ] Volume persistente em `/app/storage`
- [ ] Health check `/up`
- [ ] Backup agendado do banco **e** cópia do volume de anexos
- [ ] Resend com domínio *Verified*, SPF/DKIM/DMARC na Cloudflare
- [ ] Conta CITEC criada (`usuarios:criar-citec ... --senha`) e login testado
- [ ] `SSO_CESMAC_CLIENT_ID` recebido e retorno cadastrado (pendente com a TI)
- [ ] Domínio definido (pendente)
- [ ] Conferência da seção 5.4 feita
