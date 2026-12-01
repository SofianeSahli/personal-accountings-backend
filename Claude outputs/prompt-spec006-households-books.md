# Spec 006 — Households and books: write requirements, design and tasks (stop before implementing)

Start spec **006 Households and books** in this repo (`angular-frontend-toolbox`). Write the three spec documents and **stop when `tasks.md` is written**. Do not write any production code, tests or i18n files in this session.

## 0. Branch

- If `spec/005-identity` is already merged into `origin/main`: `git fetch`, check out `main`, pull, and create `spec/006-households-books`.
- If it is not merged yet: create `spec/006-households-books` from `spec/005-identity` and say so in the final report (rebase onto `main` once 005 is merged).

## 1. Read only what you need (keep tokens low)

Read, in this order, and nothing else unless a gap forces it:

1. `CLAUDE.md` (already loaded), `docs/WORKFLOW.md`, `specs/_templates/*`.
2. `specs/README.md` — what 001–005 delivered. **Do not open the full 001–004 spec files.**
3. `specs/005-identity/requirements.md`, `design.md` and `tasks.md` — the model to follow for structure, tone, length and the "toolbox part + app part" split. Skim; don't copy text.
4. `docs/ARCHITECTURE.md` — only the sections on library placement, tags and `libs/<app>/` (§2, §3, §8).
5. Backend contracts (the API is the source of truth; read only these two files, not the backend requirements/design/tasks):
   - `../personal-accountings-backend/specs/003-households/contract.md`
   - `../personal-accountings-backend/specs/004-invitations/contract.md`
6. To check which toolbox components already exist, list `shared/ui/*/src/index.ts` exports and `libs/expenses/shell` — don't read component source unless an API is unclear.

Do not run tests, lint, builds, serve or a browser (see `CLAUDE.md`).

## 2. Scope (from `docs/ROADMAP.md` item 6)

First-run choice, create household, create book, invitations, members, book switcher — against backend specs 003 and 004, working against the real backend like spec 005.

Backend rules to respect (already decided, don't reopen them):

- Nothing is created at sign-up. Money belongs to a **book**: personal books (max 5 per account, any ISO currency, own timezone) or the household's single book.
- A user belongs to **at most one household** (`POST households` → 422 `household.limit_reached`). Household = name (≤ 60); the creator is owner; owner can rename and delete it (soft delete, members freed).
- Book = name (≤ 60), currency (default TND, **never changeable**), timezone (default `Africa/Tunis`, changeable), owner `{account | household}`, `can_manage` (household book: owner only).
- Non-member → 404 `not_found`; owner-only action → 403 `forbidden`. Creations throttled 10/min.
- Invitations: no token links. The owner invites an email; the invitee sees pending invitations **in the app**, matched to their verified email, and accepts or declines; the email is only a notice. Expire after 7 days; one pending invitation per email per household; owner can cancel invitations and remove members; members can leave; a household always keeps at least one owner.
- Money is integer minor units (`@shared/util-format`); currency exponent from the book.

Design source (the mockups canvas "Dépenses — maquettes de l'app (Olivier)" is not reachable from here; these are its screens):

- **Section 2 "Foyer et carnet":** first-run choice (create a household / personal book only), with a pending-invitation card on top when one exists; create household (step 1/2: name); create book (step 2/2: name, currency, timezone) — use `ui-flow-layout` and the spec 004 stepper.
- **Section 3 "Tableau de bord":** a **book switcher** in the top bar (phone) / side rail (desktop) listing personal books and the household book. The dashboard content itself is spec 008: here use a placeholder page for the selected book.
- **Section 5:** Arabic RTL versions — same rules as spec 005 (logical properties, `<bdi>` for names/emails/amounts).
- Nav label is "Opérations" (not "Dépenses"); routes in French like spec 005 (propose them, e.g. `/bienvenue`, `/foyer/nouveau`, `/carnets/nouveau`, `/foyer`, `/invitations`).

Placement: follow the spec 005 split. Propose what is **shared** (likely nothing domain-specific: households/books are expenses-domain, so expect `libs/expenses/households/data-access` + `feature-*` libs, tagged `scope:expenses`) and justify anything you put in `shared/`. Reuse spec 004 components; list missing ones as risks, don't invent new toolbox components without saying so.

## 3. How to run the phases in this session

The owner wants all three documents in one go, like spec 005. So:

1. After reading the contracts, **ask me all blocking open questions in one batch** before writing (at most ~8, each with your recommended answer). Candidates I expect:
   - QR invitations (`POST households/{h}/qr-invitations`, `qr-invitations/preview|accept` in contract 004): in scope now (owner shows a QR code on web) or deferred to spec 009 Capacitor (camera scan)?
   - Where the selected book is remembered (localStorage key name, per account?) and what happens when it disappears (404).
   - Household settings page: rename, delete, members, invitations on one page or several?
   - First-run guard: when does a signed-in user with no book get sent to the first-run screen?
   - Currency picker: full ISO list or a short list (TND, EUR, USD…) with "other"?
2. Then write `requirements.md` (EARS, `REQ-x.y`, unhappy paths: 404/403/422 codes from the contracts, throttling, empty states, loading, expired invitation, limit reached, last owner leaving), `design.md` (placement, stores, API services and types, routes, guards, i18n key prefixes, error handling per `rxMethod`, a requirement-coverage table), and `tasks.md` (ordered, each task ≲ 150 lines of diff, `REQ` IDs per task, "verification: left to CI and the owner").
3. Any non-blocking question I didn't answer: put it in "Open questions" with your proposed default marked **Proposed — owner to confirm**. Don't invent backend behaviour; if the frontend needs something the backend lacks, list it under "Backend gaps".
4. Keep specs lean: link to spec 005 and the backend contracts instead of restating them. Target size similar to spec 005 (requirements ≲ 300 lines, design ≲ 170, tasks ≲ 50).
5. Update `specs/README.md` "Next" line only (006 in progress). Do not touch the other docs.

## 4. Finish

- One commit: `docs(expenses): spec 006 households and books requirements, design and tasks [spec 006]`. Push the branch. No PR yet. Nothing in the commit or branch may mention Claude, Anthropic or AI.
- Final report (short): branch, the three files with line counts, the open questions still marked "Proposed", backend gaps, and the task list titles. Then stop and wait for my approval before any implementation.
