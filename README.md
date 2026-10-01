# Gerenciador de Projetos — CITEC

Aplicação web interna para o setor de Inovação e Tecnologia (**CITEC**) da **CESMAC**, que substitui o quadro físico (whiteboard) usado hoje para acompanhar os projetos de software desenvolvidos a cada semestre pelos alunos do curso de Sistemas de Informação — em sua maioria, trabalhos de conclusão de curso (TCC).

> Status: MVP em desenvolvimento. Rails 8.1 com Hotwire/Tailwind; quadro, painel de detalhe e cadastro/edição de projetos já funcionam, persistidos em PostgreSQL próprio (local no desenvolvimento, no servidor da faculdade em produção). O escopo continua em `docs/`, e a configuração de skills/agentes do desenvolvimento assistido em `.claude/`.

## O problema

O controle atual depende de duas fontes soltas: um quadro físico com os dados de cada projeto e uma planilha separada com o orientador de cada um. Isso significa informação espalhada, nenhum histórico estruturado quando o quadro é reaproveitado a cada semestre, e nenhuma visibilidade de status além do que está escrito à mão.

## Como o sistema vai funcionar

- **Quadros por semestre** — os projetos são agrupados visualmente por semestre (ex: "2026.2", "2027.1"). O quadro do semestre vigente é exibido por padrão, com navegação para quadros de semestres anteriores.
- **Cadastro de projeto** — qualquer funcionário do setor pode cadastrar um novo projeto dentro do quadro do semestre corrente, sem limite de quantidade.
- **Consulta e edição** — clicar em um projeto abre seus dados completos para visualização e edição de qualquer campo.
- **Gestão de status** — o status de um projeto pode ser alterado a qualquer momento, sem restrição de transição (qualquer status pode virar qualquer outro).
- **Virada de semestre** — ao iniciar um novo semestre, um novo quadro é criado; os quadros anteriores permanecem intactos como histórico permanente, nunca apagados.
- **Acesso** — sem tela de login no MVP. O acesso é controlado apenas por quem recebe o link da aplicação, restrito aos funcionários do setor. Autenticação é uma evolução futura possível, não um requisito do MVP.

Requisitos completos e histórico de decisões: [`docs/requisitos.md`](docs/requisitos.md) e [`docs/prd.md`](docs/prd.md).

## Modelo de dados (UML)

O domínio é simples de propósito: um **Quadro** (semestre) agrupa vários **Projetos**. Nenhuma outra entidade é necessária no MVP — professor, aluno solicitante, desenvolvedores e orientador são campos do próprio projeto, não cadastros à parte, já que ninguém além do setor CITEC realmente usa o sistema.

```mermaid
classDiagram
    class Quadro {
        +id: bigint
        +semestre: string
        +created_at: datetime
        +updated_at: datetime
    }

    class Projeto {
        +id: bigint
        +quadro_id: bigint
        +nome: string
        +professor_cliente: string
        +aluno_solicitante: string
        +devs_responsaveis: string[]
        +curso_setor_solicitante: string
        +finalidade: enum
        +finalidade_outro: string
        +orientador: string
        +status: enum
        +created_at: datetime
        +updated_at: datetime
    }

    class Status {
        <<enumeration>>
        nao_iniciado
        em_andamento
        concluido
        nao_finalizado
    }

    Quadro "1" --> "0..*" Projeto : possui
    Projeto --> Status : status
```

Notas sobre o modelo:

- **`Quadro`** (ex: "2026.2") é a única entidade além de `Projeto` — não tem campos próprios além do identificador de semestre.
- **`devs_responsaveis`** é modelado como uma lista de nomes (array de string, nativo do Postgres) em vez de uma tabela `Aluno` separada — o projeto não precisa gerenciar perfis de aluno/professor, apenas registrar os nomes envolvidos em cada projeto.
- **`finalidade`** é opcional e vem de uma lista fixa (`tcc`, `mestrado`, `pos_graduacao`, `uso_interno`, `outro`); com `outro`, `finalidade_outro` guarda o texto digitado.
- **`status`** é um enum com valor padrão `nao_iniciado` na criação; qualquer transição para qualquer outro status é permitida, sem máquina de estados.
- Sem autenticação no MVP, portanto não há entidade de usuário/sessão no modelo.

## Stack técnica

| Camada | Escolha | Por quê |
|---|---|---|
| Backend | Ruby on Rails | Perfil de CRUD interno com poucos usuários simultâneos; Active Record atende bem o modelo relacional |
| Banco de dados | PostgreSQL próprio | Instalado direto na máquina e no servidor (sem Docker, sem serviço externo); backup diário com `pg_dump` |
| Frontend/UI | Hotwire (Turbo + Stimulus) | Padrão do Rails, evita frontend separado (React/Vue) e build com Node |
| CSS | Tailwind (via gem) | Sem pipeline Node separado |
| Testes | Minitest, TDD | Já vem com o Rails, sem dependência nova |
| Automação de tarefas | Makefiles | Em vez de comandos `rails`/`rake` diretos |
| Containerização | Nenhuma (sem Docker) | Restrição explícita do projeto, dev e deploy |
| Hospedagem | Servidor próprio da faculdade | systemd + Puma atrás de proxy reverso ([`docs/deploy.md`](docs/deploy.md)) |

Justificativas completas de cada escolha (incluindo alternativas descartadas, como Supabase e Firebase) estão em [`docs/prd.md`](docs/prd.md#10-stack-técnica).

## Como rodar

Pré-requisitos do sistema (Ubuntu/Debian): um PostgreSQL local (16) com um superusuário com o seu nome
de usuário do sistema — sem senha, pelo socket — e o Ruby 3.3.6 (fixado em `.ruby-version`/`.tool-versions`;
com [asdf](https://asdf-vm.com) o `make` instala sozinho, com rbenv/mise basta instalar essa versão).

```
sudo apt install postgresql libpq-dev
sudo -u postgres createuser -s $USER
```

Depois, na pasta do projeto:

```
make           # instala TODAS as dependências: Ruby (via asdf), gems, foreman e o CSS do Tailwind
make db-setup  # cria o banco se preciso, aplica as migrações e carrega os dados de exemplo (pode repetir)
make start     # sobe o servidor em http://localhost:3000 (Rails + Tailwind recompilando ao salvar)
```

Não há Node/npm: Tailwind roda pela gem e o JavaScript vem por importmap. Também não é preciso
`config/master.key` para desenvolver.

Os bancos se chamam `citec_development` e `citec_test` (mais `citec_test_N`, um por processo nos
testes em paralelo) e são criados pelo `make db-setup`/`make test`. Se o Postgres não estiver na porta
padrão 5432, crie `.env` **e** `.env.test` (gitignored; o dotenv não lê o `.env` nos testes) com
`PGPORT=<porta>`.

Outros comandos:

```
make migrate   # aplica migrações novas (rode após puxar mudanças que tragam migrações)
make test      # recria o banco de teste a partir do schema e roda a suíte em paralelo
make lint      # rubocop
```

Produção (no servidor, sem Docker): `make assets`, `make migrate-prod` e `make backup-prod` — passo a passo em
[`docs/deploy.md`](docs/deploy.md).

## Como contribuir

- **Branches:** a base é `develop`. Crie a sua a partir dela (`git switch develop && git pull && git switch -c feat/<nome>`)
  e abra o pull request de volta para `develop`. `main` só recebe `develop` em marcos estáveis.
- **Antes do PR:** `make test` e `make lint` precisam passar.
- **Frontend:** views ERB em `app/views` (partials com `_`), Stimulus em `app/javascript/controllers`,
  estilos com classes Tailwind direto nas views (entrada em `app/assets/tailwind/application.css`).
  A paleta da marca, as regras mobile-first e os padrões de componente estão em
  [`.claude/skills/frontend-citec/SKILL.md`](.claude/skills/frontend-citec/SKILL.md) (tradução em
  [`docs/traducoes/skills/frontend-citec.md`](docs/traducoes/skills/frontend-citec.md)); as telas de
  referência do Figma estão em [`docs/figma/`](docs/figma/).
- **Mudou uma view?** Os testes de controller conferem o HTML com `assert_select` — rode `make test`; se um teste
  quebrar só porque o markup mudou de propósito, ajuste o teste junto no mesmo PR.
- **Claude Code:** o repositório já traz agentes e skills em `.claude/` (ex.: o agente `frontend-dev`).
