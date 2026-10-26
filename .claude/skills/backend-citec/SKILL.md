---
name: backend-citec
description: Backend development guidance for the CITEC project manager (Laravel + Livewire, PHP). Use this whenever writing or changing Eloquent models, Livewire component classes, controllers, routes, migrations, seeders, or any server-side PHP code in this project. Enforces test coverage on every backend change, clean-code/Laravel-convention practices, and a required code-review pass after implementation. Covers the current stack (Laravel 13, Livewire 4, self-hosted PostgreSQL, Makefile-based task automation, no Docker) — flagged as a snapshot that can change as the project evolves, so re-check docs/requisitos.md if the stack seems out of date.
---

# Backend — CITEC Project Manager

Guidance for any server-side work in this repo: Eloquent models, Livewire component classes (`app/Livewire`), controllers, routes, migrations, seeders, Laravel config. This is a small internal tool (CESMAC/CITEC sector's semester project board, replacing a physical whiteboard) — an MVP with a handful of internal users, so favor straightforward Laravel conventions over speculative architecture. See the `frontend-citec` skill for the view-layer (Blade/Tailwind/Alpine) side; this skill is the server side, including the PHP half of each Livewire component (properties, actions, validation, events).

**Primary user:** the `backend-dev` subagent (`.claude/agents/backend-dev.md`) — a senior-backend persona that loads this skill before any backend work and is responsible for applying it (TDD/PHPUnit, clean code, the security notes below, and the `code-review` workflow). Delegate backend implementation tasks to it rather than doing ad hoc server-side work inline; if you're reading this skill directly outside that subagent, follow the same rules yourself.

## Stack (current snapshot — `docs/requisitos.md` is the source of truth)

- **Laravel 13 (PHP 8.4)** — switched from Ruby on Rails on 2026-10-06 by the user; same behavior, same PostgreSQL schema. Eloquent fits the CRUD-heavy profile.
- **Livewire 4** for the screens: full-page components in `app/Livewire` (`QuadroProjetos`, `ProjetoPagina`, `BuscaProjetos`) plus children (`FormularioProjeto`, `EtapasProjeto`). State that should survive a reload lives in the URL (`#[Url]`); components talk through events (`projeto-salvo`, `etapas-alteradas`). Model properties that must not be tampered with get `#[Locked]`.
- **Business rules live in the models** (`app/Models`): status calculated from the etapas, search/sort scopes (raw SQL with `unaccent`, fixed expressions only — user input only ever picks one of them), validation rules (`Projeto::regras()`/`mensagens()`) reused by the Livewire forms. The DB repeats the essential rules as CHECK/unique/FK constraints.
- **Self-hosted PostgreSQL** — local install in dev/test (`citec_development`, `citec_test`, parallel tests create `citec_test_test_N`), on the college server in production (see `docs/deploy.md`). `devs_responsaveis` is a native `varchar[]`, read/written by the `App\Casts\ListaPostgres` cast.
- **Current semester (`Quadro::vigente()`)** comes from the machine date (Jan–Jun = YYYY.1, Jul–Dec = YYYY.2), created on first access if missing; a future semester can be created early but is not the default until its date. Tests freeze the date at 2026-10-15 in `Tests\TestCase::setUp`.
- **No Docker**, dev or deploy.
- **Makefiles** wrap common tasks (setup, server, migrations, tests, lint) instead of bare `artisan`/`composer`/`npm` commands — check the actual Makefile for real target names before assuming one exists.
- **Hosting**: the college's own server, nginx + PHP-FPM (see `docs/deploy.md`) — don't bake deploy-specific assumptions into application code.
- **Test framework: PHPUnit** (Laravel's default, run in parallel). Every test extends `Tests\TestCase`, which uses `RefreshDatabase` and seeds the sample data (`DadosExemploSeeder`, same data as `make db-setup`). Model tests in `tests/Feature/Models`, screen tests in `tests/Feature/Telas` (`Livewire::test(...)` for interactions, `$this->get(...)` + `assertSeletor()` — a CSS-selector assertion over the HTML — for rendered markup).

**This section is a convenience summary, not the authority.** The user has said the stack is subject to change as the project progresses — if you're resuming work after a gap, or something here conflicts with `docs/requisitos.md` or the actual `composer.json`/`Makefile`, trust the repo over this file and flag the drift.

## Testing: not optional

No backend change is done until it has a test covering it — this applies to every model, controller action, and migration-driven schema change, not just "the tricky parts."

**Tests come first, always (user-confirmed 2026-09-22) — this isn't a suggestion.** Load `superpowers:test-driven-development` before writing implementation code and write the failing test before the code that makes it pass. Writing the implementation first and backfilling a test afterward doesn't satisfy this rule, even if coverage ends up the same — the point is the test driving the design, not just existing at the end.

- **Models**: validation rules, relations, scopes, and any custom business logic (e.g. status-transition rules for a project).
- **Livewire components / controllers**: at minimum the happy path per action, plus the realistic edge cases for this app — an empty board, a project with only required fields filled, an invalid status value, a board with zero projects.
- **Migrations**: if a migration encodes a rule (e.g. a not-null constraint, a default status), make sure a model/request test would actually catch a regression of that rule — a migration alone isn't a test.
- Run the suite via whatever the Makefile's test target actually is (check it, don't guess) rather than calling `php artisan test` directly by hand, per this project's Makefile-over-raw-commands convention.

## Clean code

- **Fat model, skinny component** where it's a natural fit, but don't extract a service/action layer preemptively for plain CRUD — Livewire actions doing straightforward create/update/list are fine as-is. Add an abstraction when an action visibly starts doing several unrelated things, not before.
- **Laravel naming conventions** throughout, with the project's Portuguese domain names (`Quadro`, `Projeto`, `Etapa`, `recalcularStatus()`) — names that say what something is, not abbreviations.
- **Avoid N+1 queries** — eager-load (`with`) when a view will walk an association, especially the board → projects listing, which is the app's core screen. Screen tests assert the query count doesn't grow with the number of rows.
- **Postgres transactions:** an exception inside an open transaction aborts it — wrap statements that may hit a unique violation in `DB::transaction()` (savepoint) when you catch the error (see `Quadro::criarProximo()`).
- **One focused change per migration**, with a working `down()`. Never edit a migration that's already been run and committed — write a new one.
- No speculative flexibility: this app has one deploy target and a handful of users — don't add config options, feature flags, or multi-tenancy-shaped code for scenarios that aren't in scope (see `docs/requisitos.md` for what's actually in scope vs. explicitly deferred).

## Security in a no-auth MVP

The MVP has no login screen by design (a shared link, not public — see `docs/requisitos.md`). That's a deliberate scope decision, not an excuse to skip security thinking:

- Don't rely on unguessable/sequential IDs as a substitute for access control — the link being unlisted is the only barrier right now, so nothing behind it should assume a logged-in, authorized user beyond that.
- Watch for mass-assignment (keep `$fillable` tight — `status` and `quadro_id` are deliberately out; mark Livewire model properties `#[Locked]`) and don't expose destructive actions (delete a project/board) behind a plain `GET`, even with no auth to bypass — CSRF and accidental-link-click protection still matter.
- Don't build around the no-auth assumption in ways that make adding real auth later painful (e.g. routes that would be trivial to wrap in an `auth` middleware group later vs. logic scattered so a login gate can't be inserted cleanly). Keep the door open, per the deferred-not-abandoned note in `docs/requisitos.md`.

## Workflow

1. Implement the backend change following the conventions above.
2. Write and run the tests covering it (see Testing section) — this is part of the same unit of work, not a follow-up task.
3. Run `code-review:code-review` on the diff before calling the work done. Tests confirm behavior; code review catches what tests don't — design smells, the security points above, N+1s a test wouldn't notice, style drift.

Backend work isn't finished until both tests pass and code-review has run — treat them as two separate required checks, not one covering the other.
