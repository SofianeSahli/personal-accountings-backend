# Prompt — frontend: budget page polishing (follow-up of spec 009, no spec)

Paste the part below into Claude Code, opened in `C:\projects\angular-frontend-toolbox`. Sonnet 5.5 is enough.

---

The owner wants the budget page (`/budget`) to show the month's forecast more clearly. **No spec for this change: the owner waives it** (follow-up polish of spec 009). Write the code directly, but follow every other rule in `CLAUDE.md` (architecture, conventions, tests, commits).

## 0. Branch

- `git fetch`. Spec 009 and the component-folder refactor are on `refactor/component-folders` (not in `main` yet). If `origin/main` now contains `refactor/component-folders`, branch from `origin/main`; otherwise branch from `origin/refactor/component-folders`.
- Branch name: `spec/009-budget-polishing`.
- `package-lock.json` has a local change unrelated to this work: leave it out of the commit.

## 1. Read (only these)

- `apps/expenses-management/src/app/budget/` — page `pages/budget-page/`, parts `budget-summary`, `plan-line-row`, `off-plan-list`, `known-rules-card`, `amount-sheet`, data `models.ts`, `budget-draft.ts`, support `overview.ts`, `off-plan.ts`.
- `specs/009-mobile-first-redesign/requirements.md` (section on the budget, REQ 9.x) and `design-reference/README.md` row 8, for what must keep working.
- `C:\projects\personal-accountings-backend\specs\008-budget\contract.md`: what `income`, `saving`, `expenses.actual`, `expenses.off_plan` and `expenses.remaining` contain. **Check there** whether `expenses.actual` includes off-plan spending and how `remaining` is computed; reuse that, never recompute it differently.

## 2. What the page must show (top to bottom, phone first)

Sample figures are from the design (November: income 2 800, expense lines 2 500, saving 200); use real data.

Keep as they are: the month strip, the empty state for a month without a plan (copy / start fresh), « Déjà connu pour … », the off-plan list with « Ajouter », the `AmountSheet` editing and the save bar that appears only when the draft has changes.

**A. New card « Revenu prévu après dépenses »** (replaces the current `budget-summary` overview card and the two separate « Revenu attendu » / « Épargne prévue » rows):

- Big figure = **expected income − planned spending**, where **planned spending = sum of planned expense lines + planned saving** (savings count as spending). From the draft, so it updates while editing. Signed: `+100 DT`, `−150 DT`.
- Badge: « Équilibré » (success) when ≥ 0; « Au-dessus du revenu » (danger, with an icon, never colour alone) when < 0.
- A stacked horizontal bar over the expected income: expense lines, saving, remainder (when negative: no remainder segment, and the bar shows the overflow). Hidden data as text for screen readers (`role="img"` + `aria-label` with the three amounts).
- A small sum with swatches matching the bar:
  `Revenu prévu 2 800 DT` / `− Dépenses prévues 2 500 DT` / `− Épargne prévue 200 DT` / `= Reste après dépenses +100 DT`, then one line « Total des dépenses prévues, épargne incluse : 2 700 DT ».
- « Revenu prévu » and « Épargne prévue » rows are buttons that open the `AmountSheet` to edit them (the editing the removed rows used to do).
- No expected income yet: instead of the big figure, a line « Ajoutez votre revenu prévu pour voir ce qu'il reste » with a button opening the income `AmountSheet`.
- Keep the « Copier le budget de {mois} » action somewhere on the page (end of this card is fine).

**B. New card « Prévu et réel »:**

- Two tiles: « Dépenses prévues » (planned spending, saving included) and « Dépenses réelles » (actual expenses + actual saving, same scope as planned).
- A meter of real / planned with « {n} % du prévu » and « Reste à dépenser {amount} » (from the backend `remaining` logic plus the saving still to put aside; an over-plan line never offsets another one — keep the rule of `support/overview.ts`).
- Header right: « au {date} · {n} j restants » for the current month (`daysLeft`); « Mois clos » for a past month; nothing for a future month.
- Bottom row: « Revenu reçu {actual} / {expected} prévus », with a check icon when actual ≥ expected.

**C. Table « Ligne par ligne »** (replaces the current list of plan lines; keep `plan-line-row` if it can become a table row, else replace it):

- Header row: Catégorie · Prévu · Réel · Écart, amounts right-aligned, `tabular-nums`, in the book's currency without the unit (note under the table: « Montants en DT. Un dépassement ne compense jamais une autre ligne. », currency from the book).
- One row per plan line: name + a thin meter (warning ≥ 85 %, over > 100 % striped + icon, as today), planned, actual, gap = planned − actual (`+54`, `0`, `−14`; over lines in the danger colour **and** with the icon). Tapping a row opens the `AmountSheet` as today.
- A saving row tagged « Épargne » (badge) using `saving.planned` / `saving.actual`, editable like the others.
- « Hors budget · {n} opérations » row (no planned, no gap), then a « Total » row: planned spending, real spending, reste à dépenser.
- A « Modifier le budget » link-button in the section header that scrolls to / focuses the first row (editing stays per row).

## 3. Rules

- App code only (`apps/expenses-management/src/app/budget/`); no toolbox change unless a component is missing — if one is (stacked bar), say so and ask before adding it to `shared/`.
- Styles: `--ui-*` tokens only, logical properties, RTL-safe (`<bdi>` for amounts; the stacked bar and meters mirror in RTL). Touch targets ≥ 44 px.
- Text: new keys in `public/i18n/fr.json`, `en.json` and `ar.json` (Arabic marked as draft like the others). Remove keys that are no longer used.
- Money: integer minor units and `@shared/util-format` only.
- Tests (Vitest, jsdom): update or replace `budget-summary.spec`, `plan-line-row.spec`, `budget-page.spec`; add tests for the forecast maths (remainder positive, zero, negative; no expected income; saving included in planned and real; over line not offsetting; past / current / future month header).
- Run `npx nx affected -t lint test --base=main --output-style=static` (Windows prefix from `CLAUDE.md` if needed) and fix every failure. No builds, no e2e, no browser.
- Add one line under spec 009 in `specs/README.md`: « Follow-up: budget polishing (forecast card, planned vs actual, line table), branch `spec/009-budget-polishing`, no spec (owner). »
- One commit at the end: `feat(expenses): budget forecast card and planned vs actual table [spec 009 follow-up]`. Do not push or open a PR until I ask. Never mention Claude, Anthropic or AI.

When done, give me: files changed, keys added/removed, test result, and anything you could not match from the backend contract.
