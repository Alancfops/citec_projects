# Deploy — servidor da faculdade (sem Docker)

Processo escolhido: **Puma gerenciado pelo systemd, atrás de um proxy reverso** (nginx, Apache ou
Caddy), com o PostgreSQL instalado no mesmo servidor. Sem Docker, sem Capistrano: `git pull` + targets
do Makefile.

```
navegador ──HTTPS──> proxy reverso (TLS) ──HTTP──> Puma 127.0.0.1:3000 ──socket──> PostgreSQL (citec_production)
```

> Nada neste documento foi executado no servidor ainda. Antes do primeiro deploy, confira cada passo.

## 1. Pré-requisitos no servidor

- Linux com `git`, `build-essential` (gcc/make), `libpq-dev` (cliente do PostgreSQL, para a gem
  `pg`), `libyaml-dev` e o servidor `postgresql` (16 ou mais novo). Em Debian/Ubuntu:
  `sudo apt install git build-essential libpq-dev libyaml-dev postgresql`
- Um usuário de sistema próprio para a aplicação, ex.: `citec`
  (`sudo adduser --system --group --home /home/citec --shell /bin/bash citec`).
- **Ruby 3.3.6 via asdf**, instalado para o usuário `citec` (a versão está fixada em
  `.tool-versions`; 3.3.0 quebra o Rails 8.1):
  ```
  asdf plugin add ruby
  asdf install ruby 3.3.6
  ```
- Não precisa de Node: o Tailwind vem como binário pela gem `tailwindcss-rails`.
- **Banco:** um papel no Postgres com o mesmo nome do usuário `citec` (autenticação *peer* pelo
  socket — sem senha, sem porta aberta na rede) e o banco `citec_production`, dono `citec`:
  ```
  sudo -u postgres createuser citec
  sudo -u postgres createdb -O citec citec_production
  ```
  O papel não precisa ser superusuário: a migração que habilita a extensão `unaccent` (busca sem
  acento) funciona para o dono do banco, porque a extensão é *trusted* desde o PostgreSQL 13.

## 2. Variáveis de ambiente

Ficam num arquivo lido pelo systemd, ex.: `/etc/citec_projetos.env`, com dono `root:citec` e
permissão `640`. **Nunca commitar.** Formato `NOME=valor`, uma por linha, **sem aspas**.

| Variável | Obrigatória | Para quê |
|---|---|---|
| `RAILS_ENV` | sim | `production` |
| `SECRET_KEY_BASE` | sim* | Assina cookies/sessão. Gerar uma vez com `bin/rails secret`. |
| `RAILS_MASTER_KEY` | não* | Só se preferir usar `config/credentials.yml.enc` em vez de `SECRET_KEY_BASE`. |
| `DATABASE_URL` | sim | `postgresql:///citec_production` — banco local, pelo socket, com o usuário do sistema (`citec`). |
| `RAILS_ALLOWED_HOSTS` | recomendada | Domínios aceitos, separados por vírgula. Sem ela, qualquer `Host` é aceito. |
| `RAILS_ASSUME_SSL` | não | Padrão `true` (o proxy termina o TLS). `false` só sem HTTPS. |
| `RAILS_FORCE_SSL` | não | Padrão `true` (redireciona para HTTPS, cookies seguros, HSTS). `false` só sem HTTPS. |
| `PORT` | não | Porta do Puma, padrão `3000`. |
| `PUMA_BIND_HOST` | recomendada | `127.0.0.1`: o Puma só atende o proxy, não a rede. |
| `RAILS_MAX_THREADS` | não | Threads do Puma (padrão 3). |
| `WEB_CONCURRENCY` | não | Processos do Puma (padrão 1; suficiente para o uso interno). |
| `RAILS_LOG_LEVEL` | não | Padrão `info`. |
| `BUNDLE_DEPLOYMENT` / `BUNDLE_WITHOUT` | recomendada | `1` e `development:test`, para instalar só as gems de produção. |

\* Um dos dois basta; o recomendado é `SECRET_KEY_BASE`.

**HTTPS:** o padrão é seguro. Se o servidor da faculdade não tiver certificado (acesso só por HTTP
na rede interna), defina `RAILS_ASSUME_SSL=false` e `RAILS_FORCE_SSL=false` — mas o ideal é colocar
TLS no proxy e deixar os padrões. O endpoint de saúde `/up` fica fora do redirecionamento para HTTPS
e da checagem de host, para monitoramento local.

Os logs vão para o STDOUT, que o systemd guarda no journal (`journalctl -u citec_projetos`).

## 3. Primeira instalação

Como usuário `citec`:

```
git clone git@github.com:Alancfops/citec_projects.git /srv/citec_projetos
cd /srv/citec_projetos
bundle config set --local deployment true
bundle config set --local without "development test"
make            # bundle install
make assets     # pré-compila CSS/JS em public/assets (não precisa das chaves nem do banco)
```

Depois, com as variáveis carregadas (ver seção 6), aplique as migrações no banco de produção:

```
make migrate-prod
```

Não rode `db:seed` em produção: os dados de exemplo só existem para desenvolvimento (e o
`db/seeds.rb` já se recusa a rodar em produção).

## 4. Serviço systemd

`/etc/systemd/system/citec_projetos.service`:

```ini
[Unit]
Description=CITEC - Gerenciador de Projetos (Puma)
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
User=citec
Group=citec
WorkingDirectory=/srv/citec_projetos
EnvironmentFile=/etc/citec_projetos.env
Environment=PATH=/home/citec/.asdf/shims:/home/citec/.asdf/bin:/usr/local/bin:/usr/bin:/bin
ExecStart=/home/citec/.asdf/shims/bundle exec puma -C config/puma.rb
Restart=always
RestartSec=5
TimeoutStopSec=30

[Install]
WantedBy=multi-user.target
```

```
sudo systemctl daemon-reload
sudo systemctl enable --now citec_projetos
sudo systemctl status citec_projetos
curl -s http://127.0.0.1:3000/up     # deve responder 200
journalctl -u citec_projetos -f      # acompanhar os logs
```

## 5. Proxy reverso

O proxy atende em 443 (HTTPS), termina o TLS e repassa para `127.0.0.1:3000`, preservando o `Host` e
informando o protocolo original. Exemplo em nginx:

```nginx
server {
  listen 443 ssl;
  server_name projetos.exemplo.edu.br;
  # ssl_certificate / ssl_certificate_key: certificado da faculdade (ou Let's Encrypt)

  location / {
    proxy_pass http://127.0.0.1:3000;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto https;
  }
}

server {
  listen 80;
  server_name projetos.exemplo.edu.br;
  return 301 https://$host$request_uri;
}
```

O domínio usado aqui precisa estar em `RAILS_ALLOWED_HOSTS`. O Puma serve os arquivos de
`public/` (inclusive `public/assets`), então o proxy não precisa de configuração extra para eles.

## 6. Migrações em produção

Antes de migrar, faça um backup (seção 8). Depois:

```
cd /srv/citec_projetos
export $(grep -Ev '^[[:space:]]*(#|$)' /etc/citec_projetos.env)
make backup-prod
make migrate-prod
```

O `make migrate-prod` se recusa a rodar sem `DATABASE_URL`. Os valores do arquivo de variáveis não
podem ter espaços (o `export $(...)` separa por espaço), o que já vale para todas as variáveis acima.
Nunca rode `make migrate`, `make db-setup` ou `make test` no servidor — esses alvos são do ambiente
de desenvolvimento.

## 7. Atualizar para uma nova versão

```
cd /srv/citec_projetos
git pull
make                 # gems novas, se houver
make assets
export $(grep -Ev '^[[:space:]]*(#|$)' /etc/citec_projetos.env)
make backup-prod     # cópia do banco antes de qualquer migração
make migrate-prod    # se houver migração nova (é seguro rodar sempre)
sudo systemctl restart citec_projetos
```

Para voltar uma versão: `git checkout <commit anterior>`, `make assets` e reiniciar o serviço. Se a
versão nova tinha migração, prefira restaurar o backup feito antes dela (seção 8) a desfazer
migrações à mão.

## 8. Backup

Com o banco no próprio servidor, o backup é nosso. O `make backup-prod` grava uma cópia completa
(`pg_dump` em formato *custom*) com data e hora no nome, em `/var/backups/citec_projetos`, e apaga as
cópias com mais de 14 dias. Os dois valores podem ser trocados: `make backup-prod BACKUP_DIR=...
BACKUP_DIAS=30`.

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
EnvironmentFile=/etc/citec_projetos.env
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

**Restaurar** uma cópia (pare a aplicação antes; `--clean` apaga e recria as tabelas):

```
sudo systemctl stop citec_projetos
export $(grep -Ev '^[[:space:]]*(#|$)' /etc/citec_projetos.env)
pg_restore --clean --if-exists --no-owner -d "$DATABASE_URL" /var/backups/citec_projetos/citec-AAAAMMDD-HHMMSS.dump
sudo systemctl start citec_projetos
```
