---
name: frontend-citec
description: Frontend design and implementation guidance for the CITEC project manager (Laravel Blade + Livewire + Alpine + Tailwind). Use this whenever building or changing any Blade view, layout, partial, Livewire component markup, Alpine snippet, or CSS/Tailwind class in this project — new pages, forms, the project board, status badges, navigation, etc. Also use it before running Figma-to-code work or asking for a code review on frontend changes in this repo. Covers the project's brand color system, softened (blue #4A6296, cyan-blue #49AFD4, yellow #F6D46F, off-white), mobile-first responsive rules, and which installed plugins to reach for at each stage (frontend-design for visual direction, figma for design import/handoff, code-review after implementation).
---

# Frontend — CITEC Project Manager

Guidance for any UI work in this repo: Blade views/partials (`resources/views`), the markup of Livewire components (`resources/views/livewire`), small Alpine.js behaviors, Tailwind classes (entry: `resources/css/app.css`, built by Vite). This is a small internal tool (semester project board for the CESMAC/CITEC sector) used by a handful of employees — favor clarity and speed over cleverness, but the visual identity below is a deliberate choice, not a placeholder, so keep it consistent across every screen.

**Primary user:** the `frontend-dev` subagent (`.claude/agents/frontend-dev.md`) — a senior-frontend persona that loads this skill before any frontend work and is responsible for applying it (palette, mobile-first, and the `frontend-design`/`code-review` workflow below). Delegate frontend implementation tasks to it rather than doing ad hoc UI work inline; if you're reading this skill directly outside that subagent, follow the same rules yourself.

## Color system: blue, cyan-blue, yellow, white

The palette is four official brand colors, confirmed exactly by the user (not derived from the logo image this time) — don't introduce other hues (grays for structure/text are fine; reserve red/green only for real semantic states like error/success if the app needs them later).

**This palette is locked** — no new color family (a library default, a Figma file that drifted, "just a nicer green") without the user explicitly saying to change it first. This is the one constraint in this skill that isn't left to implementation judgment; everything else about frontend work in this repo (component structure, layout, which Tailwind utilities to use) is up to whoever's implementing.

**The one standing exception: WCAG 2 contrast compliance.** You may — and should — move a color to a different stop *within its own generated scale* (e.g. `accent-600` → `accent-900`) when the hex needed to meet WCAG 2 contrast isn't the exact brand `DEFAULT`. This isn't a loophole to relitigate the palette; it's required accessibility work, per WCAG 2.1 Success Criterion 1.4.3 (Contrast Minimum, AA): text needs ≥4.5:1 contrast against its background (≥3:1 for large text, 18pt+/14pt-bold+), and SC 1.4.11 (Non-text Contrast): UI components and meaningful graphics need ≥3:1. Switching to a *different hue family* still requires asking the user first — only movement within the same color's tint/shade scale is pre-approved.

- **Blue `#4A6296`** — primary. Main actions, links, active nav state, headers/board titles.
- **Cyan-blue `#49AFD4`** — secondary. A brighter, more energetic blue for secondary actions, info states, icon accents, or anywhere `primary` would feel too heavy/dark. Keep `primary` and `secondary` visually distinct in the same view (e.g. primary for the main CTA, secondary for a lighter supporting action) rather than mixing them interchangeably.
- **Yellow `#F6D46F`** — accent. Use sparingly for highlights, badges that need to stand out (e.g. a status pill), hover/focus accents. Yellow as a large background reads poorly — use it as accent, not surface.
- **White** — base surface. In light mode `--color-white` is redefined to the off-white `#FCFCFD` and the page background (`zinc-50`) to `#F6F7F9`, so `bg-white` cards sit on a soft ice-gray, never pure white. Logo badge keeps `bg-[#fff]`.

These are **softened versions** of the official brand colors (`#2F4F95`, `#00AFEF`, `#FFCC29`, user-confirmed 2026-09-22): on 2026-10-07 the user found the originals too strong and chose "tons mais suaves" — less saturated, blue/cyan slightly lighter, yellow pastel, same hue families and same color distribution (blue header and sidebar, yellow CTA). Don't go back to the originals or soften further without asking. The source logo is saved at `docs/logo-cesmac-citec.png`; reuse it directly for the site header/favicon instead of recreating it.

**Verified contrast ratios** (computed against pure white `#FFFFFF`, using the WCAG relative-luminance formula — don't eyeball this, the results are unintuitive):

| Token | Hex | vs. white | WCAG result |
|---|---|---|---|
| `primary` DEFAULT/600 | `#4A6296` | 6.04:1 | passes AA text |
| `secondary` DEFAULT/600 | `#49AFD4` | 2.51:1 | **fails**, even large text |
| `secondary-700` | `#357E99` | 4.57:1 | passes AA text (barely — not on tinted backgrounds) |
| `secondary-800` | `#265B6E` | 7.49:1 | passes AA text |
| `accent` DEFAULT/600 | `#F6D46F` | 1.44:1 | **fails badly** |
| `accent-700` | `#B19950` | 2.78:1 | **fails**, even large text |
| `accent-800` | `#806E3A` | 4.99:1 | passes AA text |
| `accent-900` | `#544826` | 9.01:1 | passes AA text |

Practical rules that follow from this:
- **`primary` is safe as-is** for solid buttons/white text or as body text on white — no adjustment needed.
- **`secondary` DEFAULT/600 fails contrast outright.** Never use it as body text on white, nor as a solid button background with white text on top — use `secondary-800` for that (`bg-secondary-800 text-white`). Reserve `secondary` DEFAULT/600 for large decorative elements, icons, or borders where no text sits directly on/in it.
- **`accent` DEFAULT/600 is decorative only** — never as text color, never as a solid background with white text. Use it as a small highlight (border, dot, icon) or thin background strip, not as a surface text sits on.
- **Status-pill / badge pattern** (light background + darker text of the same family): use `bg-{color}-100 text-{color}-800` or `-900`, not `-700` — e.g. `bg-accent-100 text-accent-800` (4.75:1, passes) rather than `text-accent-700` (2.65:1, fails); `bg-secondary-100 text-secondary-800` (6.71:1) rather than `-700` (4.10:1, large-text only). `primary-700` on `primary-100` already passes comfortably (7.73:1) and doesn't need bumping.

Define them as Tailwind theme tokens instead of hardcoding hex values in views, so the palette stays a single source of truth:

They already live in `resources/css/app.css` as Tailwind v4 `@theme` variables (CSS-first config, no `tailwind.config.js`):

```css
@theme {
  --color-primary: #4A6296;   /* softened brand blue */
  --color-primary-50: #F4F6F9; /* ... 100–900: #E7EBF1 #D0D6E4 #AEB8D0 #8091B5 #6075A3 #4A6296 #35476C #26334E #192133 */
  --color-secondary: #49AFD4; /* softened brand cyan-blue */
  --color-secondary-50: #F4FAFC; /* ... 100–900: #E7F5F9 #D0EAF4 #ADDBEC #80C7E1 #5FB9D9 #49AFD4 #357E99 #265B6E #193B48 */
  --color-accent: #F6D46F;    /* softened brand yellow (pastel) */
  --color-accent-50: #FEFCF6; /* ... 100–900: #FEF9EC #FDF4DA #FBECBE #F9E19A #F7D980 #F6D46F #B19950 #806E3A #544826 */
}
```

`primary`, `secondary`, and `accent` (`600`/`DEFAULT`) are the softened brand colors; the other stops are a generated scale (50–500 mixed with white, 700–900 with black) for hover states, subtle backgrounds, and borders. `white` is redefined to `#FCFCFD` in light mode (via the variable, not by overriding `.bg-white`, so state variants like `peer-checked:bg-primary` still win). Use the semantic names in views (`bg-primary text-white`, `bg-secondary-100 text-secondary-800`, `bg-accent-100 text-accent-800` for a status pill — see the contrast table above for why `-800` and not `-700`) — not raw `blue-600`/`yellow-400` from Tailwind's default palette, which won't match the brand.

**Status colors are the one approved exception to the locked palette** (user-confirmed 2026-09-28): they work as indicator lights (traffic-light style), not brand colors, so they follow the Figma base screens (`docs/figma/`). Pill pattern `bg-*-50 border-*-{100|200} text-*-{600|700|800}`, defined once in `App\Support\Cores::STATUS` (etapa states in `Cores::ESTADO`/`PONTO`/`MARCADOR`):

| Status | Classes | Text contrast |
|---|---|---|
| Não iniciado | `bg-zinc-100 border-zinc-200 text-zinc-600` | 7.03:1 |
| Em andamento | `bg-secondary-50 border-secondary-200 text-secondary-800` | 6.88:1 |
| Concluído | `bg-green-50 border-green-200 text-green-700` | 4.79:1 |
| Não finalizado | `bg-orange-50 border-orange-100 text-orange-700` | 4.88:1 |

Green/orange stay reserved for status (and red for errors) — don't spread them to buttons, links or headers. Neutral grays in the Figma are Tailwind `zinc`.

## Dark mode (added 2026-10-06)

A class-based dark mode exists (`.dark` on `<html>`, set before CSS loads from the saved choice in `localStorage['tema']` or, without one, `prefers-color-scheme`; toggle button in `partials/alternar-tema`). **The brand colors don't change in dark mode**: the header band, sidebar and primary buttons stay `#4A6296`, accents stay `#F6D46F` with `accent-900` text on them. What adapts lives in one block at the end of `resources/css/app.css`:
- neutral `zinc`/`gray` variables are inverted, and the light tints (`*-50`…`*-200`) of primary/secondary/accent/green/orange/red are redefined as dark versions of the same hue — so existing classes follow automatically, without `dark:` everywhere;
- `bg-white` surfaces (and `.campo`, `.botao-secundario`) become the dark surface `#1c1f26`; `text-white` is untouched;
- colored text classes used on tints (`text-primary`, `text-primary-700`, `text-secondary-800`, `text-accent-800`, `text-green-700`, `text-orange-700`, `text-red-600/700`) get a lighter stop of the same family; `text-primary-100` keeps its original light tone (it sits on the blue band).

When adding UI: prefer the existing tokens; if a new color class sits on a tint, check it in dark mode too and add its light-stop override in that block. Something that must stay white in both themes (e.g. the logo badge) uses `bg-[#fff]`, not `bg-white`. Verify contrast (≥4.5:1 text) in both themes — the palette rule's WCAG exception applies the same way in dark mode.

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
