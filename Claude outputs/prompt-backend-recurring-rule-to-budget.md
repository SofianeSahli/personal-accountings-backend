# Prompt — Backend: a new recurring rule feeds the budget plan (prévisionnel)

> Paste into Claude Code, opened in `C:\projects\personal-accountings-backend`.
> Source: frontend spec 010 (`C:\projects\angular-frontend-toolbox\specs\010-recurring-reminders\`), US-3, **REQ-3.1 and REQ-3.2 only**, decisions D2–D4.

---

## Your task

Write a **new backend spec** (requirements, design, tasks, contract update) so that **creating a recurring rule adds its amount to the budget plan (the « prévisionnel ») of the months where it falls due**. Follow `CLAUDE.md` and the spec-driven workflow: **write the spec, stop, and wait for my approval before any production code.**

Spec number: take the next free number according to the roadmap and `specs/`. If the roadmap numbering (009 = Production readiness) makes that unclear, ask me in the open questions instead of guessing.

Read first:
- `specs/006-transactions/` (recurring rules, `CreateRecurringRule`, `CatchUpRecurringRule`, `Schedule`).
- `specs/008-budget/` (plan model, B7 line levels, B14 month window, B18 last write wins, R3 « has a plan », R5 amount limits, R15 line replacement).
- Frontend spec 010 `requirements.md` (US-3, D2–D4) and its reference implementation `apps/expenses-management/src/app/budget/support/recurring-plan.ts` (`contribution`, `applyChange`, `planFromRules`) and `budget/data/plan-sync.ts`. **The backend must produce exactly the same plan the frontend produces today**, so the frontend can stop doing it on creation.

## Why

Today the app does this itself after `POST recurring-rules` (`PlanSync.ruleChanged(bookId, null, rule)`): up to 13 `GET` + `PUT budgets/{YYYY-MM}` requests, one at a time, not atomic, and lost if the app closes or a write fails. The backend already records the rule's due entries in the same transaction (spec 006 REQ-4.4); the plan should follow in that same transaction.

## Behaviour to specify

**Contribution** of a rule to a month = `amount × number of its due dates in that month` (frontend D3: what really falls due, not a monthly average). Due dates come from the rule's schedule (`frequency`, `interval`, `starts_on`, `ends_on`), same as `Schedule::dueDate`. Add a method on `Schedule` that lists the due dates of a `BudgetMonth` rather than duplicating the logic. Weekly, monthly every N, yearly, `ends_on` inside the month, and a 31st on short months (no overflow) must all match the frontend `dueDatesIn`.

**Where it goes** (frontend D2, D4), by the rule category's type:
- **expense** → the plan line that **covers** the rule's category (the line's category is the rule's category or an ancestor of it). If none covers it → add a **new line on the category's group** (level 2, the first two code segments; a line can never be a leaf, spec 008 B7). Add to `planned`.
- **income** → `expected_income += contribution` (`null` counts as 0).
- **saving** → `planned_saving += contribution` (`null` counts as 0). Saving is never a line.

**Which months** (frontend REQ-3.2, REQ-3.1):
- The **current month** (book timezone, `BudgetMonth::current`) and **each following month up to 12 ahead** (spec 008 B14 window). **Past months are never written.**
- In the current month, **every** due date of the month counts, including those before today (they were just caught up as entries; the plan should hold them too, same as the frontend on creation).
- A following month **with a plan** (`has_plan` in the R3 sense: `BudgetPlan::isEmpty()` false) gets the contribution added; **every other amount is kept**.
- A following month **without a plan** is **not touched** (the app fills it from all rules when it is first opened, frontend REQ-3.1, which stays in the frontend).
- **Current month without a plan**: create it from **all live rules of the book** due in that month (new rule included), each placed with the same rules as above. This matches `planFromRules`.
- A month where the rule has no due date: no write.

**How**:
- In the **same DB transaction** as the rule creation and its catch-up (`CreateRecurringRule::handle`), after the book lock already taken there. Lock each plan row `FOR UPDATE` as `SaveBudgetPlan` does; handle the unique `(book_id, month)` race the same way.
- Extract the « apply a contribution to a plan » logic into its own action (e.g. `AddRuleToBudget`), rather than going through `SaveBudgetPlan`'s delete-and-reinsert of all lines. Only update the touched line, or insert one line.
- `updated_by` = the user creating the rule; `created_by` too on a new plan.
- A covering line always wins (a top line covers all its groups), so a new group line can never overlap an existing one (spec 008 B7). A covering line on a **retired** category is still used (spec 008 B15 keeps it). Say all this explicitly in the design; the rule creation is never refused because of the budget.
- **Amount limit**: a line, `expected_income` or `planned_saving` must stay ≤ `999999999999` (spec 008 R5). Propose a behaviour (my suggestion: cap at the maximum, the rule is still created) and list it in the open questions.
- A failure in the budget part must **not** silently leave a half-written state: either the whole creation rolls back, or (if you prefer the rule to always be created) explain why and how. Put the choice in the open questions; my default is **all in one transaction, all or nothing**.

**API contract**:
- `POST /api/v1/books/{book}/recurring-rules`: request and response shape **unchanged** (unless you have a strong reason; then ask). Document the side effect in `contract.md` of spec 006 or the new spec.
- No new endpoint. Throttle unchanged (`ledger-writes`).
- Update `CLAUDE.md` « Current state », the README and the Postman collection notes if they describe rule creation.

## Out of scope (keep in the frontend for now)

- **Editing, stopping or deleting a rule** (frontend REQ-3.3, 3.4, 3.5): `PlanSync` keeps doing it. List it as a non-goal and a possible next spec.
- Auto-filling a month without a plan when it is opened (frontend REQ-3.1 outside creation).
- The ↻ marker, the copy « Écraser / Fusionner », reminders, line delete: frontend only.
- The hourly job `ledger:record-due-entries` must **not** touch plans (the plan was filled at creation).

## Tests to require in the spec (Pest, MySQL)

- Expense rule, monthly: existing covering line on the group, and on the top → amount added; no covering line → new group line.
- Income → `expected_income`; saving → `planned_saving`; both from `null` and from a value.
- Weekly rule with 4 vs 5 due dates in a month; every 2 months; yearly (only its month); `ends_on` mid-month; `starts_on` in the future (current month untouched, later months fed); due on the 31st.
- Current month without a plan → created from all live rules (deleted rules and ended rules excluded); current month with an empty plan row (R3) treated as no plan.
- Following month without a plan → untouched; with a plan → only the contribution changes, other lines, income and saving kept.
- Past months never written; month 13 ahead never written.
- Book timezone at a month boundary (e.g. the 1st at 00:30 Africa/Tunis vs UTC).
- Another book's plan never touched.
- Amount limit behaviour; rollback behaviour on failure.
- Query count stays bounded (no N+1 over 13 months).
- **Parity**: a few cases computed by hand from the frontend `recurring-plan.spec.ts` expectations give the same plan.

## Frontend follow-up (write it in the spec's « Consequences » section, do not change the frontend repo)

Once this ships, the app must stop adding the contribution itself on creation, or the amount is counted twice: in `recurring/data/recurring.store.ts`, `write()` should call `planSync.ruleChanged` only when `before !== null` (edit/delete), and reload the budget after a creation (`ledger.changed(bookId, 'all')` already does). Edit, stop and delete keep using `PlanSync`.

## Deliverable of this step

`specs/<NNN>-<slug>/requirements.md`, `design.md`, `tasks.md`, and `contract.md` changes, from `specs/_templates/`, with EARS requirements, open questions, and a requirement coverage table. Then stop and ask me to approve.
