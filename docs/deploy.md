# Deploy — servidor da faculdade (sem Docker)

Processo escolhido: **Puma gerenciado pelo systemd, atrás de um proxy reverso** (nginx, Apache ou
Caddy), com o banco no branch `production` do Neon. Sem Docker, sem Capistrano: `git pull` + targets
do Makefile.

```
navegador ──HTTPS──> proxy reverso (TLS) ──HTTP──> Puma 127.0.0.1:3000 ──> Neon (branch production)
```

> Nada neste documento foi executado contra o branch `production`. Antes do primeiro deploy,
> confira cada passo no servidor.

## 1. Pré-requisitos no servidor

- Linux com `git`, `build-essential` (gcc/make), `libpq-dev` (cliente do PostgreSQL, para a gem
  `pg`) e `libyaml-dev`. Em Debian/Ubuntu:
  `sudo apt install git build-essential libpq-dev libyaml-dev`
- Um usuário de sistema próprio para a aplicação, ex.: `citec`
  (`sudo adduser --system --group --home /home/citec --shell /bin/bash citec`).
- **Ruby 3.3.6 via asdf**, instalado para o usuário `citec` (a versão está fixada em
  `.tool-versions`; 3.3.0 quebra o Rails 8.1):
  ```
  asdf plugin add ruby
  asdf install ruby 3.3.6
  ```
- Não precisa de Node: o Tailwind vem como binário pela gem `tailwindcss-rails`.
- Saída de rede para o Neon (porta 5432, região São Paulo).

## 2. Variáveis de ambiente

Ficam num arquivo lido pelo systemd, ex.: `/etc/citec_projetos.env`, com dono `root:citec` e
permissão `640`. **Nunca commitar.** Formato `NOME=valor`, uma por linha, **sem aspas** (as URLs do
Neon têm `&`, que o systemd aceita sem problema).

| Variável | Obrigatória | Para quê |
|---|---|---|
| `RAILS_ENV` | sim | `production` |
| `SECRET_KEY_BASE` | sim* | Assina cookies/sessão. Gerar uma vez com `bin/rails secret`. |
| `RAILS_MASTER_KEY` | não* | Só se preferir usar `config/credentials.yml.enc` em vez de `SECRET_KEY_BASE`. |
| `DATABASE_URL` | sim | URL **pooled** do branch `production` do Neon (usada pela aplicação). |
| `DATABASE_URL_UNPOOLED` | sim | URL **direta** do branch `production` (usada pelas migrações). |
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

Depois, com as variáveis carregadas (ver seção 5), aplique as migrações no branch `production`:

```
make migrate-prod
```

Não rode `db:seed` em produção: os dados de exemplo só existem para desenvolvimento (e o
`db/seeds.rb` já se recusa a rodar em produção). A migração que habilita a extensão `unaccent`
(usada na busca sem acento) funciona com o papel padrão do Neon, sem superusuário.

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

## 6. Migrações no branch `production`

As migrações sempre usam a URL direta (`DATABASE_URL_UNPOOLED`) — a pooled quebra o lock que o
Rails usa para não rodar duas migrações ao mesmo tempo. O `make migrate-prod` se recusa a rodar sem
ela.

Antes de migrar, crie no console do Neon um branch de segurança a partir do `production` (ou anote o
horário para usar o *restore* do Neon), e só então:

```
cd /srv/citec_projetos
set -f; export $(grep -Ev '^[[:space:]]*(#|$)' /etc/citec_projetos.env); set +f
make migrate-prod
```

Não use `source` no arquivo de variáveis: o `&` das URLs seria interpretado pelo shell. O `export
$(...)` acima não interpreta o `&`, e o `set -f` impede que o `?` das URLs seja tratado como curinga
de arquivo (os valores não podem ter espaços, o que já vale para essas variáveis). Nunca rode `make migrate` ou `make test` com as variáveis de produção carregadas — esses
alvos são do `.env` (dev) e do `.env.test` (test).

## 7. Atualizar para uma nova versão

```
cd /srv/citec_projetos
git pull
make                 # gems novas, se houver
make assets
set -f; export $(grep -Ev '^[[:space:]]*(#|$)' /etc/citec_projetos.env); set +f
make migrate-prod    # se houver migração nova (é seguro rodar sempre)
sudo systemctl restart citec_projetos
```

Para voltar uma versão: `git checkout <commit anterior>`, `make assets` e reiniciar o serviço. Se a
versão nova tinha migração, prefira restaurar o banco pelo branch de segurança do Neon a desfazer
migrações à mão.
