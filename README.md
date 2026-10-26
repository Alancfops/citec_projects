# Gerenciador de Projetos — CITEC

Aplicação web interna para o setor de Inovação e Tecnologia (**CITEC**) da **CESMAC**, que substitui o quadro físico (whiteboard) usado hoje para acompanhar os projetos de software desenvolvidos a cada semestre pelos alunos do curso de Sistemas de Informação — em sua maioria, trabalhos de conclusão de curso (TCC).

> Status: MVP em desenvolvimento. Laravel 13 com Livewire/Tailwind (reescrito a partir da versão Rails em 06/10/2026); quadro por semestre (tabela ou kanban de etapas com arrastar e soltar), janela de detalhe do projeto com etapas e observação, filtros por status e finalidade, transferência de projeto entre semestres, busca entre semestres, área de registro de software, anexos e importação/exportação em CSV, Excel e PDF (os dois modelos de planilha do setor, com aviso do que vai ser exportado) já funcionam, persistidos em PostgreSQL próprio (local no desenvolvimento, no servidor da faculdade em produção). O escopo continua em `docs/`, e a configuração de skills/agentes do desenvolvimento assistido em `.claude/`.

## O problema

O controle atual depende de duas fontes soltas: um quadro físico com os dados de cada projeto e uma planilha separada com o orientador de cada um. Isso significa informação espalhada, nenhum histórico estruturado quando o quadro é reaproveitado a cada semestre, e nenhuma visibilidade de status além do que está escrito à mão.

## Como o sistema vai funcionar

- **Quadros por semestre** — os projetos são agrupados visualmente por semestre (ex: "2026.2", "2027.1"). O quadro do semestre vigente é exibido por padrão, com navegação para quadros de semestres anteriores.
- **Cadastro de projeto** — qualquer funcionário do setor pode cadastrar um novo projeto dentro do quadro do semestre corrente, sem limite de quantidade.
- **Consulta e edição** — clicar em um projeto abre seus dados completos para visualização e edição de qualquer campo.
- **Gestão de status** — o status de um projeto pode ser alterado a qualquer momento, sem restrição de transição (qualquer status pode virar qualquer outro).
- **Importar e exportar** — importa as planilhas do setor (CSV/Excel) com prévia antes de gravar. Exporta em CSV, Excel ou PDF (com as logos do CESMAC e do CITEC) **exatamente o que está na tela**, com a busca e os filtros aplicados. Isso serve de levantamento: filtre por finalidade ou status e exporte para ver quais tipos de projeto mais saem num semestre. O menu avisa quantos projetos vão sair antes de baixar. Detalhes em [`docs/requisitos.md`](docs/requisitos.md).
- **Virada de semestre** — o semestre vigente vem da data (jan–jun = .1, jul–dez = .2); ao iniciar um novo semestre, um novo quadro é criado; os quadros anteriores permanecem intactos como histórico permanente, nunca apagados.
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
| Backend | Laravel 13 (PHP 8.4) | Perfil de CRUD interno com poucos usuários simultâneos; Eloquent atende bem o modelo relacional |
| Banco de dados | PostgreSQL próprio | Instalado direto na máquina e no servidor (sem Docker, sem serviço externo); backup diário com `pg_dump` |
| Frontend/UI | Blade + Livewire (com Alpine.js) | Telas renderizadas no servidor e interativas, sem frontend separado (React/Vue) |
| CSS | Tailwind (via Vite) | Padrão do Laravel; Node/npm só como ferramenta de build |
| Testes | PHPUnit, TDD | Padrão do Laravel, roda em paralelo |
| Automação de tarefas | Makefiles | Em vez de comandos `artisan`/`composer`/`npm` diretos |
| Containerização | Nenhuma (sem Docker) | Restrição explícita do projeto, dev e deploy |
| Hospedagem | Servidor próprio da faculdade | nginx + PHP-FPM ([`docs/deploy.md`](docs/deploy.md)) |

Justificativas completas de cada escolha (incluindo alternativas descartadas, como Supabase e Firebase) estão em [`docs/prd.md`](docs/prd.md#10-stack-técnica).

## Como rodar

Pré-requisitos do sistema (Ubuntu/Debian):

- um PostgreSQL local (16) com um superusuário com o seu nome de usuário do sistema — sem senha, pelo socket;
- PHP 8.4 com as extensões `pdo_pgsql`, `mbstring`, `intl`, `zip` e `gd`, mais o [Composer](https://getcomposer.org/download/)
  (a versão exata está em `.tool-versions`; com [asdf](https://asdf-vm.com), `asdf install php` compila essa versão e
  precisa das bibliotecas de desenvolvimento listadas no plugin asdf-php; também serve o PHP do sistema ou do PPA
  `ondrej/php`, desde que seja a mesma versão);
- Node.js (versão em `.tool-versions`), só para compilar o CSS.

```
sudo apt install postgresql
sudo -u postgres createuser -s $USER
```

Depois, na pasta do projeto:

```
make install   # (ou só `make`) instala TUDO: composer, npm, .env, CSS e o banco com dados de demonstração
make start     # sobe o servidor em http://localhost:3001 (Laravel + Vite recompilando o CSS ao salvar)
```

O `make install` já roda o `make db-setup`, que cria o banco se preciso, aplica as migrações e carrega dados
fictícios para testar: 3 semestres (2025.2, 2026.1, 2026.2) e ~28 projetos em todas as etapas, com
projetos em revisão, transferidos, não finalizados e com observação. Pode repetir sem duplicar nada:

```
make db-setup  # só o banco (migrações + dados de exemplo)
```

Os bancos se chamam `citec_development` e `citec_test` (mais `citec_test_test_N`, um por processo nos
testes em paralelo) e são criados pelo `make db-setup`/`make test`. A conexão fica no `.env` (gerado pelo
`make` a partir do `.env.example`); se o Postgres não estiver na porta padrão 5432, ajuste `DB_PORT` nele —
os testes usam o mesmo `.env`, trocando só o nome do banco (`phpunit.xml`).

Outros comandos:

```
make migrate   # aplica migrações novas (rode após puxar mudanças que tragam migrações)
make test      # roda a suíte em paralelo
make lint      # Laravel Pint (estilo do código PHP)
```

Produção (no servidor, sem Docker): `make assets`, `make migrate-prod` e `make backup-prod` — passo a passo em
[`docs/deploy.md`](docs/deploy.md).

## Como contribuir

- **Branches:** a base é `develop`. Crie a sua a partir dela (`git switch develop && git pull && git switch -c feat/<nome>`)
  e abra o pull request de volta para `develop`. `main` só recebe `develop` em marcos estáveis.
- **Antes do PR:** `make test` e `make lint` precisam passar.
- **Backend:** models em `app/Models` (regras de negócio, busca e status calculado), telas como componentes
  Livewire em `app/Livewire`, rotas em `routes/web.php`, migrações em `database/migrations`.
- **Frontend:** views Blade em `resources/views` (`livewire/` para as telas, partials em `partials/`, `projetos/`
  e `etapas/`), interações pequenas com Alpine.js direto no markup, estilos com classes Tailwind nas views
  (entrada em `resources/css/app.css`).
  A paleta da marca, as regras mobile-first e os padrões de componente estão em
  [`.claude/skills/frontend-citec/SKILL.md`](.claude/skills/frontend-citec/SKILL.md) (tradução em
  [`docs/traducoes/skills/frontend-citec.md`](docs/traducoes/skills/frontend-citec.md)); as telas de
  referência do Figma estão em [`docs/figma/`](docs/figma/).
- **Mudou uma view?** Os testes de tela (`tests/Feature/Telas`) conferem o HTML por seletor CSS — rode `make test`;
  se um teste quebrar só porque o markup mudou de propósito, ajuste o teste junto no mesmo PR.
- **Claude Code:** o repositório já traz agentes e skills em `.claude/` (ex.: o agente `frontend-dev`).
