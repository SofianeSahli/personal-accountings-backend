# 009 — Recurring rules feed the budget: Requirements

> Status: Draft, awaiting owner approval. Number and open questions answered by the owner on 2026-11-26 (see Open questions).
> Scope: `app/Modules/Ledger` only (`CreateRecurringRule`, a new action, `Schedule`, the plan tables of spec 008). Contract: [contract.md](./contract.md).
> Source: frontend spec 010 (`angular-frontend-toolbox/specs/010-recurring-reminders`), US-3, REQ-3.1 and REQ-3.2 only, decisions D2–D4.

## Context

Today the app adds a new recurring rule to the budget plan (the « prévisionnel ») itself. After `POST recurring-rules` it runs `PlanSync.ruleChanged`, which makes up to 13 `GET` and `PUT budgets/{YYYY-MM}` requests, one at a time. The work is not atomic, and it is lost if the app closes or one write fails.

The backend already records the rule's due entries in the same transaction as the rule (spec 006 REQ-4.4). This spec moves the plan side into that same transaction, so the budget and the rule are created together or not at all. The backend must produce exactly the plan the frontend produces today, so the frontend can stop doing it on creation.

## Owner decisions (from the frontend spec 010, 2026-11-26)

| # | Decision | Reading in this spec |
|---|---|---|
| D2 | A rule feeds the line that covers its category, else a line for its group. A line can never be a leaf (spec 008 B7). | REQ-1.3, 1.4 |
| D3 | The plan receives what actually falls due in each month, not a monthly average. | REQ-1.2 |
| D4 | Expense rules feed lines, saving rules the planned saving, income rules the expected income. | REQ-1.3 |

## User stories

- **US-1** — As a member, I want the budget plan to include a recurring rule as soon as I create it, so that the plan already holds what is committed.
- **US-2** — As a member, I want the due dates of a rule in a month counted exactly, so that a weekly rule with five due dates in a month adds five amounts.

## Acceptance criteria (EARS)

### US-1 — The plan follows a new rule

- **REQ-1.1** WHEN a member creates a recurring rule THE SYSTEM SHALL add the rule's contribution to the plan of every month of the window of REQ-1.7 that the rule's schedule reaches and that has a plan (REQ-1.6), in the same database transaction as the creation and its catch-up.
- **REQ-1.2** THE SYSTEM SHALL compute a rule's contribution to a month as its `amount` multiplied by the number of its due dates in that month, using the schedule of spec 006 (`frequency`, `interval`, `starts_on`, `ends_on`). In the current month every due date counts, including those before today. In a later month every due date counts too.
- **REQ-1.3** THE SYSTEM SHALL place a contribution by the category type:
  - an **expense** contribution goes to the plan line whose category covers the rule's category (the line's category is the rule's category or one of its ancestors); IF no line covers it THEN THE SYSTEM SHALL add a new line on the rule category's group (its first two code segments) with the contribution as `planned`;
  - an **income** contribution is added to `expected_income`;
  - a **saving** contribution is added to `planned_saving`;
  - a `null` amount counts as `0`; saving is never a line.
- **REQ-1.4** THE SYSTEM SHALL keep the lines of a plan from overlapping: a covering line always wins, so a new group line is created only where no line covers the category. A covering line on a retired category is still used (spec 008 B15). A new line is never created on a retired category.
- **REQ-1.5** WHEN the current month (book timezone) has no plan, or a plan row with no lines, no expected income and no planned saving (spec 008 R3), THE SYSTEM SHALL create the plan from all the live rules of the book that are due in that month, the new rule included, each placed as REQ-1.3 says. IF no live rule is due in that month THEN no plan is created.
- **REQ-1.6** WHEN a following month of the window has no plan (R3 sense) THE SYSTEM SHALL leave it untouched. WHEN it has a plan THE SYSTEM SHALL change only the contribution: every other line, the expected income and the planned saving keep their amounts.
- **REQ-1.7** THE SYSTEM SHALL write only the current month and the following months up to 12 months ahead of it (spec 008 B14), in the book's timezone. Past months are never written, and a month 13 ahead is never written.
- **REQ-1.8** THE SYSTEM SHALL write a month only when the rule changes it: a month where the rule has no due date keeps its plan row and lines unchanged, except the current month which may be created (REQ-1.5).
- **REQ-1.9** THE SYSTEM SHALL change only the line it adds to, or insert one line. It SHALL NOT delete and re-insert the lines of a plan that already exists.
- **REQ-1.10** THE SYSTEM SHALL set `updated_by` to the member who created the rule on every plan row it changes, and `created_by` as well on a plan row it creates.
- **REQ-1.11** IF a line, `expected_income` or `planned_saving` would exceed `999999999999` (spec 008 R5) THEN THE SYSTEM SHALL store `999999999999` for it. The rule is still created (OQ-2).
- **REQ-1.12** IF the budget part fails THEN THE SYSTEM SHALL roll back the rule creation and its catch-up as well: the answer is an error and nothing is stored (OQ-3).
- **REQ-1.13** THE SYSTEM SHALL never refuse a rule creation because of the budget: no error code is added to `POST recurring-rules`.
- **REQ-1.14** IF a rule's contribution would need a new line on a retired group THEN THE SYSTEM SHALL write nothing for that contribution (OQ-4). This cannot happen for a rule whose category is live (catalogue invariant), but a rule created earlier may outlive its category.

### US-2 — Due dates of a month

- **REQ-2.1** THE SYSTEM SHALL list the due dates of a rule within a budget month (`BudgetMonth`) with a method of the existing `Schedule`, using the same rules as `Schedule::dueDate`, so that the rule is not written twice. The due dates are those on or after `starts_on`, on or before `ends_on`, and within the month.
- **REQ-2.2** THE SYSTEM SHALL give the same due dates as the frontend `dueDatesIn` for these cases:
  - weekly: 4 or 5 dates in a month, depending on how many of the rule's weekdays fall in it;
  - monthly every 2 months: only in the months of the cycle;
  - yearly: only in the month of `starts_on`;
  - `ends_on` in the middle of the month: the dates after it are dropped;
  - `starts_on` in a later month: nothing in earlier months;
  - a rule starting on the 31st: the 30th or 28th in short months, never an overflow into the next month.

### US-3 — What does not change

- **REQ-3.1** THE SYSTEM SHALL keep the request and the response of `POST /api/v1/books/{book}/recurring-rules` unchanged, with the same status codes, error codes and throttle (`ledger-writes`).
- **REQ-3.2** THE SYSTEM SHALL never read or write the plan of another book (spec 008 REQ-0.4).
- **REQ-3.3** THE SYSTEM SHALL add no endpoint and no table, and no migration.
- **REQ-3.4** WHEN the hourly job `ledger:record-due-entries` runs, or a rule is edited, stopped or deleted, THE SYSTEM SHALL NOT change any plan (those stay in the frontend's `PlanSync`).

### Non-functional

- **REQ-4.1** THE SYSTEM SHALL keep the number of queries bounded: a fixed number of reads, whatever the number of plans and rules, and at most three writes per month it changes (K12).
- **REQ-4.2** THE SYSTEM SHALL lock every plan row of the window it reads with `FOR UPDATE`, in month order, as spec 008 `SaveBudgetPlan` does.
- **REQ-4.3** THE SYSTEM SHALL keep every amount an exact integer (no float, no decimal in PHP), and log no amount, category or other personal data.
- **REQ-4.4** THE SYSTEM SHALL produce, for any set of rules and plans, the same plan the frontend `planFromRules` and `applyChange` produce, whatever the order of the rules in the list.

### Docs

- **REQ-5.1** `contract.md` of this spec SHALL describe the side effect on the budget, and spec 006's contract SHALL point to it from `POST recurring-rules`.
- **REQ-5.2** `CLAUDE.md` ("Current state"), the README and the Postman description of `POST recurring-rules` SHALL say that creating a rule adds it to the budget.

## Unhappy paths (checklist)

- [x] Validation errors: unchanged (REQ-3.1); the budget adds no field error.
- [x] Unauthenticated access (401), cookie and token modes: unchanged route (REQ-3.1).
- [x] Another book's plan: never touched (REQ-3.2).
- [x] Rate limits: unchanged (REQ-3.1).
- [x] Duplicates: the unique `(book_id, month)` race on a first plan (REQ-4.2, K7).
- [x] Money edge cases: zero amount, amount above the limit, `null` income and saving (REQ-1.2, 1.3, 1.11).
- [x] Date and timezone edge cases: the 1st of the month at 00:30 in the book's zone versus UTC; day 31; `ends_on`; `starts_on` in the future (REQ-1.7, 2.2).
- [x] Deleting or changing referenced data: a deleted rule and an ended rule are not counted (REQ-1.5, 2.1); a retired category keeps its line (REQ-1.4, 1.14).

## Non-goals

- Editing, stopping or deleting a rule, and the plan changes they make (frontend spec 010 REQ-3.3–3.5). The frontend `PlanSync` keeps doing them. A possible next spec.
- Filling a month without a plan when it is opened (frontend REQ-3.1 outside creation). The frontend keeps it.
- The ↻ marker, the copy dialog (« Écraser » / « Fusionner »), reminders, and deleting a budget line: frontend only.
- Changing `CatchUpRecurringRule` or the hourly job.
- Back-filling plans for rules that already exist. There is no data to keep and no plan is changed for old rules.
- Any change to spec 008's endpoints, its tables or its validation.
- The frontend changes (listed in design.md, "Consequences"). They are not made by this spec.

## Open questions

Answered by the owner on 2026-11-26.

- [x] **OQ-1 — Spec number.** Answer: **009**. The roadmap is renumbered: 009 this feature, 010 Production readiness, 011 Capacitor, 012 Public launch. CLAUDE.md ("Numbering") and the roadmap artifact change with it (task T9; the roadmap artifact is edited by the owner, as this session cannot edit it).
- [x] **OQ-2 — Amount above the limit (REQ-1.11).** Answer: store the maximum `999999999999` and create the rule (REQ-1.11, 1.13).
- [x] **OQ-3 — Budget failure (REQ-1.12).** Answer: all or nothing, in one transaction (REQ-1.12).
- [x] **OQ-4 — Rule on a retired group (REQ-1.14).** Answer: write nothing for that contribution and keep the rule (REQ-1.14).

## Coverage

Requirement coverage by task is in [tasks.md](./tasks.md).
