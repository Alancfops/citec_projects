---
name: backend-citec
description: Backend development guidance for the CITEC project manager (Ruby on Rails). Use this whenever writing or changing models, controllers, migrations, services, background jobs, or any server-side Ruby code in this project. Enforces test coverage on every backend change, clean-code/Rails-convention practices, and a required code-review pass after implementation. Covers the current stack (Rails, self-hosted PostgreSQL, Makefile-based task automation, no Docker) — flagged as a snapshot that can change as the project evolves, so re-check docs/requisitos.md if the stack seems out of date.
---

# Backend — CITEC Project Manager

Guidance for any server-side work in this repo: models, controllers, migrations, services, Rails config. This is a small internal tool (CESMAC/CITEC sector's semester project board, replacing a physical whiteboard) — an MVP with a handful of internal users, so favor straightforward Rails conventions over speculative architecture. See the `frontend-citec` skill for the view-layer/Tailwind/Stimulus side; this skill is the server side.

**Primary user:** the `backend-dev` subagent (`.claude/agents/backend-dev.md`) — a senior-backend persona that loads this skill before any backend work and is responsible for applying it (TDD/Minitest, clean code, the security notes below, and the `code-review` workflow). Delegate backend implementation tasks to it rather than doing ad hoc server-side work inline; if you're reading this skill directly outside that subagent, follow the same rules yourself.

## Stack (current snapshot — `docs/requisitos.md` is the source of truth)

- **Ruby on Rails**, chosen deliberately for this CRUD-heavy profile (Active Record fits well).
- **Self-hosted PostgreSQL** — local install in dev/test (`citec_development`, `citec_test`, parallel tests), on the college server in production (see `docs/deploy.md`). Replaced Neon on 2026-09-30.
- **No Docker**, dev or deploy.
- **Makefiles** wrap common tasks (setup, server, migrations, tests) instead of bare `rails`/`rake` commands — check the actual Makefile for real target names before assuming one exists (e.g. don't assume `make test` is the name without checking).
- **Hosting**: the college's own server, details (OS, deploy process) still TBD — don't bake deploy-specific assumptions into application code.
- **Test framework: Minitest** (user-confirmed 2026-09-22). Bundled with Rails, no new dependency, plain-Ruby assertions — fits the project's stated preference for fewer moving parts (no Docker, no separate Node build) better than adding `rspec-rails` would. Use Rails' built-in test generators and `ActiveSupport::TestCase`/`ActionDispatch::IntegrationTest` conventions, not RSpec's `describe`/`it` DSL.

**This section is a convenience summary, not the authority.** The user has said the stack is subject to change as the project progresses — if you're resuming work after a gap, or something here conflicts with `docs/requisitos.md` or the actual `Gemfile`/`Makefile`, trust the repo over this file and flag the drift.

## Testing: not optional

No backend change is done until it has a test covering it — this applies to every model, controller action, and migration-driven schema change, not just "the tricky parts."

**Tests come first, always (user-confirmed 2026-09-22) — this isn't a suggestion.** Load `superpowers:test-driven-development` before writing implementation code and write the failing test before the code that makes it pass. Writing the implementation first and backfilling a test afterward doesn't satisfy this rule, even if coverage ends up the same — the point is the test driving the design, not just existing at the end.

- **Models**: validations, associations, scopes, and any custom business logic (e.g. status-transition rules for a project).
- **Controllers**: at minimum the happy path per action, plus the realistic edge cases for this app — an empty board, a project with only required fields filled, an invalid status value, a board with zero projects.
- **Migrations**: if a migration encodes a rule (e.g. a not-null constraint, a default status), make sure a model/request test would actually catch a regression of that rule — a migration alone isn't a test.
- Run the suite via whatever the Makefile's test target actually is (check it, don't guess) rather than calling `rails test` directly by hand, per this project's Makefile-over-raw-commands convention.

## Clean code

- **Fat model, skinny controller** where it's a natural fit, but don't extract a service-object layer preemptively for plain CRUD — this MVP's controllers doing straightforward create/update/list is fine as-is. Add an abstraction when a controller action visibly starts doing several unrelated things, not before.
- **Rails naming conventions** throughout (singular model / plural controller / etc.) and names that say what something is, not abbreviations.
- **Avoid N+1 queries** — eager-load (`includes`) when a view or serializer will walk an association, especially the board → projects listing, which is the app's core screen.
- **One focused change per migration**, reversible where Rails can infer it. Never edit a migration that's already been run and committed — write a new one.
- No speculative flexibility: this app has one deploy target and a handful of users — don't add config options, feature flags, or multi-tenancy-shaped code for scenarios that aren't in scope (see `docs/requisitos.md` for what's actually in scope vs. explicitly deferred).

## Security in a no-auth MVP

The MVP has no login screen by design (a shared link, not public — see `docs/requisitos.md`). That's a deliberate scope decision, not an excuse to skip security thinking:

- Don't rely on unguessable/sequential IDs as a substitute for access control — the link being unlisted is the only barrier right now, so nothing behind it should assume a logged-in, authorized user beyond that.
- Watch for mass-assignment (use strong params, don't `permit!` broadly) and don't expose destructive actions (delete a project/board) behind a plain `GET`, even with no auth to bypass — CSRF and accidental-link-click protection still matter.
- Don't build around the no-auth assumption in ways that make adding real auth later painful (e.g. controllers that would be trivial to wrap in a `before_action` later vs. logic scattered so a login gate can't be inserted cleanly). Keep the door open, per the deferred-not-abandoned note in `docs/requisitos.md`.

## Workflow

1. Implement the backend change following the conventions above.
2. Write and run the tests covering it (see Testing section) — this is part of the same unit of work, not a follow-up task.
3. Run `code-review:code-review` on the diff before calling the work done. Tests confirm behavior; code review catches what tests don't — design smells, the security points above, N+1s a test wouldn't notice, style drift.

Backend work isn't finished until both tests pass and code-review has run — treat them as two separate required checks, not one covering the other.
