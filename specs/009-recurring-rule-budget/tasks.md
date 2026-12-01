# 009 — Recurring rules feed the budget: Tasks

> Status: Tasks implemented (2026-11-26, on the owner's request to implement them). Requirements and design still read "Draft"; the owner's approval of them is theirs to confirm.
> Requirements: [requirements.md](./requirements.md) · Design: [design.md](./design.md) · Contract: [contract.md](./contract.md)

Order: shared support → schedule → placement → action → wiring into the creation → docs. No migration, no controller, no route (none change). Each task: tests first, then code; `php artisan test`, Pint and Larastan pass before it is ticked. Each task is under about 200 lines of diff. One commit per PR at the end, `feat(ledger): recurring rules feed the budget [spec 009]`, once the owner asks.

- [x] **T1 — Amount maximum moved to a support class** (REQ-4.3)
  - Move `MoneyRules::MAX_AMOUNT` to `Ledger/Support/Amounts::MAX`; `MoneyRules` and `SaveBudgetRequest` refer to it. No behaviour change.
  - Files: `Support/Amounts.php`, `Controllers/Requests/MoneyRules.php`, `Controllers/Requests/SaveBudgetRequest.php`.
  - Verify: the existing validation tests of specs 006 and 008 pass unchanged.

- [x] **T2 — Due dates of a month** (REQ-2.1, 2.2)
  - `Schedule::datesIn(BudgetMonth): list<string>` (K2).
  - Verify: `ScheduleDatesInTest`: each case of REQ-2.2 (weekly 4 and 5 dates, every 2 months, yearly, `ends_on` mid-month, `starts_on` in a later month, day 31 in February, April and June), and that `datesIn` equals `dueDate` filtered by the month for 200 generated schedules.

- [x] **T3 — One rule's contribution to a month** (REQ-1.2)
  - `RuleContribution::of(RecurringRule, BudgetMonth): ?RuleContribution` (K3).
  - Verify: `RuleContributionTest`: amount × count for weekly with 4 and 5 dates; `null` when no date; integer result; a rule with `ends_on` before the month gives `null`; a deleted rule is not read (the model's soft delete).

- [x] **T4 — Placement in a draft** (REQ-1.3, 1.4, 1.11, 1.14, 4.4)
  - `BudgetDraft` (`empty`, `fromPlan`, `add`, the changed lines) and the cap (K4–K6).
  - Verify (no database): `BudgetDraftTest`:
    - expense with a group line, with a top line, with no line (new group line with the amount as `planned`);
    - a second rule on the same group adds to the same line;
    - income and saving from `null` and from a value;
    - a covering line on a retired category is used;
    - a new group on a retired group writes nothing;
    - the cap on a line, on income and on saving;
    - order independence over every permutation of three rules;
    - parity: at least five cases from the frontend `recurring-plan.spec.ts` (`contribution`, `applyChange`, `planFromRules`), each with the same expected plan.

- [x] **T5 — Adding a rule to the window** (REQ-1.1, 1.5–1.10, 1.13, 3.2, 4.2)
  - `AddRuleToBudget` (K7–K13), using `BudgetDraft` and `RuleContribution`.
  - Verify: `AddRuleToBudgetTest` (called directly, inside a transaction):
    - monthly expense, existing covering line on the group and on the top: the amount is added (REQ-1.3);
    - no covering line: a new group line;
    - income and saving rules, from `null` and from a value;
    - weekly with 4 and 5 due dates in the window's month; every 2 months; yearly (only its month); `ends_on` mid-month; `starts_on` in the future (the current month untouched, later months fed); a due date on the 31st;
    - current month without a plan: created from all live rules; deleted and ended rules excluded;
    - current month with an empty row (R3): treated as no plan, not duplicated;
    - current month with no rule due at all: no row created;
    - following month without a plan: untouched; with a plan: only the contribution changes, other lines, income and saving kept;
    - a following month with no due date: not written (no `updated_at` change);
    - past months never written; month 13 ahead never written;
    - book timezone at a month boundary: 00:30 on the 1st in `Africa/Tunis` (UTC still the previous day), with a rule due on that day;
    - another book's plan never touched;
    - `updated_by` and `created_by` as REQ-1.10;
    - a new group line is not added where a top line covers the rule (REQ-1.4).

- [x] **T6 — Locks, race and query count** (REQ-4.1, 4.2, 1.5)
  - K9, K10, K12.
  - Verify: `AddRuleToBudgetRaceTest` (a plan row of the current month inserted by another connection after the read is re-read; only the new contribution is added); `AddRuleToBudgetQueriesTest` (the number of queries does not grow with the number of plans in the window: 1 plan and 13 plans give the same read count; writes at most 3 per month changed).

- [x] **T7 — The creation runs the budget step in its transaction** (REQ-1.1, 1.12, 1.13, 3.1, 3.3)
  - `CreateRecurringRule` calls `AddRuleToBudget` after the catch-up, loads the category first, and retries the transaction like spec 008 (K15).
  - Verify: `CreateRecurringRuleBudgetTest`:
    - a creation adds the contribution to the plan of the current month and of a following month that has a plan, and returns the same response as before (the existing `CreateRecurringRuleTest` passes unchanged);
    - a failure in the budget step (a fake that throws) rolls back the rule and its entries (REQ-1.12);
    - a creation with an amount above the limit stores the maximum and creates the rule (REQ-1.11);
    - `422 recurring_rule.limit_reached` still comes before any budget write.

- [x] **T8 — The hourly job and the other rule writes leave plans alone** (REQ-3.4)
  - No code change expected; a test makes the guarantee explicit.
  - Verify: `RecordDueEntriesLeavesPlansTest` (running `ledger:record-due-entries` and updating or deleting a rule leave every plan row and line unchanged).

- [x] **T9 — Docs** (REQ-5.1, 5.2)
  - `contract.md` of this spec (done with the spec); the pointer in spec 006's `contract.md` under `POST recurring-rules`; `CLAUDE.md` "Current state" (the sentence on spec 006 and the budget) and its "Numbering" line (009 this spec; Production readiness 010, Capacitor 011, Public launch 012); README "Money: entries and recurring rules" and "Budget"; the Postman description of `POST recurring-rules` (no route change, no new request). The roadmap artifact's numbering is the owner's to update.
  - Verify: `git diff` shows only these files; the Postman JSON still parses (`php -r` decode, run from inside the app container).

## Requirement coverage

| REQ | Task(s) | REQ | Task(s) |
|---|---|---|---|
| REQ-1.1 | T5, T7 | REQ-2.2 | T2 |
| REQ-1.2 | T3, T5 | REQ-3.1 | T7 |
| REQ-1.3 | T4, T5 | REQ-3.2 | T5 |
| REQ-1.4 | T4, T5 | REQ-3.3 | T7 |
| REQ-1.5 | T5, T6 | REQ-3.4 | T8 |
| REQ-1.6 | T5 | REQ-4.1 | T6 |
| REQ-1.7 | T5 | REQ-4.2 | T5, T6 |
| REQ-1.8 | T5 | REQ-4.3 | T1, T4 |
| REQ-1.9 | T4, T5 | REQ-4.4 | T4 |
| REQ-1.10 | T5 | REQ-5.1 | T9 |
| REQ-1.11 | T4, T7 | REQ-5.2 | T9 |
| REQ-1.12 | T7 | | |
| REQ-1.13 | T5, T7 | | |
| REQ-1.14 | T4 | | |
| REQ-2.1 | T2 | | |

## Deviations from spec

(Record any change made during implementation, with the owner's approval date.)

- **T3:** the soft-delete check (a deleted rule is not counted) is tested in T5 (`AddRuleToBudgetTest`, "deleted rules excluded"), not in `RuleContributionTest`, because `RuleContribution::of` only receives a loaded rule.
- **T6:** the race is simulated with a query listener on the same connection (the plan row is inserted after the locked read, before the insert), not with a second connection.
- **T7, REQ-1.11:** the API rejects an amount above `999999999999` with `422 validation.failed` (spec 006), so a creation cannot store a contribution above the limit as its amount. The test covers the cap on a plan line whose sum would exceed it. Owner to confirm this reading.
- **Design K9 (not a deviation in code, a correction to note):** a locking read of a month with no row takes a gap lock under InnoDB's REPEATABLE READ, so "missing months are not locked" is not exact. Two creations of the same first plan can deadlock; the three-attempt retry of `CreateRecurringRule` covers it. Not tested with two connections.
- **Frontend (not in this repo):** the app must stop calling `PlanSync` on a creation in the same release (design, "Consequences"), or each creation is counted twice.

## Verification report

Full suite: `php artisan test --compact`: 1081 passed (the 1024 of the baseline plus 57). Pint: pass on 452 files. Larastan: no errors. Postman JSON parses.

| REQ | Verified how | Result |
|---|---|---|
| REQ-1.1 | `CreateRecurringRuleBudgetTest` ("adds the rule to the current month…"); `AddRuleToBudgetTest` | pass |
| REQ-1.2 | `RuleContributionTest`, `AddRuleToBudgetTest` (weekly 4 and 5, interval, yearly, `ends_on`) | pass |
| REQ-1.3 | `BudgetDraftTest`, `AddRuleToBudgetTest` (line, top line, new group, income, saving) | pass |
| REQ-1.4 | `BudgetDraftTest`, `AddRuleToBudgetTest` ("feeds the top line") | pass |
| REQ-1.5 | `AddRuleToBudgetTest` (rebuild, empty row, no due rule) | pass |
| REQ-1.6 | `AddRuleToBudgetTest` (following month without and with a plan) | pass |
| REQ-1.7 | `AddRuleToBudgetTest` (timezone, past month, month 13 ahead, future start) | pass |
| REQ-1.8 | `AddRuleToBudgetTest` ("writes no month where the rule has no due date") | pass |
| REQ-1.9 | `BudgetDraftTest` ("reports only the lines it changed") and `AddRuleToBudgetTest` | pass |
| REQ-1.10 | `AddRuleToBudgetTest` (created_by, updated_by) | pass |
| REQ-1.11 | `BudgetDraftTest` (cap), `CreateRecurringRuleBudgetTest` (cap on a line sum) | pass; see deviation |
| REQ-1.12 | `CreateRecurringRuleBudgetTest` (budget step fails → 500, nothing stored) | pass |
| REQ-1.13 | `CreateRecurringRuleBudgetTest` (limit first); existing `CreateRecurringRuleTest` | pass |
| REQ-1.14 | `BudgetDraftTest` ("writes nothing for a rule whose new group is retired") | pass |
| REQ-2.1 | `ScheduleDatesInTest` (200 generated schedules against `dueDate`) | pass |
| REQ-2.2 | `ScheduleDatesInTest` (each listed case) | pass |
| REQ-3.1 | existing `CreateRecurringRuleTest` unchanged | pass |
| REQ-3.2 | `AddRuleToBudgetTest` ("never touches the plan of another book") | pass |
| REQ-3.3 | no migration, route or table added (diff) | pass |
| REQ-3.4 | `RuleWritesLeavePlansTest` (hourly job; edit; delete) | pass |
| REQ-4.1 | `AddRuleToBudgetQueriesTest` (same reads for 1 and 13 plans; 2 writes per month) | pass |
| REQ-4.2 | `AddRuleToBudgetRaceTest` (re-read on a concurrent insert) | pass; see K9 note |
| REQ-4.3 | `Amounts` used by `MoneyRules` and `SaveBudgetRequest`; no amount logged | pass |
| REQ-4.4 | `BudgetDraftTest` (order of three rules; frontend parity cases) | pass |
| REQ-5.1 | `specs/009…/contract.md`; pointer in `specs/006…/contract.md` | pass |
| REQ-5.2 | `CLAUDE.md`, `README.md`, Postman description | pass |
