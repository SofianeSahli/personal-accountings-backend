# 009 — Recurring rules feed the budget: API contract

> Base: `/api/v1` · JSON only · amounts are integers in minor units + `currency`
> Requirements: [requirements.md](./requirements.md) · Design: [design.md](./design.md)

No endpoint is added or changed. The request, the response, the status codes, the error codes and the throttle of `POST books/{book}/recurring-rules` stay as spec 006 defines them (REQ-3.1). This file records the side effect of that endpoint on the budget, which the app and the Postman collection rely on.

## POST books/{book}/recurring-rules — side effect on the budget

Spec 006 defines the request and the response. This spec adds one effect, inside the same request and the same database transaction (REQ-1.1, 1.12):

- the rule's contribution is added to the budget plan of each month of the window that has a plan, and to the current month, which is created when it has no plan (REQ-1.5, 1.6);
- the window is the current month in the book's timezone and the 12 months after it (REQ-1.7);
- past months are never written.

### What the plan receives

| Rule category type | Where it goes (in each month) | Amount |
|---|---|---|
| `expense` | the plan line whose category covers the rule's category; else a new line on the rule category's group | `amount × due dates in the month` |
| `income` | `expected_income` | `amount × due dates in the month` |
| `saving` | `planned_saving` | `amount × due dates in the month` |

A line that would exceed `999999999999` is stored at `999999999999`, and the rule is still created (REQ-1.11, OQ-2).

### What the response shows

The response is unchanged. A client reads the plan with `GET books/{book}/budgets/{YYYY-MM}` (spec 008). After a creation, that budget shows the new amounts in the current month and in each following month that had a plan.

### Errors

Unchanged from spec 006. No budget error code is added, and a budget failure is not mapped to a code: it rolls the creation back and answers as any unexpected failure (`500 server.error`, REQ-1.12, OQ-3).

| Status | Code | When |
|---|---|---|
| 404 | `book.not_found` | — |
| 422 | `recurring_rule.limit_reached` | the book already has 100 live rules |
| 422 | `validation.failed` | see field codes (spec 006) |
| 429 | `request.throttled` | — |

## Other routes

- `PATCH` and `DELETE books/{book}/recurring-rules/{rule}` do not change any plan (REQ-3.4). The frontend keeps adjusting the plan for those.
- The hourly job `ledger:record-due-entries` does not change any plan (REQ-3.4).
