---
name: frontend-citec
description: Frontend design and implementation guidance for the CITEC project manager (Rails + Hotwire + Tailwind). Use this whenever building or changing any view, layout, partial, Stimulus controller, or CSS/Tailwind class in this project — new pages, forms, the project board, status badges, navigation, etc. Also use it before running Figma-to-code work or asking for a code review on frontend changes in this repo. Covers the project's official brand color system (blue #2F4F95, cyan-blue #00AFEF, yellow #FFCC29, white), mobile-first responsive rules, and which installed plugins to reach for at each stage (frontend-design for visual direction, figma for design import/handoff, code-review after implementation).
---

# Frontend — CITEC Project Manager

Guidance for any UI work in this repo: Rails views/partials, Tailwind classes, Stimulus controllers, Turbo Frames/Streams. This is a small internal tool (semester project board for the CESMAC/CITEC sector) used by a handful of employees — favor clarity and speed over cleverness, but the visual identity below is a deliberate choice, not a placeholder, so keep it consistent across every screen.

**Primary user:** the `frontend-dev` subagent (`.claude/agents/frontend-dev.md`) — a senior-frontend persona that loads this skill before any frontend work and is responsible for applying it (palette, mobile-first, and the `frontend-design`/`code-review` workflow below). Delegate frontend implementation tasks to it rather than doing ad hoc UI work inline; if you're reading this skill directly outside that subagent, follow the same rules yourself.

## Color system: blue, cyan-blue, yellow, white

The palette is four official brand colors, confirmed exactly by the user (not derived from the logo image this time) — don't introduce other hues (grays for structure/text are fine; reserve red/green only for real semantic states like error/success if the app needs them later).

**This palette is locked** — no new color family (a library default, a Figma file that drifted, "just a nicer green") without the user explicitly saying to change it first. This is the one constraint in this skill that isn't left to implementation judgment; everything else about frontend work in this repo (component structure, layout, which Tailwind utilities to use) is up to whoever's implementing.

**The one standing exception: WCAG 2 contrast compliance.** You may — and should — move a color to a different stop *within its own generated scale* (e.g. `accent-600` → `accent-900`) when the hex needed to meet WCAG 2 contrast isn't the exact brand `DEFAULT`. This isn't a loophole to relitigate the palette; it's required accessibility work, per WCAG 2.1 Success Criterion 1.4.3 (Contrast Minimum, AA): text needs ≥4.5:1 contrast against its background (≥3:1 for large text, 18pt+/14pt-bold+), and SC 1.4.11 (Non-text Contrast): UI components and meaningful graphics need ≥3:1. Switching to a *different hue family* still requires asking the user first — only movement within the same color's tint/shade scale is pre-approved.

- **Blue `#2F4F95`** — primary. Main actions, links, active nav state, headers/board titles.
- **Cyan-blue `#00AFEF`** — secondary. A brighter, more energetic blue for secondary actions, info states, icon accents, or anywhere `primary` would feel too heavy/dark. Keep `primary` and `secondary` visually distinct in the same view (e.g. primary for the main CTA, secondary for a lighter supporting action) rather than mixing them interchangeably.
- **Yellow `#FFCC29`** — accent. Use sparingly for highlights, badges that need to stand out (e.g. a status pill), hover/focus accents. Yellow as a large background reads poorly — use it as accent, not surface.
- **White `#FFFFFF`** — base surface. Cards, page background, content areas. Pair with light gray (`gray-50`/`gray-100`) for subtle separation between cards and background, since pure white-on-white has no depth.

These are the official brand hex values (user-confirmed 2026-09-22) — don't substitute different shades without asking. The source logo is saved at `docs/logo-cesmac-citec.png`; reuse it directly for the site header/favicon instead of recreating it.

**Verified contrast ratios** (computed against white, using the WCAG relative-luminance formula — don't eyeball this, the results are unintuitive):

| Token | Hex | vs. white | WCAG result |
|---|---|---|---|
| `primary` DEFAULT/600 | `#2F4F95` | 7.86:1 | passes AA text |
| `secondary` DEFAULT/600 | `#00AFEF` | 2.51:1 | **fails**, even large text |
| `secondary-700` | `#0082B1` | 4.35:1 | passes large text/UI only, not normal text |
| `secondary-800` | `#005C7E` | 7.41:1 | passes AA text |
| `accent` DEFAULT/600 | `#FFCC29` | 1.51:1 | **fails badly** |
| `accent-700` | `#B78B00` | 3.13:1 | passes large text/UI only |
| `accent-800` | `#846500` | 5.47:1 | passes AA text |
| `accent-900` | `#5C4700` | 8.91:1 | passes AA text |

Practical rules that follow from this:
- **`primary` is safe as-is** for solid buttons/white text or as body text on white — no adjustment needed.
- **`secondary` DEFAULT/600 fails contrast outright.** Never use it as body text on white, nor as a solid button background with white text on top — use `secondary-800` for that (`bg-secondary-800 text-white`). Reserve `secondary` DEFAULT/600 for large decorative elements, icons, or borders where no text sits directly on/in it.
- **`accent` DEFAULT/600 is decorative only** — never as text color, never as a solid background with white text. Use it as a small highlight (border, dot, icon) or thin background strip, not as a surface text sits on.
- **Status-pill / badge pattern** (light background + darker text of the same family): use `bg-{color}-100 text-{color}-800` or `-900`, not `-700` — e.g. `bg-accent-100 text-accent-800` (4.97:1, passes) rather than `text-accent-700` (2.85:1, fails); `bg-secondary-100 text-secondary-800` (6.30:1) rather than `-700` (3.70:1, large-text only). `primary-700` on `primary-100` already passes comfortably (9.24:1) and doesn't need bumping.

Define them as Tailwind theme tokens instead of hardcoding hex values in views, so the palette stays a single source of truth:

```js
// tailwind.config.js (or config/tailwind/application.js, gem-based)
theme: {
  extend: {
    colors: {
      primary: {
        DEFAULT: '#2F4F95', // official brand blue
        50: '#EEF2FA', 100: '#DAE3F5', 200: '#B6C7EB', 300: '#86A2DE',
        400: '#567DD0', 500: '#325CB8', 600: '#2A4D99', 700: '#1C3569',
        800: '#112041', 900: '#070C19',
      },
      secondary: {
        DEFAULT: '#00AFEF', // official brand cyan-blue
        50: '#EAF9FF', 100: '#D1F2FF', 200: '#A3E6FE', 300: '#65D6FF',
        400: '#28C5FF', 500: '#00ABEA', 600: '#00AEEF', 700: '#0082B1',
        800: '#005C7E', 900: '#00374B',
      },
      accent: {
        DEFAULT: '#FFCC29', // official brand yellow
        50: '#FFFAEA', 100: '#FFF4D1', 200: '#FEE9A3', 300: '#FFDA65',
        400: '#FFCB28', 500: '#EAB200', 600: '#FFCC29', 700: '#B78B00',
        800: '#846500', 900: '#5C4700',
      },
    }
  }
}
```

`primary`, `secondary`, and `accent` (`600`/`DEFAULT`) are the exact official colors; the other stops are a generated tint/shade scale for hover states, subtle backgrounds, and borders. `white` is Tailwind's built-in `#FFFFFF`, used as-is — no custom token needed. Use the semantic names in views (`bg-primary text-white`, `bg-secondary-100 text-secondary-800`, `bg-accent-100 text-accent-800` for a status pill — see the contrast table above for why `-800` and not `-700`) — not raw `blue-600`/`yellow-400` from Tailwind's default palette, which won't match the brand.

**Status colors are the one approved exception to the locked palette** (user-confirmed 2026-09-28): they work as indicator lights (traffic-light style), not brand colors, so they follow the Figma base screens (`docs/figma/`). Pill pattern `bg-*-50 border-*-{100|200} text-*-{600|700|800}`, defined once in `ProjetosHelper::CLASSES_STATUS`:

| Status | Classes | Text contrast |
|---|---|---|
| Não iniciado | `bg-zinc-100 border-zinc-200 text-zinc-600` | 7.03:1 |
| Em andamento | `bg-secondary-50 border-secondary-200 text-secondary-800` | 6.88:1 |
| Concluído | `bg-green-50 border-green-200 text-green-700` | 4.79:1 |
| Não finalizado | `bg-orange-50 border-orange-100 text-orange-700` | 4.88:1 |

Green/orange stay reserved for status (and red for errors) — don't spread them to buttons, links or headers. Neutral grays in the Figma are Tailwind `zinc`.

## Mobile-first responsiveness

Tailwind is mobile-first by default (unprefixed utilities = smallest screen; `sm:`/`md:`/`lg:` add overrides upward) — write every view that way, don't retrofit:

1. Style for the smallest viewport first with no breakpoint prefix. Get it fully usable on a phone before adding anything else.
2. Add `sm:`/`md:`/`lg:` variants only to *enhance* the layout on more space (e.g. a single-column project list becomes a grid at `md:grid-cols-2`), never to fix something broken at small size.
3. Common patterns for this app: the project board list should stack as cards on mobile and can move to a table/grid on `md:+`; forms should be single-column full-width inputs on mobile; nav should collapse (hamburger or simple stacked links) below `md:`.
4. Test every new/changed view at a phone-width viewport first, then widen — not the other way around.
5. Since there's no separate JS framework, Stimulus controllers handling things like a mobile nav toggle should be small and progressively-enhance the HTML (the page should still make sense if JS is slow to attach, since Turbo/Stimulus loads after initial HTML).

## Workflow — which plugin to reach for

1. **Visual direction / a new screen from scratch** — load `frontend-design:frontend-design` before making layout/typography/color-usage decisions. It helps avoid generic-looking defaults; apply its guidance within the brand palette above (primary/secondary/accent/white), don't let it introduce a different color family.
2. **Working from a Figma file** (if the user shares a design or wants one built) — use the `figma:*` skills (`figma-design-to-code` to implement a given Figma frame as Rails views, `figma-use`/`figma-generate-design` if pushing app screens back into Figma). Always load the specific figma skill before calling its underlying tool, per that plugin's own instructions.
3. **After implementing or changing frontend code** — run `code-review:code-review` on the diff before considering the work done. This catches correctness issues (broken Turbo Stream targets, N+1s introduced by a new view, missing `mobile-first` breakpoints) independent of the visual/design pass above — treat it as a separate, required step, not optional polish.

Don't skip straight to code-review without the design pass on new UI, and don't treat the design pass as a substitute for code-review — they check different things (aesthetics/consistency vs. correctness).
