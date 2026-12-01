# Prompt — frontend: budget page polishing, round 2 (no spec)

Paste the part below into Claude Code, opened in `C:\projects\angular-frontend-toolbox`, on the branch `spec/009-budget-polishing`. Sonnet 5.5 is enough.

---

Follow-up of commit `0626aed` (budget forecast card and planned vs actual table) on `spec/009-budget-polishing`, **not pushed yet**. The owner reviewed the design again and wants the page lighter, without losing information. **No spec (owner's decision).** Follow every other rule in `CLAUDE.md`.

## Reference

- New layout: `specs/009-mobile-first-redesign/design-reference/budget-polishing/MobBudget.dc.html` (untracked, add it to the commit). Static canvas markup: inline styles and `{{…}}` / `<sc-for>` / `<sc-if>` are the canvas format, not code to copy; colours map to `--ui-*` tokens; figures are sample data.
- Also update row 8 of `specs/009-mobile-first-redesign/design-reference/README.md` to describe the page below, and point it to `budget-polishing/MobBudget.dc.html`.
- Current code: `apps/expenses-management/src/app/budget/` (`pages/budget-page`, parts `forecast-card`, `compare-card`, `lines-table`, `amount-sheet`, support `overview.ts`).

## Changes (top to bottom)

1. **Month strip, compact.** Each item shows the short month name and a small status dot only (closed: neutral, current: accent, planned: brand, to do: hollow with a dashed border). The full status stays in the item's accessible name (« nov. : En cours »). If `ui-month-strip` (toolbox) can't do this, add a `compact` input to it (presentational, catalog state, test), don't fork it in the app.

2. **One card instead of `forecast-card` + `compare-card`**, with a segmented control **« Prévu | Réel »** at the top (toolbox segmented control; default « Prévu »; the choice is not persisted).
   - **Prévu:** label « Revenu prévu après dépenses », badge (« Équilibré » ≥ 0 / « Au-dessus du revenu » < 0 with icon), big signed figure, the stacked bar (expense lines / saving / remainder) with a **one-line legend** under it (« Dépenses 2 500 · Épargne 200 · Reste 100 », swatches). The four-line sum (revenu prévu − dépenses prévues − épargne prévue = reste) moves into a **« Voir le détail » / « Masquer le détail » disclosure** (`aria-expanded`), closed by default. Keep the « no expected income yet » state from round 1. Editing expected income and planned saving: from the detail rows (buttons opening the `AmountSheet`).
   - **Réel:** label « Reste à dépenser », badge as on the dashboard hero, big figure, meter real / planned, line « {real} / {planned} DT dépensés · {n} % » and « {n} j restants » (current month), « Mois clos » (past), nothing (future).
   - **Both views:** a small bottom line « Revenu reçu {actual} / {expected} DT » with a check icon (accessible name « Reçu en entier ») when actual ≥ expected. This replaces the « Revenu reçu » row of `compare-card`.
   - Each amount appears **once** on the page (no repeated planned total in several places).
   - Delete `forecast-card` and `compare-card` (and their specs) if the new part replaces them; name the new part `month-card` (or a better name that fits the code).

3. **« Ligne par ligne » table: keep it as it is** (Catégorie · Prévu · Réel · Écart, saving row tagged « Épargne », over lines red + striped bar + icon, Hors budget, Total, the note). The owner wants it unchanged.
   - Section header, in this order: **« + Ligne »** (outlined pill button, accessible name « Ajouter une ligne au budget »), « Modifier » (shortened from « Modifier le budget »), then a **⋯ menu** (`ui-menu`, icon-only button « Plus d'actions ») holding **« Copier le budget de {mois} »** with its existing confirmation.
   - « + Ligne » opens the category picker in `plan` mode, then the `AmountSheet` for the planned amount; the new line is added to the draft, highlighted briefly in the table (no animation under reduced motion), and the save bar appears. **Remove the add-line button at the bottom of the list** (owner: it forced a scroll), so the action exists once. The « Ajouter » of the Hors budget block stays as it is.

Unchanged: empty state for a month without a plan, « Déjà connu pour … », off-plan list, save bar, `AmountSheet`, all API calls.

## Rules

- i18n: add / remove keys in `public/i18n/fr.json`, `en.json`, `ar.json` (Arabic as draft); no unused keys left.
- `--ui-*` tokens only, logical properties, RTL-safe (`<bdi>` for amounts; bar, meter and disclosure chevron mirror correctly), touch targets ≥ 44 px, `prefers-reduced-motion` respected.
- Tests: the switch (default Prévu, switching shows the other view, `aria-checked`), the disclosure (closed by default, opens, `aria-expanded`), the received-income line (check shown or not), the compact strip accessible names, the copy action from the ⋯ menu, « + Ligne » (picker → amount → new draft line, no bottom button left), and everything round 1 tested that still applies.
- Run `npx nx affected -t lint test --base=main --output-style=static` (Windows prefix from `CLAUDE.md` if needed) and fix every failure. No builds, no e2e, no browser.
- **Amend** commit `0626aed` instead of adding a new one (it's not pushed); keep its message or adjust it to `feat(expenses): budget month card with planned and actual views, line table [spec 009 follow-up]`. Do not push or open a PR until I ask. Never mention Claude, Anthropic or AI.

When done, give me: files changed, keys added/removed, toolbox change (if any), test result.
