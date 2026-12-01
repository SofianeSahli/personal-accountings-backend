# Spec 007 — Categories and operations: write requirements, design and tasks (stop before implementing)

Start spec **007 Categories and operations** in this repo (`angular-frontend-toolbox`). Write the three spec documents and **stop when `tasks.md` is written**. No production code, tests or i18n files in this session. **No commits and no pushes** in this session: I'll say when.

## 0. Branch

- If `spec/006-households-books` is merged into `origin/main`: `git fetch`, check out `main`, pull, create `spec/007-categories-operations`.
- If not: create it from `spec/006-households-books` and say so in the final report (rebase onto `main` once 006 is merged).

## 1. Read only what you need (keep tokens low)

In this order, nothing else unless a gap forces it:

1. `docs/WORKFLOW.md`, `specs/_templates/*`, `specs/README.md` (what 001–006 delivered; **don't open the full 001–005 spec files**).
2. `specs/006-households-books/requirements.md`, `design.md`, `tasks.md`: the model for structure, length and placement (everything app-specific in `apps/expenses-management/src/app/`, stores with `async` methods returning a result, no `rxMethod`). Skim; don't copy text.
3. `docs/ARCHITECTURE.md` §2, §3, §8 only.
4. Backend, contracts only (not the backend requirements/design/tasks):
   - `../personal-accountings-backend/specs/005-categories/contract.md`
   - `../personal-accountings-backend/specs/006-transactions/contract.md`
   - `../personal-accountings-backend/specs/005-categories/translations/` — list the files and check their key shape; **don't read them whole** (126 leaves × 3 languages).
5. For existing code, list exports instead of reading sources: `shared/ui/*/src/index.ts`, `shared/util/format/src/index.ts`, and `ls -R apps/expenses-management/src/app/{shell,households/data,home}`. Open a file only when you need its exact API (e.g. `BooksStore` for the selected book, the shell template for the add button).

Don't run tests, lint, builds, serve or a browser (see `CLAUDE.md`).

## 2. Scope (`docs/ROADMAP.md` item 7)

Category picker, quick add, operations list — against backend specs 005 and 006, working against the real backend.

Backend facts to respect (from the contracts; don't reopen them):

- `GET /categories`: one global tree, top → group → leaf, sent whole with an `ETag` (send `If-None-Match`, keep the cached copy on `304`). Only leaves are picked. `retired` leaves are shown on old entries but never offered for new ones. Every group's last leaf is "Other" (`is_other: true`) and needs a typed `other_name` (≤ 60). Names are never sent: the app translates `translation_key` (`categories.<code>.label`); missing key → parent's name, unknown leaf → "Other". `emoji` may be `null` on a leaf (use the group's).
- Entries under `/books/{book}/transactions`: amount is a positive integer in the book's minor unit (TND 3 decimals, EUR 2; exponent from the book's currency via `@shared/util-format`), direction comes from the category type (`expense`, `income`, `saving`), date `YYYY-MM-DD` in the book's timezone (not before 2000-01-01, not after today + 1 year), optional comment (≤ 200). Any member of the book may record, edit and delete. Entries show `created_by` / `updated_by` names.
- List: newest first, 25 per page with cursor, filters `from`/`to`, `category` (top, group or leaf), `type`, `author`. No totals (that's backend spec 007 / frontend spec 008).
- POST accepts a client-generated `id` (a repeat answers `409`): use it to make saving safe to retry.
- Writes throttled 60/min; error order `401 → 404 book → 404 entry → 422 fields → 409 → 422 category`. Map every field code from the contract.
- Recurring rules (`/books/{book}/recurring-rules`, weekly/monthly/yearly, interval 1–12, `starts_on`/`ends_on`, `next_date`; the server records the entries) and `GET /books/{book}/other-names?category=` (suggestions for "Other") exist in the backend: **ask me whether they're in this spec** (see §3).

Design source (the mockups canvas "Dépenses — maquettes de l'app (Olivier)" isn't reachable from here; this is what it and the UX research say):

- **Section 4 "Opérations"** (phone + desktop): list grouped by day, each row = category emoji + translated name (or the "Other" name), comment, author, amount (`fr-TN`, expenses in neutral ink, income green, never red for a normal expense); filter bar; empty state. Nav label is **"Opérations"**. Arabic RTL version in section 5 (logical properties, `<bdi>` for amounts and names).
- **Quick add, amount first:** a sheet/dialog opened from the shell's "Ajouter une dépense" button (enable it now; it's disabled since spec 005) and from the operations page. Amount with a live `fr-TN` preview, accepting `,` and `.` as decimal separator (careful: "1500" must not silently become 1,500 DT when the user meant 1,5 — propose how), category, date defaulting to today with a "Hier" chip, optional comment. Common case saved in 2–3 taps.
- **Category picker:** browse top → group → leaf with emoji, plus search across translated names; recent/frequent leaves first if cheap.
- Edit and delete an entry (confirm dialog), from the list row.
- Copy the three backend translation files into the app's i18n (decide how they're merged with the existing `public/i18n/{fr,en,ar}.json`; the Arabic stays marked as a draft).

Toolbox: spec 004 deferred **AmountKeypad, DateField and Combobox**. Decide per component whether it is a real toolbox need (brand-free, presentational, in `shared/ui/*` with catalog entries) or app code; justify each. Don't create other toolbox components without saying so in "Risks".

Out of scope: dashboard, totals, budget plan (spec 008); wallets, transfers, cash adjustment; attachments; offline queue; Capacitor.

## 3. How to run the phases in this session

The owner wants all three documents in one go:

1. After reading the contracts, **ask me all blocking open questions in one batch** (at most ~8, each with your recommended answer). Candidates:
   - Recurring rules: in 007 (list + create/edit/stop, "répéter" toggle in quick add) or a later spec?
   - "Other" name suggestions (`other-names`): in 007?
   - Amount entry: on-screen keypad on phone and plain input on desktop, or one input everywhere? How to avoid the millimes ambiguity?
   - Category picker: sheet with drill-down + search, or a searchable combobox? Where do "recent" leaves come from (local storage vs. last entries)?
   - Operations list filters in 007: which ones (month, type, category, author)?
   - Where the category tree is cached (memory only, or localStorage with the ETag).
   - Which of AmountKeypad / DateField / Combobox go to the toolbox.
2. Then write `requirements.md` (EARS, `REQ-x.y`; unhappy paths: every 422 code, 404 book/entry, 409, 429, retired category on edit, empty list, loading, end of pagination, book switched while the sheet is open, offline save failure), `design.md` (placement, stores, API services and types, routes and `PATHS`, i18n key prefixes, error handling, toolbox additions with their APIs, a requirement-coverage table) and `tasks.md` (ordered, each ≲ 150 lines of diff, `REQ` IDs per task, "verification: left to CI and the owner").
3. Unanswered non-blocking questions go in "Open questions" as **Proposed — owner to confirm**. Never invent backend behaviour; list what the app needs and the backend lacks under "Backend gaps".
4. Keep it lean: link to spec 006 and the backend contracts instead of restating them. Size similar to spec 006 (requirements ≲ 300 lines, design ≲ 200, tasks ≲ 60).
5. Update only the "Next" line of `specs/README.md` and item 7's status in `docs/ROADMAP.md`.

## 4. Finish

- **Do not commit or push anything.** Leave all changes uncommitted in the working tree; I'll tell you when to commit.
- Final report, under 15 lines: branch, the three files with line counts, questions still "Proposed", backend gaps, task titles. Then stop and wait for my approval.
