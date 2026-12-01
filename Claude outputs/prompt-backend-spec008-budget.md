# Backend spec 008 — Monthly budget (requirements → design → tasks, stop before code)

Repo: `personal-accountings-backend`, from an up-to-date `main` (spec 007 Summary merged in #7). Branch: `spec/008-budget`.

Follow `CLAUDE.md` exactly, and the spec workflow in particular. In this session, write `specs/008-budget/requirements.md`, `design.md`, `contract.md` and `tasks.md` from `specs/_templates`, then **stop before any production code**. The owner reviews and approves the three phases together at the end, so set each file's status to "Draft — awaiting approval".

## How to run this session

1. Read only what you need: `CLAUDE.md`, `specs/_templates/*`, `specs/007-summary/*` (it's the model, and the summary is what "actual" means), the "Shared rules" and the category parts of `specs/006-transactions/contract.md`, and `specs/005-categories/contract.md`. Don't reread specs 001–004. Link to them instead.
2. **Ask every open question in ONE batch before you write anything** (the list below, plus any you find). Give a recommendation with each question. Never invent answers. After the answers, write all four files in one go without asking again. Anything still unclear goes under "Open questions" in `requirements.md`.
3. Renumbering: budget becomes spec **008**. Production readiness becomes 009, Capacitor 010, public launch 011. Update every place that lists the numbers (the "Numbering" line in `CLAUDE.md`, the README if it has the list). The roadmap artifact is updated outside the repo, so leave it.
4. Don't commit or push unless the owner asks. When he does: one commit, `docs(ledger): budget spec [spec 008]`, with no AI mention anywhere.

## What the owner already decided (2026-11-21, don't reopen)

- A **monthly plan per book**: what the household plans to spend in each expense category for a month, plus the income it expects that month. A "copy last month" action exists.
- **Actual** = the sum of that month's live entries per category, exactly as spec 007 counts them (book timezone, deleted entries excluded, recurring rules only through the entries they've made).
- Line status: `ok` below 85 % of the plan, `warning` at 85 % or more, `over` above 100 %.
- **"Reste à dépenser"** = what's left of the plan. **An overspent category never offsets another one**: each planned line contributes `max(planned − actual, 0)`.
- The app's dashboard shows a watch list ("À surveiller") of the planned lines in `warning` or `over`, sorted by % used, at most 3. The backend gives the statuses and the percentage. Sorting and the cap of 3 can be done in the app. Say in the design which side does it.
- Money in integer minor units of the book's currency, as in spec 006 and 007. Book-scoped routes under `/api/v1/books/{book}/…` with `RequireBook`. Error format, field codes, 404 for anything you may not see.
- The 2026-11-21 sketch (a starting point, not binding): `GET/PUT books/{book}/plans/{YYYY-MM}` with lines `{category, planned}`, and a read that returns `{planned, actual, status}` per category.

## Open questions to ask (with my recommendation)

1. **Category level of a plan line:** top, group or leaf? *Recommend:* top or group, never a leaf, and never a line on a node and also on one of its ancestors (`422`). Users think "Alimentation 600 DT", not one line per supermarket.
2. **Which types can be planned:** expense only, or saving too ("planned saving")? *Recommend:* expense lines plus one optional planned saving amount, alongside expected income.
3. **Expected income:** one amount for the month, or per income category? *Recommend:* one amount.
4. **Where the computed view lives:** a new read (for example `GET books/{book}/budgets/{YYYY-MM}` returning lines with planned, actual, percentage and status, plus totals), or new fields in the spec 007 summary? *Recommend:* a new endpoint and an unchanged summary contract.
5. **Spending outside the plan:** expenses in categories with no planned line. Show it as its own "Hors budget" total? Does it reduce "Reste à dépenser"? *Recommend:* show it on its own line, and yes, subtract it, so the headline stays honest.
6. **"Copy last month":** a server endpoint, or the app reads last month and PUTs it? Overwrite or refuse when the target month already has a plan? *Recommend:* a server endpoint (`POST …/plans/{YYYY-MM}/copy` from the previous month), refused with a stable code if the target month isn't empty, unless the request says to replace it.
7. **Who may edit a household book's plan:** any member, or the owner only? *Recommend:* any member, as for entries.
8. **Which months can be planned:** past months, and how far ahead? *Recommend:* from 2000-01 to 12 months ahead, past months editable.
9. **Retired categories** in an existing plan: keep the line (read-only) or drop it? *Recommend:* keep it, flagged `retired: true`. A new plan can't add one.
10. **Saving a plan:** PUT the whole month (replace all lines) or PATCH line by line? *Recommend:* PUT the whole month, with an empty list allowed (meaning "no plan").
11. **Days left / per-day amount:** computed by the backend (it knows the book's timezone) or by the app? *Recommend:* the backend returns `days_left` for the current month and null for other months.
12. **Concurrency:** two members editing the same month. Last write wins, or a version / `If-Match` check? *Recommend:* a `version` (or `updated_at`) sent back with the PUT, `409 budget.conflict` if it changed.

## The spec must cover

- User stories and EARS criteria with `REQ` IDs, including the unhappy paths from the `CLAUDE.md` checklist: validation (amount ≥ 0, maximum amount as in spec 006, category level, duplicate categories in one PUT), 401 in cookie and token modes, another household's book, throttling of writes (same limiter style as spec 006), month boundaries in the book's timezone, a book with no entries, a month with no plan.
- Design: table(s) in `Ledger` (for example `budget_plans` + `budget_plan_lines`, or one table, whichever fits the answers), with uuid keys as in `CLAUDE.md`, one schema change per migration, actions, form requests, resources, policy, rate limiter, a fixed number of SQL queries per read (reuse spec 007's aggregation instead of writing it again), and the Postman folder "Budget (spec 008)".
- `contract.md`: every endpoint with request, response example, field codes and error codes.
- `tasks.md`: small ordered tasks (under ~200 lines of diff each; the owner prefers ~100), each with its `REQ` IDs and how it's verified, in the order `CLAUDE.md` gives.
- Non-goals: rollover of unspent amounts, alerts and notifications, yearly budgets, pay-day months, provisions/sinking funds, projecting recurring rules, multi-book budgets.

The frontend (spec 008 in `angular-frontend-toolbox`) will be written against your `contract.md` once the owner approves it, so make the contract complete and self-explanatory.
