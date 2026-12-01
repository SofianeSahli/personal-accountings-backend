# Prompt — Frontend: spec 010 amendment, the backend now fills the plan when a rule is created

> Paste into Claude Code, opened in `C:\projects\angular-frontend-toolbox`, on branch `spec/010-recurring-reminders` (not committed yet).

---

Backend spec 009 (`C:\projects\personal-accountings-backend\specs\009-recurring-rule-budget\`) now adds a new recurring rule's contribution to the budget plans **on the server**, in the same transaction as `POST recurring-rules`: the current month (created from all live rules if it has no plan) and the following months up to 12 ahead that have a plan. Same placement rules as our `recurring-plan.ts`. The response of `POST recurring-rules` is unchanged.

If the app keeps calling `PlanSync` on creation, **every new rule is counted twice**. Both changes must ship in the same release.

## Do

1. **Spec first** (small amendment, ask me to approve before code): in `specs/010-recurring-reminders/`
   - `requirements.md`: rewrite REQ-3.2 as « WHEN a rule is created THE SYSTEM SHALL reload the budget; the backend adds the rule to the plans (backend spec 009, link its `contract.md`) ». Remove « No backend change » from the header for this point, and add a decision D11 (owner, 2026-11-26): creation is handled by the backend; edit, stop and delete (REQ-3.3, 3.4) stay in `PlanSync`.
   - `design.md` and `tasks.md`: same change, plus a « Deviations » line.
2. **Code**, after approval:
   - `recurring/data/recurring.store.ts` (`write`): call `planSync.ruleChanged` only when `before !== null` (edit, stop, delete). Creation keeps `ledger.changed(bookId, 'all')`, so budget, dashboard and reminders reload.
   - `budget/data/plan-sync.ts`: remove the creation branch (`mayCreate`, the `rules.list` + `planFromRules` call). Keep `planFromRules` itself: the budget page still uses it for REQ-3.1 (auto-fill of a month opened without a plan).
   - Tests: update `recurring.store.spec.ts` (no `ruleChanged` call on create, still called on update and remove) and `plan-sync.spec.ts` (drop the « creates the current month… » case, keep edit/stop/delete).
3. Run `npx nx affected -t lint test --base=main --output-style=static`, fix failures, record the result in `tasks.md`. No commit until I ask.

## Do not

- Touch REQ-3.1 (auto-fill on open), REQ-3.3–3.9, reminders or line delete.
- Change the budget or recurring API models: the contract is unchanged.
