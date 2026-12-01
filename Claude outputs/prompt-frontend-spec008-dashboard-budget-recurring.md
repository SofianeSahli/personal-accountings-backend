# Frontend spec 008 — Dashboard, budget and recurring operations (requirements → design → tasks, stop before code)

Repo: `angular-frontend-toolbox`.

**Before you start:** `fix/007-mobile-polish` is merged into `main`, and the backend's `specs/008-budget/contract.md` has been approved by the owner. If either isn't true, stop and say so.

Branch: `spec/008-dashboard-budget-recurring` from an up-to-date `main`.

Follow `CLAUDE.md` exactly. In this session, write `specs/008-dashboard-budget-recurring/requirements.md`, `design.md` and `tasks.md` from `specs/_templates`, then **stop before any production code**. The owner reviews the three phases together at the end, so set each file's status to "Draft — awaiting approval". Run no tests, lint or builds, and don't serve or open a browser.

## How to run this session

1. Read only what you need: `CLAUDE.md`, `specs/README.md` (instead of the full earlier specs), `specs/007-categories-operations/*` (the model to follow), `docs/ARCHITECTURE.md` sections you need for new toolbox parts, and these backend contracts (in `../personal-accountings-backend/specs/`):
   - `007-summary/contract.md`: totals by type, category tree, members, days, months.
   - `008-budget/contract.md`: plans, actual, statuses, "Reste à dépenser".
   - `006-transactions/contract.md`: only "Shared rules" and the **recurring rules** sections (`GET/POST/PATCH/DELETE books/{book}/recurring-rules`) and the `recurring_rule_id` field of an entry.
2. **Ask every open question in ONE batch before you write anything** (the list below, plus any you find). Give a recommendation with each question. Never invent answers. After the answers, write all three files without asking again.
3. Keep the spec lean: link to earlier specs and to backend contracts instead of restating them.
4. Renumbering: the frontend roadmap item 8 becomes "008 Dashboard, budget and recurring operations (backend specs 006 recurring rules, 007, 008)". Later items become 009 Production readiness, 010 Capacitor, 011 Public launch. Update `docs/ROADMAP.md` and the "Next" line of `specs/README.md`.
5. Don't commit or push unless the owner asks. When he does: one commit, `docs(expenses): dashboard, budget and recurring spec [spec 008]`, with no AI mention anywhere.

## Scope

### A. Dashboard: `/` (Accueil), replacing the `BookHome` placeholder

The UX direction was approved on 2026-11-21 (research summary). Every card belongs to the selected book and the selected month (month switcher, kept as context across the drill-downs).

- **Hero:** "Reste à dépenser" from the budget endpoint, in whole units of the currency (whole dinars for TND), with the per-day amount (remaining ÷ days left, today included) and "Dépensé ce mois" beside it.
- **Without a plan for the month:** don't show a misleading balance. Show "Dépensé ce mois" compared with the same day last month (two summary calls: `month` and `from/to` up to the same day), plus an invitation to set a budget.
- **À surveiller:** planned lines in `warning` (amber) or `over` (striped red plus an icon, never colour alone), sorted by % used, at most 3. Empty state: "Tout est dans les clous ce mois-ci".
- **Where the money goes:** top categories as sorted horizontal bars (not a pie), amount and share. Tapping one opens `/operations` filtered by that category and month.
- **Household book:** a per-member split (summary `members`).
- **Upcoming:** next occurrences of recurring rules (rent, STEG, SONEDE, school…) within a window, from the recurring-rules endpoint.
- **Recent:** the last few entries grouped by day, with who added each one, plus "Tout voir" to `/operations`.
- Calm palette: expenses in neutral ink, green for income, amber and red only for budget states. `tabular-nums`. Loading, error and empty states for each card. Works in fr/en/ar (RTL: bars grow from the inline-start, `<bdi>` around amounts).

### B. Budget screen

- Month switcher, expected income (and planned saving if the backend has it), plan lines per category at the level the backend allows, using the spec 007 category picker. Lines show planned, actual, % used and status with a progress bar. A "Hors budget" line if the backend returns one. Totals.
- "Copier le mois dernier" with the confirmation and conflict behaviour of the contract. Save the whole month, handle every error code (validation, conflict, throttling).

### C. Recurring operations

- List of the book's rules (amount, category, frequency, next date, author), create, edit, delete (`UiConfirm`), and pause/resume if the contract has it. Reuse the entry sheet's amount parsing, the category picker and the "Other" name behaviour.
- Entries made by a rule show a small "récurrent" badge in `/operations` (`recurring_rule_id`).

### Toolbox

Add to `shared/` only what every app would do the same way, following ARCHITECTURE. Likely candidates: a progress/meter molecule with `ok | warning | over` states (stripes plus an icon for `over`) and a sorted horizontal bar list. Charts, DateField, AmountKeypad and Combobox were deferred in spec 004. Don't add them unless the owner says yes in the questions. App-specific parts stay in `apps/expenses-management/src/app/` (`dashboard/`, `budget/`, `recurring/` feature folders, same `data/ pages/ parts/` layout as spec 007).

## Open questions to ask (with my recommendation)

1. **Pace chart** (cumulative spending this month against an ideal pace line, fixed bills excluded): in 008 (adds a first toolbox chart) or later? *Recommend:* later. 008 ships the bars and the meters.
2. **Navigation:** where do Budget and Récurrentes live? The phone tabs are Accueil, Opérations, add, Foyer, Compte. *Recommend:* no new tab. Budget opens from the dashboard hero / watch list ("Gérer le budget") and gets a side-rail item on wide screens. Récurrentes opens from the Opérations page header (link or segment) and from the dashboard "Upcoming" card. French routes `/budget` and `/operations/recurrentes`.
3. **Creating a rule from the entry sheet:** add a "Répéter" option to the existing sheet, or only from the Récurrentes screen? *Recommend:* only from the Récurrentes screen in 008, to keep the sheet's two-tap flow.
4. **Upcoming window:** next 7 days, 30 days, or the rest of the month? *Recommend:* the rest of the selected month, at most 5 rows.
5. **Recent entries on the dashboard:** how many? *Recommend:* 5.
6. **Hero rounding:** whole units on the dashboard, full precision on the budget screen? *Recommend:* yes, as the research says.
7. **Data refresh:** after an add/edit/delete in the entry sheet, refetch the summary and the budget for the visible month? *Recommend:* yes, the summary and the budget of the affected month only, with stale answers dropped like `OperationsStore`.
8. **Empty book** (no entries ever): one combined first-use card instead of empty cards? *Recommend:* yes, with "Ajouter une opération" and "Préparer le budget".
9. Anything the backend 008 answers left to the app (for example the watch-list sort and cap, or the per-day amount). Confirm the app does it.

## The spec must cover

- User stories and EARS criteria with `REQ` IDs, including the unhappy paths: loading and errors per card (one failing card doesn't break the page), offline, `404 book.not_found` after a book switch, the 422 field codes of each form, `409` conflicts, throttling, a household member who left, retired categories in plans and rules, month boundaries in the book's timezone, currencies other than TND, RTL.
- Design: routes and guards, APIs and mappers, stores (the same patterns as `OperationsStore`/`BooksStore`: async methods returning results, reset on account change, stale answers dropped), components per page, the toolbox additions with their API, i18n keys (fr, en, ar marked as a draft), and which backend `REQ`s and contract sections each part uses.
- `tasks.md`: small ordered tasks (~100 lines of diff each), each with its `REQ` IDs and "verification: left to CI and the owner". Order: toolbox parts → data access → stores → pages → shell/navigation → docs (`specs/README.md` 008 entry, `docs/ROADMAP.md`).
- Non-goals: pace chart (unless answered yes), insights ("+18 % vs ta moyenne"), provisions/sinking funds, pay-day months, notifications and reminders, exports, Capacitor widgets.

The owner's mockups canvas ("Dépenses — maquettes de l'app (Olivier)", page 3 Tableau de bord, phone and desktop) isn't reachable from this session. If you need the layout, ask the owner for screenshots in your question batch.
