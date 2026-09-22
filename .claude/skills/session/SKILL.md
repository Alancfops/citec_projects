---
name: session
description: Use this whenever the user types /session, or asks to save, log, record, or wrap up a summary of the current work session. Generates a dated Markdown file summarizing what was done, what's still unresolved, and recommended next steps — saved locally under .claude/sessions/, gitignored, never committed or pushed to the CITEC repo.
---

# /session — session summary log

Produces a local-only record of the current working session, so the user (or a future session) can pick the project back up without re-deriving what happened. This is note-taking for the human, not project documentation — it never gets committed.

## Steps

1. **Get the real timestamp** — run `date "+%Y-%m-%d %H:%M"` (or equivalent) via Bash. Never guess or estimate the date/time from context; the system clock is the source of truth.
2. **Review the conversation so far** in this session (from the start, not just the last few turns) and write three sections:
   - **O que foi feito** — concrete outcomes: files created/edited, decisions made, skills/agents/config set up, commits or pushes, anything the user confirmed or corrected. Be specific (file paths, decision values), not vague ("worked on frontend stuff").
   - **O que ficou inconclusivo** — things started but not finished, questions asked that weren't answered yet, decisions explicitly left open or deferred, anything the user said "depois" / "mais tarde" about.
   - **Recomendações** — your own read on what should happen next, given where things stand. Concrete and actionable, not generic ("continue development").
3. **Ensure the ignore rule exists** — check `.gitignore` for a `.claude/sessions/` entry (or equivalent). If it's missing, add it before writing the file, so the very first session log is never at risk of being committed accidentally.
4. **Write the file** to `.claude/sessions/<YYYY-MM-DD_HHhMM>.md` (e.g. `.claude/sessions/2026-09-22_1432.md`), using the timestamp from step 1. Each `/session` call creates a new file — it's a log, not a single file that gets overwritten — and each one is self-contained (a full summary of the session up to that point, not just the delta since the last call), so any single file is readable on its own.

## Template

```markdown
# Sessão — {DD/MM/YYYY HH:MM}

## O que foi feito
- ...

## O que ficou inconclusivo
- ...

## Recomendações
- ...
```

## After writing

Tell the user the file path and confirm it's gitignored (don't just assume — state it plainly, since the whole point of this skill is that the file must never end up in a commit). Don't `git add` it, and don't reference its content in commit messages or PR descriptions.
