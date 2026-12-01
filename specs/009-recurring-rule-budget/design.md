# 009 — Recurring rules feed the budget: Design

> Status: Draft, awaiting owner approval (open questions answered, see [requirements.md](./requirements.md))
> Requirements: [requirements.md](./requirements.md) · Contract: [contract.md](./contract.md)

## Overview

`CreateRecurringRule::handle` already runs one transaction: it locks the book, checks the limit of 100 rules, creates the rule and records its catch-up entries. This spec adds one step to that same transaction, after the catch-up: `AddRuleToBudget` adds the rule's contribution to the plans of the budget window (the current month and the 12 after it), as spec 008's plans store them.

The placement rules are those of the frontend `recurring-plan.ts` (`applyChange`, `covers`, `groupOf`, `planFromRules`). They are written once, in a pure value object `BudgetDraft` without database access, and the action only reads and writes rows around it. The hourly job, edits, stops and deletes do not change plans (REQ-3.4).

No table, migration, endpoint, request or response changes. The only new schema-free code is the action, two value objects, one method on `Schedule` and the move of one constant.

## Key decisions

| # | Decision | Why |
|---|---|---|
| K1 | No schema change. The plans are spec 008's `budget_plans` and `budget_plan_lines`; their unique keys `(book_id, month)` and `(budget_plan_id, category_id)` already exist | REQ-3.3 |
| K2 | `Schedule::datesIn(BudgetMonth $month): list<string>` lists the due dates of a month. It starts at the index that `indexBefore` gives (the same starting point `firstOnOrAfter` uses), steps with `dueDate`, and stops at the first `null` (past `ends_on`) or the first date after the month. Nothing is duplicated from `dueDate` | REQ-2.1, 2.2 |
| K3 | `RuleContribution` (readonly, in `Support`): `CategoryType $type`, `string $categoryCode`, `int $amount`. `RuleContribution::of(RecurringRule, BudgetMonth): ?self` returns `null` when the rule has no due date in the month. The amount is `rule.amount × count(datesIn)`, an integer | REQ-1.2 |
| K4 | `BudgetDraft` (readonly-ish, in `Support`, no database): holds `expectedIncome`, `plannedSaving`, and the lines keyed by category code with their planned amount and category id. `add(RuleContribution, Catalogue)` applies the placement of REQ-1.3 and REQ-1.4. `covers` is a prefix test on the dotted code (`$line === $code || str_starts_with($code, $line.'.')`), as in the frontend. Codes are never renamed (CLAUDE.md), so a code is a safe identity | REQ-1.3, 1.4, 4.4 |
| K5 | Placement never creates a line that overlaps: a new line is a group (`groupOf` = the first two segments), and no line can be below a group (a leaf is never a line). A group is looked up in the catalogue; if it is retired, nothing is written (REQ-1.14, OQ-4) | REQ-1.4, 1.14 |
| K6 | Amounts pass through `BudgetDraft` with a cap: `min(value, MoneyRules::MAX_AMOUNT)`. The constant moves to `Ledger/Support/Amounts` (`Amounts::MAX`), and `MoneyRules` and `SaveBudgetRequest` refer to it (no behaviour change) | REQ-1.11, 4.3 |
| K7 | `AddRuleToBudget::handle(Book, User, RecurringRule)` is the only write path. It runs inside the caller's transaction (no nested `DB::transaction` of its own) and throws on failure, so the creation rolls back (REQ-1.12). It is called by `CreateRecurringRule` only | REQ-1.1, 1.12 |
| K8 | The window is `BudgetMonth::current($book)->plusMonths(0..12)`, computed from `BookDay::today($book)` (book timezone) | REQ-1.7 |
| K9 | Locks: one query `BudgetPlan::where(book)->whereIn(month)->orderBy(month)->lockForUpdate()->with('lines.category')` locks every existing plan row of the window in month order. Missing months are not locked; the current month's insert is the only race (K10). `SaveBudgetPlan` locks one row at a time, so the two orders cannot form a cycle | REQ-4.2 |
| K10 | Race on the first plan of the current month: the insert is caught as `UniqueConstraintViolationException` and the row is re-read with `FOR UPDATE`. The action then adds only the new rule's contribution to that row, and does not rebuild it (a concurrent save keeps its lines), as `SaveBudgetPlan::createPlan` does | REQ-1.5, 4.2 |
| K11 | Current month decision: if there is no plan row, or the row is empty (`BudgetPlan::isEmpty()`, spec 008 R3), the draft starts empty and is filled from all live rules due in that month (the rules are read once, with their category). Otherwise the draft is the stored plan and receives the new rule's contribution, if any. Following months: only a plan that is not empty receives the contribution | REQ-1.5, 1.6, 1.8 |
| K12 | Query count. Reads: the plan window with lines and their categories (2 queries, eager), the catalogue of categories (1), and the live rules with their categories (2, only when the current month is rebuilt). Writes, per month changed: at most one plan update or insert, one line update or insert, and the new lines of a rebuild in one batched insert. Upper bound: 5 reads + 3 × 13 writes. No query depends on the number of plans or rules | REQ-4.1 |
| K13 | Writes are minimal. A month whose draft equals its stored state writes nothing. For a stored plan, only the plan row (income or saving changed) and the touched lines are written. `updated_by` is the rule's creator and `updated_at` is the write time | REQ-1.8, 1.9, 1.10 |
| K14 | Rebuild and contribution use the same `BudgetDraft::add`, and the order of the rules does not change the result (sums and group lines are order-independent). The test suite compares the result with values computed from the frontend's `planFromRules` cases | REQ-4.4 |
| K15 | `CreateRecurringRule` loads the category on the rule (`setRelation`) before calling the action, since the action uses the category type and code. The outer transaction gets the same retry as spec 008's `SaveBudgetPlan` (`ATTEMPTS = 3`): on a deadlock the whole closure, rule included, is retried, which is safe because it is one transaction | REQ-1.12 |
| K16 | Logging: none. No amount, category or other personal data in logs (REQ-4.3, spec 006 log rules) | REQ-4.3 |

## Placement

| Piece | Path | Reason |
|---|---|---|
| `Schedule::datesIn` (new method) | `app/Modules/Ledger/Support/Schedule.php` | K2 |
| `RuleContribution` | `app/Modules/Ledger/Support/RuleContribution.php` | K3 |
| `BudgetDraft` | `app/Modules/Ledger/Support/BudgetDraft.php` | K4, K5, K6 (pure, unit-tested) |
| `Amounts` (constant `MAX`, moved from `MoneyRules`) | `app/Modules/Ledger/Support/Amounts.php` | K6 |
| `AddRuleToBudget` | `app/Modules/Ledger/Actions/AddRuleToBudget.php` | K7–K13 |
| `CreateRecurringRule` (one call added) | `app/Modules/Ledger/Actions/CreateRecurringRule.php` | K7, K15 |
| Tests | `app/Modules/Ledger/Tests/Budget/RuleBudget/` (scenarios in `Tests/Support`) | — |

Cross-module calls: none. `Ledger` reads its own tables and `Identity`'s `User` type only (as `CreateRecurringRule` already does). `Household` and `Identity` do not change.

## Data

No table is added or changed.

| Table | Used for | Keys used |
|---|---|---|
| `budget_plans` | one row per book and month: `expected_income`, `planned_saving`, `created_by`, `updated_by` | unique `(book_id, month)` (locked, K9–K10) |
| `budget_plan_lines` | one row per planned category: `planned` | unique `(budget_plan_id, category_id)` |
| `categories` | the catalogue, read once by code (groups and leaves) | `code` |
| `recurring_rules` | live rules of the book (soft-deleted ones excluded by the model) | `book_id` |

Every query starts from the current book (`book_id`), as `CLAUDE.md` requires.

Migrations: none.

## Actions

| Action | Input | Rules | Transaction | Events |
|---|---|---|---|---|
| `AddRuleToBudget::handle` | `Book`, `User` (creator), `RecurringRule` (with category) | K7–K13: window, locking, placement, cap, rebuild of the current month, minimal writes | Inside the caller's transaction (no own transaction; it throws to roll back) | none |
| `CreateRecurringRule::handle` (changed) | as before | calls `AddRuleToBudget` after `CatchUpRecurringRule` | the existing one, now also covering the budget | none |

Flow of `AddRuleToBudget::handle`:

1. `window` = the 13 months from the book's current month.
2. Read the window's plan rows with lines and categories, locking them (K9).
3. Read the catalogue by code (K12).
4. For the current month: if no row, or an empty row, read the live rules with their categories and start the draft from `BudgetDraft::empty()` filled with each rule's `RuleContribution` (K11). Otherwise start from the stored plan.
5. Add the new rule's contribution to each of the following months whose stored plan is not empty.
6. Write each month whose draft differs (K13). A first plan is inserted with `created_by` and `updated_by` set to the creator; on a race, re-read and add only the new contribution (K10).

## Behaviour details

These follow REQ-1.2 to 1.14 and are written out for the tests.

- Expense rule, group line exists: the group line's `planned` increases by the contribution; nothing else changes.
- Expense rule, top line `home` exists: the top line covers it; no new line.
- Expense rule, no covering line: a new group line (`home.housing`) with the contribution as `planned`.
- Income rule: `expected_income` = (stored value or 0) + contribution. Saving rule: `planned_saving` likewise. Both `null` and a value are tested.
- A covering line on a retired category is used (B15); the retired category is never the group of a new line (REQ-1.14).
- Current month with no plan: the draft is `planFromRules` for all live rules due in it, the new rule included. With no rule due at all: no row is created.
- Current month with an empty row (no lines, `null` income, `null` saving): handled as no plan, the row is filled and not duplicated.
- Following month with no row, or an empty row: untouched.
- Following month with a plan: only the contribution changes; lines, income and saving the rule does not touch keep their values.
- A rule with no due date in a month: that month is not written.
- A rule with a due date in the current month before today: the date counts (the entry was caught up).
- `starts_on` in the future: the current month is not affected if no due date falls in it; later months get their contributions.
- Month 13 ahead and past months: never read for writing, never written.
- The cap: a value that would exceed `999999999999` is stored as the maximum (REQ-1.11, OQ-2).
- A failure in any write rolls back the rule creation and its catch-up (REQ-1.12, OQ-3).

## Consequences (frontend, not changed by this spec)

The frontend's `PlanSync.ruleChanged(bookId, null, rule)` after a creation would count the contribution a second time. So the frontend must change in the same release as this backend:

- `recurring/data/recurring.store.ts`, `write()`: call `planSync.ruleChanged` only when `before !== null` (edit and delete). A creation does not call it.
- After a creation, reload the budget: `ledger.changed(bookId, 'all')` already does this.
- `PlanSync` keeps edit, stop and delete (frontend spec 010, REQ-3.3 to 3.5). Its creation path is no longer called for a new rule.

Deployment order: backend and frontend together. A backend deployed alone counts each creation twice (once by the backend, once by the app). A frontend deployed alone, without this backend, drops the contribution on creation. The frontend spec 010 tracks this.

## Errors

No new error code. The creation answers as spec 006 does: `201`, `404 book.not_found`, `422 recurring_rule.limit_reached`, `422 validation.failed`, `429 request.throttled`. A budget failure is not mapped: it is a `500 server.error` after rollback, as any other failure of the creation.
