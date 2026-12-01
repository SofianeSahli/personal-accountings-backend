# Prompt — frontend spec 009 « Mobile-first redesign » (requirements → design → tasks)

Paste the part below into Claude Code, opened in `C:\projects\angular-frontend-toolbox`. Recommended model: Sonnet 5.5 (Opus only if the design needs rework).

---

We are starting **spec 009 — Mobile-first redesign** of `expenses-management`. The app is mostly used on phones, and the budget and recurring operations are hard to find. The owner approved a new phone-first design for the whole app. Your job in this session: write the spec (requirements, then design, then tasks), following `docs/WORKFLOW.md`, and **stop before any implementation**.

## 0. Branch and roadmap renumbering

1. Spec 008 (`spec/008-dashboard-budget-recurring`) must be merged first. If it isn't merged yet, tell me and stop. If it is, create `spec/009-mobile-first-redesign` from an up-to-date `main`.
2. The folder `specs/009-mobile-first-redesign/design-reference/` is already in the working tree (untracked; it follows you when you switch branches). Do not edit it: it is the owner-approved input.
3. Renumber the roadmap: the new spec 009 is « Mobile-first redesign »; « Production readiness » becomes 010, « Capacitor » 011, « Public launch » 012.
   - `docs/ROADMAP.md`: insert « 9. **009 Mobile-first redesign** ← spec in progress » and renumber the next items.
   - `specs/README.md`, section « Next »: point to 009.
   - Search the repo for any other « 009 Production readiness », « 010 Capacitor », « 011 Public launch » and update them.

## 1. Read (only these)

- `specs/009-mobile-first-redesign/design-reference/README.md` — the whole design, screen by screen, with what changes and the API used. Open a `screens/*.dc.html` file when you need the exact layout or wording of one screen (static reference markup from the design canvas: inline styles and `{{…}}` / `<sc-for>` are the canvas format, not code to copy; colours map to `--ui-*` tokens).
- `specs/README.md`, then `specs/008-dashboard-budget-recurring/` as the model for format and level of detail.
- `docs/ARCHITECTURE.md` (library levels, what goes in the toolbox vs the app) and `docs/CONVENTIONS.md`.
- Backend contracts, only the parts you need: `C:\projects\personal-accountings-backend\specs\006-transactions\contract.md` (recurring rules), `008-budget\contract.md` (budget months, copy).

## 2. Scope

In scope: everything in the design reference README (navigation with top bar, drawer and new tabs; home reorder; add sheet with keypad, suggested category, templates and the « Une seule fois | Récurrente » switch with a default depending on where it is opened; edit sheet; « Analyse du mois » page; operations list; category picker; budget with month strip, past and future months, save bar; recurring tab; rule edit sheet; household; invite; account; identity and first-run pages laid out phone first). Theme (Clair / Sombre / Système) and language (FR / EN / ع) must be reachable from the drawer.

Out of scope: editing the profile and the password while signed in, the `ar` account locale (backend gaps, later); the household « Historique » block (no endpoint); a desktop redesign beyond keeping the side rail in line with the drawer's destinations; Capacitor (spec 011). No backend change in this spec.

## 3. Open questions

Ask them **all in one batch, at the start**, each with my recommendation, then wait for the answers before writing requirements:

1. Routes: `/analyse` for the new page; recurring tab at `/recurrentes` with a redirect from `/operations/recurrentes`? *Recommended: yes to both.*
2. Suggested category: *recommended: the most frequent category among this account's last 30 entries in this book within ±2 h of the current time, else the most frequent overall, else none (no pre-selection, picker shown).*
3. Recurring rules created from the add sheet: this reverses the spec 008 choice « rules created only from their screen ». *Owner asked for it (canvas comment, 2026-11-25): confirm.*
4. « Déjà connu pour … » on a future budget month: *recommended: display only in 009 (rules due that month and their total); pre-filling plan lines later.*
5. Templates in the add sheet: *recommended: the 3 most recent distinct (category, amount) entries of this account in this book.*
6. Keypad on desktop: *recommended: keypad below the medium breakpoint (820 px) only; normal amount field above, same switch and chips.*
7. Toolbox components the design needs (drawer / side sheet, amount keypad, month strip, save bar, raised tab action): confirm they go in the toolbox as presentational components, at the level ARCHITECTURE.md gives them.

## 4. How to write it

- Copy `specs/_templates`. EARS criteria with stable `REQ-x.y` IDs; cover unhappy paths (offline, errors and their codes, empty states, a month without a plan, a book without rules, RTL, reduced motion, keyboard and screen reader for the drawer, keypad and switch).
- Keep it lean: link to earlier specs and to the design reference instead of restating them.
- Phase order with my approval at each gate: requirements → ⛔ stop → design (map every section to its REQ IDs; say for each screen which existing toolbox components are reused and which are new) → ⛔ stop → tasks (< ~100–200 lines of diff each, ordered toolbox first, then app; each with its REQ IDs and « verification: left to CI and the owner ») → ⛔ stop.
- Do not write production code, do not run tests, lint or builds, do not open a browser.
- Commits only when I ask; messages reference the spec, e.g. `docs(specs): requirements for spec 009 mobile-first redesign [spec 009]`. Never mention Claude, Anthropic or AI anywhere you push.

---

# Prompt — backend: roadmap renumbering (doc only)

Paste into Claude Code opened in `C:\projects\personal-accountings-backend`. No spec needed (doc change only).

---

The roadmap gained a frontend-only spec 009 « Mobile-first redesign ». Update the spec numbering line in `CLAUDE.md` (section « Where specs live », « Numbering ») to: 001 Foundations, 002 Accounts, 003 Households, 004 Invitations, 005 Categories, 006–007 Transactions and summary, 008 Budget, 009 Mobile-first redesign (frontend only), 010 Production readiness, 011 Capacitor, 012 Public launch. Search the repo for other mentions of the old numbers (« 009 Production readiness », « 010 Capacitor », « 011 Public launch ») and update them. Change nothing else. Commit only when I ask, with a message like `docs: renumber roadmap specs after 009 mobile-first redesign`; never mention Claude, Anthropic or AI.
