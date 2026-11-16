# Deploy — servidor da faculdade (sem Docker)

Processo escolhido: **nginx servindo `public/` e repassando o PHP para o PHP-FPM**, os dois
gerenciados pelo systemd, com o PostgreSQL instalado no mesmo servidor. Sem Docker, sem ferramenta de
deploy: `git pull` + targets do Makefile.

```
navegador ──HTTPS──> nginx (TLS, arquivos de public/) ──FastCGI/socket──> PHP-FPM ──socket──> PostgreSQL (citec_production)
```

> Nada neste documento foi executado no servidor ainda. Antes do primeiro deploy, confira cada passo.

## 1. Pré-requisitos no servidor

- Linux com `git`, `nginx`, `unzip` e o servidor `postgresql` (16 ou mais novo).
- **PHP 8.4** com FPM e as extensões `pdo_pgsql`, `mbstring`, `intl`, `bcmath`, `curl`, `xml`,
  `zip` (importar/exportar Excel) e `gd` (logo no PDF exportado). Em Debian/Ubuntu, pelos pacotes do sistema (ou do PPA `ondrej/php` se a versão da
  distribuição for mais antiga):
  `sudo apt install php8.4-fpm php8.4-pgsql php8.4-mbstring php8.4-intl php8.4-bcmath php8.4-curl php8.4-xml php8.4-zip php8.4-gd`
  A versão usada no desenvolvimento está em `.tool-versions`.
- **Composer** (https://getcomposer.org/download/) e **Node.js** (versão em `.tool-versions`) — o
  Node só é usado para compilar o CSS (`npm run build`), não roda em produção.
- Um usuário de sistema próprio para a aplicação, ex.: `citec`
  (`sudo adduser --system --group --home /home/citec --shell /bin/bash citec`).
- **Banco:** um papel no Postgres com o mesmo nome do usuário `citec` (autenticação *peer* pelo
  socket — sem senha, sem porta aberta na rede) e o banco `citec_production`, dono `citec`:
  ```
  sudo -u postgres createuser citec
  sudo -u postgres createdb -O citec citec_production
  ```
  Como o PHP-FPM do site roda como `citec` (seção 4), a conexão pelo socket entra como esse papel.
  A extensão `unaccent` (busca sem acento) é criada pela primeira migração; se o papel `citec` não
  puder criá-la, rode uma vez `sudo -u postgres psql citec_production -c 'CREATE EXTENSION unaccent'`.

## 2. Arquivo .env de produção

`/srv/citec_projetos/.env` (dono `citec`, `chmod 600`), a partir do `.env.example`:

```
APP_NAME="Projetos CITEC"
APP_ENV=production
APP_KEY=                 # gerado na primeira instalação (php artisan key:generate)
APP_DEBUG=false
APP_URL=https://projetos.exemplo.edu.br

APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=/var/run/postgresql
DB_PORT=5432
DB_DATABASE=citec_production
DB_USERNAME=citec
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync

# Email da CITEC (senha temporária e código de "esqueci a senha"). Ver "Envio de email" abaixo.
MAIL_MAILER=smtp
MAIL_HOST=smtp.office365.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=citec@cesmac.edu.br
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=citec@cesmac.edu.br
MAIL_FROM_NAME="CITEC · Gerenciador de Projetos"

# Botão "Entrar com CESMAC" (SSO da instituição). Ver "Login com a conta CESMAC" abaixo.
SSO_CESMAC_BASE_URL=https://sso.cesmac.edu.br
SSO_CESMAC_CLIENT_ID=
SSO_CESMAC_REDIRECT_URI=https://projetos.exemplo.edu.br/login/cesmac/retorno
SSO_CESMAC_ISSUER=https://sso.citeccesmac.com.br
```

### Login com a conta CESMAC (SSO)

As contas acadêmicas (professores, equipes, alunos desenvolvedores e professoras clientes) entram pelo botão
**"Entrar com CESMAC"**, que usa o SSO da instituição (OAuth2 com código de autorização, PKCE S256 e `state`). Para
funcionar em produção:

- **Client ID:** o SSO emite um `client_id` para este sistema. Coloque-o em `SSO_CESMAC_CLIENT_ID`. Sem ele, o botão
  não aparece.
- **Endereço de retorno:** `https://<endereço do sistema>/login/cesmac/retorno` precisa estar **cadastrado no SSO
  exatamente igual** ao `SSO_CESMAC_REDIRECT_URI`, com o mesmo protocolo, domínio e caminho. Sem o
  `SSO_CESMAC_REDIRECT_URI`, o sistema usa o endereço dessa rota, montado a partir do `APP_URL`.
- **Emissor:** `SSO_CESMAC_ISSUER` é o `issuer` de `https://sso.cesmac.edu.br/.well-known/openid-configuration`.
  O token só é aceito se vier dele, para este `client_id` (`aud`) e com assinatura RS256 válida.

Só entra quem já tem conta acadêmica criada pela CITEC na tela de Usuários. O "Entrar como" do ambiente local
não existe em produção (a rota responde 404). Falhas do SSO ficam em `storage/logs`, com a linha
`SSO CESMAC: ...`.

### Envio de email (pendente com a TI da CESMAC)

O email da CESMAC é Microsoft 365 (Outlook). Para o sistema mandar email pela conta institucional da
CITEC, a TI precisa liberar **um** destes caminhos:

- **SMTP com senha (SMTP AUTH)** habilitado só na caixa da CITEC. É o que o `.env` acima usa; a
  Microsoft está desligando esse caminho aos poucos, então pode não estar disponível.
- **Aplicativo registrado no Microsoft 365 (Entra ID)** com permissão só de enviar email por essa conta
  (Microsoft Graph, `Mail.Send` restrita à caixa da CITEC). É o caminho recomendado; exige um transporte
  de email a mais no Laravel, a ser feito quando a TI liberar.

Sem email funcionando, ninguém recebe a senha temporária nem o código. Para testar o envio depois de
configurar: `php artisan usuarios:criar-citec` (seção 3) com um email de teste.

O `APP_KEY` assina sessões e o estado das telas do Livewire: guarde-o fora do servidor também e não
troque depois de publicado (trocar desloga quem estiver usando, sem perder dados). Os logs ficam em
`storage/logs/laravel-AAAA-MM-DD.log`.

## 3. Primeira instalação

Como usuário `citec`:

```
git clone git@github.com:Alancfops/citec_projects.git /srv/citec_projetos
cd /srv/citec_projetos
cp .env.example .env   # e edite como na seção 2
php artisan key:generate
make assets            # composer sem pacotes de dev, CSS em public/build e caches do Laravel
make migrate-prod      # cria as tabelas no citec_production
```

Depois, a primeira conta da CITEC (ela recebe a senha temporária por email e cadastra as outras pela
tela de Usuários e permissões):

```
php artisan usuarios:criar-citec nome.sobrenome@cesmac.edu.br "Equipe CITEC"
```

Não rode `db:seed`/`make db-setup` em produção: os dados de exemplo só existem para desenvolvimento
(e o `DatabaseSeeder` já se recusa a rodar com `APP_ENV=production`).

## 4. PHP-FPM

Um pool próprio, rodando como `citec`, em `/etc/php/8.4/fpm/pool.d/citec.conf`:

```ini
[citec]
user = citec
group = citec
listen = /run/php/citec.sock
listen.owner = www-data
listen.group = www-data
pm = ondemand
pm.max_children = 10
pm.process_idle_timeout = 30s
; Anexos dos projetos até 20 MB (com folga para o resto do formulário). O nginx tem o mesmo limite (seção 5).
php_admin_value[upload_max_filesize] = 25M
php_admin_value[post_max_size] = 26M
```

```
sudo systemctl reload php8.4-fpm
sudo systemctl status php8.4-fpm
```

`storage/` e `bootstrap/cache/` precisam ser graváveis pelo `citec` (já são, se o clone foi feito por
ele).

## 5. nginx

O nginx atende em 443 (HTTPS), serve direto os arquivos de `public/` (CSS compilado, ícones, logo) e
manda o resto para o PHP-FPM:

```nginx
server {
  listen 443 ssl;
  server_name projetos.exemplo.edu.br;
  # ssl_certificate / ssl_certificate_key: certificado da faculdade (ou Let's Encrypt)

  root /srv/citec_projetos/public;
  index index.php;
  charset utf-8;
  client_max_body_size 26m;   # anexos de até 20 MB (o padrão do nginx, 1 MB, recusa o envio)

  location / {
    try_files $uri $uri/ /index.php?$query_string;
  }

  location ~ \.php$ {
    fastcgi_pass unix:/run/php/citec.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
    fastcgi_hide_header X-Powered-By;
  }

  location ~ /\.(?!well-known) {
    deny all;
  }
}

server {
  listen 80;
  server_name projetos.exemplo.edu.br;
  return 301 https://$host$request_uri;
}
```

```
sudo nginx -t && sudo systemctl reload nginx
curl -s https://projetos.exemplo.edu.br/up     # deve responder 200
```

O endpoint `/up` responde 200 quando a aplicação sobe, para monitoramento.

## 6. Migrações em produção

Antes de migrar, faça um backup (seção 8). Depois:

```
cd /srv/citec_projetos
make backup-prod
make migrate-prod
```

O `make migrate-prod` se recusa a rodar se o `.env` não tiver `APP_ENV=production`. Nunca rode
`make migrate`, `make db-setup` ou `make test` no servidor — esses alvos são do ambiente de
desenvolvimento.

## 7. Atualizar para uma nova versão

```
cd /srv/citec_projetos
php artisan down       # página de manutenção durante a troca
git pull
make assets            # pacotes novos, CSS recompilado e caches refeitos
make backup-prod       # cópia do banco antes de qualquer migração
make migrate-prod      # se houver migração nova (é seguro rodar sempre)
sudo systemctl reload php8.4-fpm
php artisan up
```

Para voltar uma versão: `git checkout <commit anterior>`, `make assets` e recarregar o PHP-FPM. Se a
versão nova tinha migração, prefira restaurar o backup feito antes dela (seção 8) a desfazer
migrações à mão.

## 8. Backup

Com o banco no próprio servidor, o backup é nosso. O `make backup-prod` grava uma cópia completa
(`pg_dump` em formato *custom*) com data e hora no nome, em `/var/backups/citec_projetos`, e apaga as
cópias com mais de 14 dias. Os valores podem ser trocados: `make backup-prod BACKUP_DIR=...
BACKUP_DIAS=30 BACKUP_BANCO=citec_production`.

**Os anexos dos projetos não estão no banco**: os arquivos ficam em
`/srv/citec_projetos/storage/app/private/anexos` (o banco só guarda nome e caminho). Copie essa pasta
junto com o backup do banco, por exemplo com `rsync -a` para outra máquina ou disco; restaurar só o
banco deixa os anexos apontando para arquivos que não existem.

Preparar a pasta uma vez:

```
sudo mkdir -p /var/backups/citec_projetos
sudo chown citec:citec /var/backups/citec_projetos
sudo chmod 700 /var/backups/citec_projetos
```

**Backup diário automático** com um timer do systemd.

`/etc/systemd/system/citec_projetos-backup.service`:

```ini
[Unit]
Description=CITEC - backup diário do banco

[Service]
Type=oneshot
User=citec
Group=citec
WorkingDirectory=/srv/citec_projetos
ExecStart=/usr/bin/make backup-prod
```

`/etc/systemd/system/citec_projetos-backup.timer`:

```ini
[Unit]
Description=CITEC - backup diário do banco (03:00)

[Timer]
OnCalendar=*-*-* 03:00:00
Persistent=true

[Install]
WantedBy=timers.target
```

```
sudo systemctl daemon-reload
sudo systemctl enable --now citec_projetos-backup.timer
systemctl list-timers citec_projetos-backup.timer     # próxima execução
sudo systemctl start citec_projetos-backup.service    # testar agora
ls -lh /var/backups/citec_projetos
```

As cópias ficam no mesmo disco do banco: protegem contra erro humano e migração ruim, **não** contra
perda do servidor. Vale combinar com a equipe de TI da faculdade uma cópia periódica dessa pasta para
outra máquina.

**Restaurar** uma cópia (coloque a aplicação em manutenção antes; `--clean` apaga e recria as tabelas):

```
cd /srv/citec_projetos
php artisan down
pg_restore --clean --if-exists --no-owner -d citec_production /var/backups/citec_projetos/citec-AAAAMMDD-HHMMSS.dump
php artisan up
```
