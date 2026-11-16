> Tradução para leitura de `.claude/skills/backend-citec/SKILL.md`. O original em inglês é o que o Claude Code carrega — edite lá se quiser mudar o comportamento.

---
name: backend-citec
description: Orientações de desenvolvimento backend para o gerenciador de projetos CITEC (Laravel + Livewire, PHP). Use sempre que escrever ou alterar models Eloquent, classes de componentes Livewire, controllers, rotas, migrations, seeders ou qualquer código PHP do lado servidor neste projeto. Exige cobertura de testes em toda mudança de backend, práticas de clean code/convenções Laravel e uma passada obrigatória de code-review depois da implementação. Cobre a stack atual (Laravel 13, Livewire 4, PostgreSQL próprio, automação de tarefas via Makefile, sem Docker) — marcada como um retrato que pode mudar conforme o projeto evolui, então confira de novo o docs/requisitos.md se a stack parecer desatualizada.
---

# Backend — Gerenciador de Projetos CITEC

Orientações para qualquer trabalho do lado servidor neste repositório: models Eloquent, classes de componentes Livewire (`app/Livewire`), controllers, rotas, migrations, seeders, configuração do Laravel. É uma ferramenta interna pequena (quadro de projetos do semestre do setor CITEC da CESMAC, substituindo um quadro branco físico) — um MVP com poucos usuários internos, então prefira convenções diretas do Laravel a arquitetura especulativa. Veja a skill `frontend-citec` para o lado de view (Blade/Tailwind/Alpine); esta skill é o lado servidor, incluindo a metade PHP de cada componente Livewire (propriedades, actions, validação, eventos).

**Usuário principal:** o subagente `backend-dev` (`.claude/agents/backend-dev.md`) — uma persona de backend sênior que carrega esta skill antes de qualquer trabalho de backend e é responsável por aplicá-la (TDD/PHPUnit, clean code, as notas de segurança abaixo e o fluxo de `code-review`). Delegue tarefas de implementação de backend a ele em vez de fazer trabalho de servidor improvisado na conversa principal; se você estiver lendo esta skill diretamente, fora desse subagente, siga as mesmas regras você mesmo.

## Stack (retrato atual — `docs/requisitos.md` é a fonte de verdade)

- **Laravel 13 (PHP 8.4)** — trocado pelo usuário em 2026-10-06 (antes: Ruby on Rails); mesmo comportamento, mesmo schema PostgreSQL. O Eloquent se encaixa bem no perfil pesado em CRUD.
- **Livewire 4** nas telas: componentes de página inteira em `app/Livewire` (`QuadroProjetos`, `ProjetoPagina`, `BuscaProjetos`) mais os filhos (`FormularioProjeto`, `EtapasProjeto`). Estado que deve sobreviver a um reload fica na URL (`#[Url]`); componentes conversam por eventos (`projeto-salvo`, `etapas-alteradas`). Propriedades de model que não podem ser adulteradas levam `#[Locked]`.
- **Regras de negócio ficam nos models** (`app/Models`): status calculado pelas etapas, scopes de busca/ordenação (SQL cru com `unaccent`, só expressões fixas — a entrada do usuário apenas escolhe uma delas), regras de validação (`Projeto::regras()`/`mensagens()`) reaproveitadas pelos formulários Livewire. O banco repete as regras essenciais como constraints CHECK/unique/FK.
- **PostgreSQL próprio** — instalado localmente em dev/teste (`citec_development`, `citec_test`; os testes em paralelo criam `citec_test_test_N`), no servidor da faculdade em produção (ver `docs/deploy.md`). `devs_responsaveis` é um `varchar[]` nativo, lido/gravado pelo cast `App\Casts\ListaPostgres`.
- **Semestre vigente (`Quadro::vigente()`)** vem da data da máquina (jan–jun = AAAA.1, jul–dez = AAAA.2) e é criado no primeiro acesso se faltar; um semestre futuro pode ser criado antes, mas só vira o padrão quando a data chegar. Os testes fixam a data em 15/10/2026 em `Tests\TestCase::setUp`.
- **Sem Docker**, nem em dev nem em deploy.
- **Makefiles** encapsulam as tarefas comuns (setup, servidor, migrations, testes) em vez de comandos `artisan`/`composer`/`npm` crus — confira o Makefile real para saber os nomes dos targets antes de presumir que um existe.
- **Hospedagem**: o servidor da própria faculdade, nginx + PHP-FPM (ver `docs/deploy.md`) — não embuta suposições específicas de deploy no código da aplicação.
- **Framework de testes: PHPUnit** (padrão do Laravel, rodando em paralelo). Todo teste estende `Tests\TestCase`, que usa `RefreshDatabase` e carrega os dados de exemplo (`DadosExemploSeeder`, os mesmos do `make db-setup`). Testes de model em `tests/Feature/Models`, testes de tela em `tests/Feature/Telas` (`Livewire::test(...)` para interações, `$this->get(...)` + `assertSeletor()` — uma asserção por seletor CSS sobre o HTML — para o markup renderizado).

**Esta seção é um resumo de conveniência, não a autoridade.** O usuário disse que a stack pode mudar conforme o projeto avança — se você estiver retomando o trabalho depois de um intervalo, ou se algo aqui conflitar com `docs/requisitos.md` ou com o `composer.json`/`Makefile` real, confie no repositório em vez deste arquivo e aponte a divergência.

## Testes: não são opcionais

Nenhuma mudança de backend está pronta até ter um teste cobrindo-a — isso vale para todo model, action de controller e mudança de schema via migration, não só para "as partes difíceis".

**Os testes vêm primeiro, sempre (confirmado pelo usuário em 2026-09-22) — isto não é uma sugestão.** Carregue `superpowers:test-driven-development` antes de escrever código de implementação e escreva o teste que falha antes do código que o faz passar. Escrever a implementação primeiro e completar com um teste depois não atende a esta regra, mesmo que a cobertura termine igual — a ideia é o teste guiar o design, não só existir no final.

- **Models**: validações, associações, scopes e qualquer lógica de negócio customizada (ex.: regras de transição de status de um projeto).
- **Controllers**: no mínimo o caminho feliz de cada action, mais os casos de borda realistas deste app — um quadro vazio, um projeto só com os campos obrigatórios preenchidos, um valor de status inválido, um quadro com zero projetos.
- **Migrations**: se uma migration codifica uma regra (ex.: uma restrição not-null, um status padrão), garanta que um teste de model/request realmente pegaria uma regressão dessa regra — uma migration sozinha não é um teste.
- Rode a suíte pelo target de teste que o Makefile realmente tem (confira, não chute) em vez de chamar `php artisan test` diretamente à mão, conforme a convenção do projeto de Makefile em vez de comandos crus.

## Clean code

- **Model gordo, componente magro** onde isso se encaixar naturalmente, mas não extraia uma camada de services/actions por antecipação para CRUD simples — actions do Livewire fazendo create/update/list direto está ótimo. Adicione uma abstração quando uma action visivelmente começar a fazer várias coisas não relacionadas, não antes.
- **Convenções de nomes do Laravel** em tudo, com os nomes de domínio em português do projeto (`Quadro`, `Projeto`, `Etapa`, `recalcularStatus()`) — nomes que dizem o que a coisa é, sem abreviações.
- **Evite queries N+1** — faça eager-load (`with`) quando uma view for percorrer uma relação, especialmente na listagem quadro → projetos, que é a tela central do app. Os testes de tela conferem que o número de consultas não cresce com o número de linhas.
- **Transações no Postgres:** uma exceção dentro de uma transação aberta a invalida — envolva em `DB::transaction()` (savepoint) comandos que podem bater numa violação de unicidade quando você captura o erro (ver `Quadro::criarProximo()`).
- **Uma mudança focada por migration**, com um `down()` que funcione. Nunca edite uma migration que já foi rodada e commitada — escreva uma nova.
- Nada de flexibilidade especulativa: este app tem um único destino de deploy e poucos usuários — não adicione opções de configuração, feature flags ou código com cara de multi-tenancy para cenários fora do escopo (veja `docs/requisitos.md` para o que está de fato no escopo e o que foi explicitamente adiado).

## Segurança num MVP sem autenticação

O MVP não tem tela de login por decisão de projeto (um link compartilhado, não público — ver `docs/requisitos.md`). Isso é uma decisão deliberada de escopo, não desculpa para deixar de pensar em segurança:

- Não confie em IDs difíceis de adivinhar/sequenciais como substituto de controle de acesso — o link não listado é a única barreira por enquanto, então nada por trás dele deve presumir um usuário logado e autorizado além disso.
- Cuidado com mass-assignment (mantenha o `$fillable` enxuto — `status` e `quadro_id` ficam de fora de propósito; marque propriedades de model do Livewire com `#[Locked]`) e não exponha ações destrutivas (apagar um projeto/quadro) atrás de um `GET` simples, mesmo sem autenticação para contornar — proteção contra CSRF e contra clique acidental em link continua importando.
- Não construa em cima da suposição de "sem autenticação" de um jeito que torne doloroso adicionar autenticação de verdade depois (ex.: rotas que seriam triviais de envolver num grupo com middleware `auth` mais tarde vs. lógica espalhada de modo que não dê para inserir um controle de login de forma limpa). Deixe a porta aberta, conforme a nota de "adiado, não abandonado" em `docs/requisitos.md`.

## Fluxo de trabalho

1. Implemente a mudança de backend seguindo as convenções acima.
2. Escreva e rode os testes que a cobrem (ver seção Testes) — isso faz parte da mesma unidade de trabalho, não é uma tarefa para depois.
3. Rode `code-review:code-review` no diff antes de dar o trabalho por encerrado. Testes confirmam comportamento; a revisão de código pega o que os testes não pegam — cheiros de design, os pontos de segurança acima, N+1 que um teste não perceberia, desvios de estilo.

O trabalho de backend não está terminado até os testes passarem e o code-review ter rodado — trate os dois como verificações obrigatórias separadas, e não um cobrindo o outro.
