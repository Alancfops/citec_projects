---
name: frontend-citec
description: Frontend design and implementation guidance for the CITEC project manager (Laravel Blade + Livewire + Alpine + Tailwind). Use this whenever building or changing any Blade view, layout, partial, Livewire component markup, Alpine snippet, or CSS/Tailwind class in this project — new pages, forms, the project board, status badges, navigation, etc. Also use it before running Figma-to-code work or asking for a code review on frontend changes in this repo. Covers the color system taken from the Lovable reference screens (blue #1D4ED8 for selection, yellow #FACC15 for the main action, slate neutrals, emerald for done, Manrope), mobile-first responsive rules, and which installed plugins to reach for at each stage (frontend-design for visual direction, figma for design import/handoff, code-review after implementation).
---

# Frontend — CITEC Project Manager

Guidance for any UI work in this repo: Blade views/partials (`resources/views`), the markup of Livewire components (`resources/views/livewire`), small Alpine.js behaviors, Tailwind classes (entry: `resources/css/app.css`, built by Vite). This is a small internal tool (semester project board for the CESMAC/CITEC sector) used by a handful of employees — favor clarity and speed over cleverness, but the visual identity below is a deliberate choice, not a placeholder, so keep it consistent across every screen.

**Primary user:** the `frontend-dev` subagent (`.claude/agents/frontend-dev.md`) — a senior-frontend persona that loads this skill before any frontend work and is responsible for applying it (palette, mobile-first, and the `frontend-design`/`code-review` workflow below). Delegate frontend implementation tasks to it rather than doing ad hoc UI work inline; if you're reading this skill directly outside that subagent, follow the same rules yourself.

## Color system: Lovable reference (blue, yellow, slate, emerald)

On 2026-10-08 the user replaced the softened CESMAC palette with the style of their Lovable reference screens (project "Color Harmony Studio", `e96d8ed7-3f65-483f-afe4-8d04dd113ba4`, readable through the `lovable` MCP: `src/routes/index.tsx` + `src/styles.css`). That project is now the visual reference for layout, density and color — check it before inventing a new pattern.

**This palette is locked** — no new color family without the user explicitly asking. Moving within a family's own scale for WCAG 2 contrast (SC 1.4.3 text ≥4.5:1, SC 1.4.11 UI ≥3:1) is pre-approved.

Tokens live in `resources/css/app.css` (`@theme`, Tailwind v4, no config file):
- **Exact hexes ("Paleta sugerida" the user sent, 2026-10-08)** — light: page `#F8FAFC`, cards/menus `#FFFFFF`, stage columns `#F1F5F9`, borders `#E2E8F0`, text `#0F172A`, secondary text `#475569`, blue `#1D4ED8`, yellow `#FACC15`. Dark: page `#111827`, cards `#1F2937`, columns `#182230`, borders `#374151`, text `#F1F5F9`, secondary `#CBD5E1`, blue `#60A5FA`, yellow `#FACC15`. The `slate` scale is pinned to these in `@theme` and in the `.dark` block.
- **`primary`** = Tailwind blue shifted one step: `DEFAULT`/`600` `#1D4ED8` (blue-700 v3, 6.7:1 on white), `700` `#1e40af`, `800` `#1e3a8a`, `50–500` = Tailwind v3 blue-50…500. Use for **selection** (active filter, segment, current semester: `bg-primary-100 text-primary-700` — not a solid fill), links, the current stage segment, focus rings. Solid `bg-primary text-white` only for small things (pagination current page, counters).
- **`accent`** = Tailwind yellow, `DEFAULT` `#FACC15`. **Only the main action** per view (Novo projeto, Criar projeto, Salvar, Importar, Editar projeto): `.botao-acao` (`bg-accent text-slate-800`, hover `accent-500`). Never as text color. Tints `accent-50/200` + `text-accent-800` for the "Transferido" seal and "Em revisão".
- **Neutrals: `slate`** (not zinc/gray). Page `bg-slate-50`, surfaces pure `bg-white`, borders `slate-200`, kanban columns `bg-slate-100`, secondary text `slate-600`.
- **Status** (`App\Support\Cores`): Não iniciado `slate`, Em andamento `primary-50/200/700`, Concluído `emerald-50/200/700`, Não finalizado `orange`. Stage dots: concluída `emerald-600`, em andamento `primary`, em revisão `accent`, pendente `slate-200`. Red only for errors.
- Font: **Manrope** (Google Fonts, in `layouts/app`), headings `font-extrabold`.
- **Scale: phone `html { font-size: 110% }` (user, 2026-10-23: zoom 110% read better); desktop (from `md`) `99%` (user, 2026-10-26: 90% browser zoom on top of that felt better on the monitor). Breakpoints in `@theme` are multiplied to match (sm/md ×1.1, lg+ ×0.99), since rem media queries ignore the html font-size. Write sizes in `rem` (Tailwind scale or `text-[0.8125rem]`), never `px`: px doesn't follow the base. Hairlines, radii and shadows in px are fine.
- The header shows only "CITEC." (dot in `text-primary`) + "Gerenciador de projetos"; the rail top has the blue layers-icon tile, as in the reference. The CESMAC/CITEC logo (`public/logo-cesmac-citec.png`) remains the favicon.

Layout patterns from the reference (already implemented — reuse them): white top bar with outline Exportar/Importar + theme icon + yellow CTA; white collapsible left rail (68px ↔ 244px) with nav, semesters and "+"; breadcrumb → big title → "N projetos · ● N concluídos" + period on the right; search box with an embedded "Todos os semestres →" shortcut that opens the right-hand search panel (`quadro/busca` + `livewire/busca-projetos`); square-ish filter chips with counts; kanban columns with a numbered square badge, compact cards (finalidade eyebrow, title, professor, curso, 5-segment progress, initials) and a "+" per stage; white modals with a blue uppercase eyebrow (`.sobretitulo`).

## Dark mode

Class-based (`.dark` on `<html>`, from `localStorage['tema']` or `prefers-color-scheme`; toggle in `partials/alternar-tema`). One block at the end of `resources/css/app.css` adapts everything so views rarely need `dark:`:
- `slate` scale inverted (page `#111827`, surfaces `#1F2937` via `.dark .bg-white`, inputs `#111827`);
- light tints (`primary-50…200`, `accent-50…200`, `emerald-50/200`, `orange`, `red`) redefined as dark versions of the same hue;
- text-only tones (`primary-700`, `emerald-700`, `accent-800`, `orange-700`) redefined as lighter stops **through the variable**, so variants like `peer-checked:text-primary-700` follow; in dark `primary` itself becomes `#60A5FA`, so solid `bg-primary`/`.botao-primario` get dark text (`#111827`) from a class rule. Don't use `primary-700` as a background (hover of `.botao-primario` is `primary-800`).
- The yellow CTA keeps dark text in both themes.

When adding UI, prefer existing tokens; if a new colored text sits on a tint, check it in dark mode and extend that block. Verify contrast (≥4.5:1 text) in both themes.

## Mobile-first responsiveness

Tailwind is mobile-first by default (unprefixed utilities = smallest screen; `sm:`/`md:`/`lg:` add overrides upward) — write every view that way, don't retrofit:

1. Style for the smallest viewport first with no breakpoint prefix. Get it fully usable on a phone before adding anything else.
2. Add `sm:`/`md:`/`lg:` variants only to *enhance* the layout on more space (e.g. a single-column project list becomes a grid at `md:grid-cols-2`), never to fix something broken at small size.
3. Common patterns for this app: the project board list should stack as cards on mobile and can move to a table/grid on `md:+`; forms should be single-column full-width inputs on mobile; nav should collapse (hamburger or simple stacked links) below `md:`.
4. Test every new/changed view at a phone-width viewport first, then widen — not the other way around.
5. There's no separate JS framework: interactivity comes from Livewire (`wire:click`, `wire:model.live`, events) and small Alpine snippets in the markup (`x-data`, `x-on`) for focus management and the like — Alpine ships with Livewire, don't add it via npm. Keep a real `href` on links that Livewire intercepts (`wire:click.prevent`), so they still work in a new tab or before JS loads, and keep state in the URL (`#[Url]` on the component) so reloads and shared links land on the same view.
6. Give elements inside `@foreach` a `wire:key`, and keep ids stable across re-renders (tests and focus rely on them, e.g. `linha-projeto-{id}`, `etapa-{id}-{estado}`).

## Workflow — which plugin to reach for

1. **Visual direction / a new screen from scratch** — load `frontend-design:frontend-design` before making layout/typography/color-usage decisions. It helps avoid generic-looking defaults; apply its guidance within the brand palette above (primary/secondary/accent/white), don't let it introduce a different color family.
2. **Working from a Figma file** (if the user shares a design or wants one built) — use the `figma:*` skills (`figma-design-to-code` to implement a given Figma frame as Blade views, `figma-use`/`figma-generate-design` if pushing app screens back into Figma). Always load the specific figma skill before calling its underlying tool, per that plugin's own instructions.
3. **After implementing or changing frontend code** — run `code-review:code-review` on the diff before considering the work done. This catches correctness issues (missing `wire:key`s, Livewire actions/events that don't exist, N+1s introduced by a new view, missing `mobile-first` breakpoints) independent of the visual/design pass above — treat it as a separate, required step, not optional polish.

Don't skip straight to code-review without the design pass on new UI, and don't treat the design pass as a substitute for code-review — they check different things (aesthetics/consistency vs. correctness).
