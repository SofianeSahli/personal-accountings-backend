# Prompt for Claude Code — angular-frontend-toolbox: close current work, document the approved architecture, start spec 001

You are working in `C:\projects\angular-frontend-toolbox` (Nx 24, Angular 22.2). Read `CLAUDE.md` first and follow it, especially the spec-driven workflow and its approval gates.

**How I want to work:** small steps. Stop at each ⛔ and wait for my approval. After each step, write a short summary in plain words: what changed, why, and how you checked it. Don't commit to `main` and don't push without my OK.

## Context (decided outside this repo, approved 2026-11-21)

- This monorepo is my **frontend toolbox**. `shared/` holds everything every app reuses, UI and logic alike, and carries no brand. Each app adds only its own pages and domain code. The first app is `expenses-management`, a household budget app for a Tunisian couple: French first, amounts in TND stored as integer millimes, backend in Laravel + Sanctum.
- An overall frontend architecture has been approved. It is written out in full below as `docs/ARCHITECTURE.md`, and from now on it is binding:
  - atomic design for the UI (tokens → atoms → molecules → organisms → templates → pages);
  - Nx library types for the rest;
  - tags `scope` / `type` / `layer` enforced by ESLint;
  - French, English and Arabic: right-to-left support from day one;
  - a brand-free toolbox with themes (Olivier is the default theme);
  - shared logic: identity session and auth pages, HTTP error handling with an error bus and a presenter.
- The visual reference is the "Olivier" design system, kept outside the repo as a claude.ai artifact. Its tokens and the reference CSS of its 16 atoms will be brought into the repo by toolbox spec 002 (tokens) and 003 (atoms). The claude.ai links in the doc are for humans; you can't open them, and you don't need them for this task.
- Toolbox spec numbers (`specs/001-…`) are this repo's own sequence, separate from the backend repo's spec numbers.

## Step 1 — Close the work in progress

The current work is the Angular 22 / Nx 24 upgrade on branch `chore/angular-22-upgrade`. Its last commits are "upgrade to Angular 22.2 and Nx 24" and "add CLAUDE.md". `main` does not have it yet.

1. Check `git status`, `git branch -a` and `specs/`. If there is any in-progress spec or work besides this branch (unticked tasks in a `specs/NNN-*/tasks.md`, uncommitted changes, another branch ahead of `main`), list it and ask me what to do with it before continuing.
2. On `chore/angular-22-upgrade`, verify:
   - `npx nx build expenses-management --configuration=development`
   - `npx nx run-many -t lint`
   - `npx nx serve expenses-management` starts. Open `/` and `/dashboard` and note any console errors.
3. Report what passes and what fails. Known issues already listed in `CLAUDE.md` don't block closing; anything new does, so tell me about it.
4. ⛔ **Stop.** Propose how to close it (merge `chore/angular-22-upgrade` into `main`, or open a PR) and wait for my OK. Then do it.

## Step 2 — Document the architecture (docs only, no code)

Create branch `docs/toolbox-architecture` from the updated `main`.

1. **Create `docs/ARCHITECTURE.md`** with exactly the content at the end of this prompt.
2. **Update `CLAUDE.md`.** Keep everything that is still true: the spec workflow, coding conventions, state rules, i18n/dates/HTTP rules, verification without a test runner. Change only what follows.
   - **Project:** state that this repo is a toolbox plus apps, and that `docs/ARCHITECTURE.md` is binding and must be read before creating or moving any library or component. Keep the current project table, mark each library's target home from the migration table, and mark `launcher`, `uncensored` and `profile-section` as "to be parked or removed in spec 001".
   - **New section "Architecture (summary)":** 10–15 lines max, pointing to the doc for detail:
     - the levels rule;
     - the placement rule (same in every app → `shared/` with `provideX`; one app → `libs/<app>/`);
     - "toolbox UI is presentational, data-access never imports UI";
     - "components read only `var(--ui-*)`, no raw colours or sizes";
     - "no ngx-translate in toolbox UI, use `UI_TEXT`";
     - "native elements use attribute selectors";
     - "CSS logical properties only (RTL / Arabic), never `left`/`right`".
   - **Libraries & boundaries:** replace the import rules with a pointer to `docs/ARCHITECTURE.md` §2–3. Keep the alias rule (import only through `@shared/...`, never deep paths) and "libraries never import from apps".
   - **Style:** replace "Bootstrap utility classes before custom CSS" with "Bootstrap grid and utility classes for layout; components use toolbox tokens; overrides go in the `app` cascade layer, never `!important`". Note that this applies once spec 002 lands; until then, existing code keeps its current styles.
   - **New section "Toolbox roadmap"**, listing specs 001–005 as in ARCHITECTURE §8, with 001 marked "next".
   - **Known issues:** keep the list and note that spec 001 fixes them.
3. **Update `README.md`** (it is outdated or generic; replace it):
   - what this repo is (toolbox + apps), in 3–4 sentences;
   - a table of apps and libraries: today's state, plus "target" with a pointer to the architecture doc;
   - prerequisites (Node version from `.nvmrc` or `package.json` engines if present, else state the version you used) and the main commands (serve, build, lint, and test/e2e marked "coming in spec 001");
   - how work is done: specs in `specs/`, the approval gates, link to `CLAUDE.md`;
   - links to `docs/ARCHITECTURE.md` and `CLAUDE.md`.
4. Run `npx nx run-many -t lint` to make sure nothing broke (docs only, so it should be unchanged).
5. ⛔ **Stop.** Show me the diff of `CLAUDE.md` and `README.md`, plus a one-line note per change. On my OK, commit (`docs: add toolbox architecture, update CLAUDE.md and README`) and merge or open a PR as I say.

## Step 3 — Spec 001 Foundations: requirements only

Follow `CLAUDE.md` Phase 1. Copy `specs/_templates/` to `specs/001-foundations/` and write **only `requirements.md`**.

Scope (what spec 001 must deliver; express each as user stories and EARS criteria with `REQ-x.y` IDs):

1. **Unit tests:** a Vitest runner that works for apps and libraries.
   - Prefer Angular's own Vitest unit-test builder if Angular 22.2 provides it. Otherwise use the Nx/Analog Vitest setup; that choice belongs in `design.md`, not here.
   - The existing `*.spec.ts` files that import `@ionic/angular` are fixed or removed.
   - `nx test <project>` works, and `nx affected -t test` works.
2. **End-to-end:** a Playwright project for `expenses-management` with one smoke test (the app loads, the sign-in page renders). No backend is required for the smoke test.
3. **Boundaries:**
   - every project gets `scope` / `type` tags, plus `layer` where relevant, per ARCHITECTURE §3;
   - the `depConstraints` from §3 go into `eslint.config.mjs`;
   - existing libraries get honest interim tags (for example `shared/auth` mixes types: tag it as it is today and note the split planned in spec 005);
   - `nx lint` passes with the rules on, or every violation is listed as known and assigned to a later spec, never silently disabled.
4. **Known issues fixed:**
   - production `fileReplacements` in `expenses-management`;
   - `ui-components:build` without `ng-package.json` (fix or remove the target);
   - `profile-section` (remove);
   - `launcher` and `uncensored` parked (excluded from CI and from `run-many`) or deleted. List this as an open question for me.
5. **CI:** GitHub Actions on every PR runs lint, test and build for affected projects; e2e runs on `main`.

Non-goals (state them explicitly): no new UI libraries, tokens, themes or atoms (specs 002–003); no removal of ng-bootstrap, `moment` or bootstrap-icons (spec 004); no change to auth or HTTP behaviour (spec 005); no visual changes.

Open questions to list for me (don't answer them yourself):
- park or delete `launcher` and `uncensored`;
- the Node version to pin in CI;
- whether CI runs on GitHub Actions only, or also needs to run locally via a script.

⛔ **Stop** after `requirements.md`. Present it, then wait for my approval before writing `design.md`.

---

## Content for `docs/ARCHITECTURE.md` (copy exactly, everything between the two `~~~~` lines)

~~~~markdown
# Toolbox architecture

Status: **approved 2026-11-21**. Binding for every app and library in this monorepo. Rationale and diagrams: [architecture doc](https://claude.ai/artifact/D6EsE3LjZTyZvzfH6AaM6U). Visual reference: [Olivier design system](https://claude.ai/artifact/5zWMu9cFRGm9LBrTjZFkoQ).

This monorepo is a **toolbox** (`shared/`) that every app reuses, plus the apps themselves. The toolbox carries no brand, and it holds both UI and logic that every app needs: session, sign-in screens, HTTP errors and stores. Each app writes only its own pages and domain code.

## 1. Layers

UI is organised with atomic design. Everything else uses Nx library types.

| Level | Rule that decides | May import |
|---|---|---|
| tokens | a value, not a component | util |
| atom | one element or visual primitive; holds no other component except an icon | tokens, util |
| molecule | two or more atoms doing one small job | atoms, tokens, util |
| organism | a distinct section of a screen with its own layout | molecules, atoms, tokens, util, domain |
| template | a page layout with named slots and no content | organisms and below |
| page | a routed screen in a `feature` library; the only UI that injects stores | everything except other pages |

Toolbox UI (tokens → templates) is **presentational**: signal inputs and outputs only. No store, no HTTP, no router and no translation keys.

Non-UI library types: `feature` (pages, wiring) · `data-access` (API clients, signal stores, interceptors) · `domain` (models, pure rules, no Angular) · `util` (pure helpers).

## 2. Library map

```
apps/
  expenses-management/            scope:expenses  type:app
  ui-catalog/                     scope:shared    type:app     every component, every state, theme switcher
shared/                           THE TOOLBOX     scope:shared
  ui/tokens/        @shared/ui-tokens         type:ui layer:tokens     semantic CSS variables, theme + accent service, cascade layers
  ui/atoms/         @shared/ui-atoms          type:ui layer:atom
  ui/molecules/     @shared/ui-molecules      type:ui layer:molecule
  ui/organisms/     @shared/ui-organisms      type:ui layer:organism
  ui/templates/     @shared/ui-templates      type:ui layer:template
  themes/olivier/   @shared/theme-olivier     type:ui layer:tokens     default theme (tokens.json -> CSS)
  identity/data-access/   @shared/identity-data-access   type:data-access   SessionStore, AuthStrategy (cookie | token), guards
  identity/feature-auth/  @shared/identity-feature-auth  type:feature       sign-in, register, email code, reset pages
  http/data-access/       @shared/http-data-access       type:data-access   interceptors, ApiError mapping, ErrorBus
  http/feature-errors/    @shared/http-feature-errors    type:feature       ErrorBus -> dialog / toast / redirect
  stores/                 @shared/stores                 type:data-access   withCrudOperations, withLoader, withQuery (existing)
  util/format/            @shared/util-format            type:util          money (fr-TN, millimes), dates (local YYYY-MM-DD)
  util/forms/             @shared/util-forms             type:util          validators, error keys
libs/
  expenses/<domain>/      scope:expenses
    feature-<screen>/     type:feature
    data-access/          type:data-access
    domain/               type:domain
    ui/                   type:ui layer:organism   app-specific pieces built from toolbox atoms
```

Rule of placement: if every app does it the same way, it goes in `shared/` and is configured with `provideX({...})` and injection tokens. If only one app does it, it goes in that app's `libs/<app>/`. App code moves to the toolbox only when a second app needs it.

## 3. Boundaries (eslint.config.mjs)

Every project has a `scope` tag and a `type` tag. UI libraries also have a `layer` tag. `@nx/enforce-module-boundaries`:

```js
depConstraints: [
  { sourceTag: 'scope:shared',   onlyDependOnLibsWithTags: ['scope:shared'] },
  { sourceTag: 'scope:expenses', onlyDependOnLibsWithTags: ['scope:expenses', 'scope:shared'] },

  { sourceTag: 'type:app',         onlyDependOnLibsWithTags: ['type:feature', 'type:data-access', 'type:ui', 'type:domain', 'type:util'] },
  { sourceTag: 'type:feature',     onlyDependOnLibsWithTags: ['type:data-access', 'type:ui', 'type:domain', 'type:util'] },
  { sourceTag: 'type:data-access', onlyDependOnLibsWithTags: ['type:data-access', 'type:domain', 'type:util'] },
  { sourceTag: 'type:domain',      onlyDependOnLibsWithTags: ['type:domain', 'type:util'] },
  { sourceTag: 'type:util',        onlyDependOnLibsWithTags: ['type:util'] },
  { sourceTag: 'type:ui',          onlyDependOnLibsWithTags: ['type:ui', 'type:domain', 'type:util'] },

  { sourceTag: 'layer:tokens',   onlyDependOnLibsWithTags: ['type:util'] },
  { sourceTag: 'layer:atom',     onlyDependOnLibsWithTags: ['layer:tokens', 'type:util'] },
  { sourceTag: 'layer:molecule', onlyDependOnLibsWithTags: ['layer:atom', 'layer:tokens', 'type:util'] },
  { sourceTag: 'layer:organism', onlyDependOnLibsWithTags: ['layer:molecule', 'layer:atom', 'layer:tokens', 'type:domain', 'type:util'] },
  { sourceTag: 'layer:template', onlyDependOnLibsWithTags: ['layer:organism', 'layer:molecule', 'layer:atom', 'layer:tokens', 'type:util'] },
]
```

Data-access never imports UI. Where logic must reach the screen (HTTP errors), it publishes on a signal bus, and a `feature` library presents it.

## 4. Component conventions

- **Selectors:** prefix `ui-` in the toolbox and the app prefix in app libraries. Native elements get attribute selectors (`button[uiButton]`, `a[uiButton]`, `input[uiInput]`, `select[uiSelect]`, `input[type=checkbox][uiSwitch]`), so forms and keyboard work natively. Use ControlValueAccessor only for custom controls with no native element.
- **API:** standalone, `ChangeDetectionStrategy.OnPush`, `input()` / `model()` / `output()`, variants as string unions, no `any`.
- **Text:** no ngx-translate inside toolbox UI. Pages pass translated text in. Built-in strings (Fermer, Chargement…) come from the `UI_TEXT` token, French by default.
- **Icons:** `<ui-icon name="…">`, inline SVG from a registry (`provideIcons`). The source set is Lucide. No icon fonts.
- **Overlays:** Angular CDK (Dialog, Overlay, Menu, A11y). No ng-bootstrap.
- **Money:** `<ui-amount>` and `@shared/util-format` with `Intl.NumberFormat('fr-TN')`. Values are always integer minor units. No `moment`.
- **Right-to-left (Arabic):** locales `fr`, `en`, `ar`; `dir` and `lang` on `<html>` come from the account locale. Use only CSS logical properties (`margin-inline-start`, `inset-inline-end`, `text-align: start`), never `left`/`right`; Stylelint enforces it. Directional icons are flagged in the registry and mirror in RTL. Time charts run right to left in RTL. Emails, phones and amounts stay LTR inside `<bdi>`. Money in Arabic uses `Intl.NumberFormat('ar-TN')` (Latin digits, `1.843,500 د.ت.`). Font stack: Inter, then IBM Plex Sans Arabic, with a taller line height for Arabic. The catalog shows every component in RTL.
- **Accessibility, part of done:** focus ring token, 44 px touch targets, a label or `aria-label`, and a keyboard test per interactive atom.

## 5. Theming

The toolbox is brand-free. Components read only `var(--ui-*)`.

| Layer | Example | Set by |
|---|---|---|
| palette | `--ui-palette-olive-600` | the theme only; never read by components |
| semantic (the contract) | `--ui-color-bg`, `--ui-color-ink`, `--ui-color-accent`, `--ui-color-accent-soft`, `--ui-color-danger`, `--ui-font-sans`, `--ui-radius-md`, `--ui-control-height` | the theme |
| component | `--ui-button-radius`, `--ui-input-border`, `--ui-card-shadow` | defaults to semantic; a theme may override |

- A theme is a `tokens.json` (Olivier format) compiled to one CSS file. Olivier lives in `shared/themes/olivier`. A client's theme lives in the client app's folder.
- An app selects a theme with `provideUi({ theme, accent })` plus the theme CSS. Bootstrap `--bs-*` variables are mapped from the same tokens.
- Light and dark: `[data-theme]` on `<html>`.
- Cascade layers: `@layer reset, vendor, tokens, ui, app;`. Apps override in `app`, never with `!important`, and never fork a component.
- Bootstrap: only Reboot, the grid and utilities, in the `vendor` layer.
- Checks: Stylelint refuses raw colours, sizes, fonts and physical `left`/`right` properties in toolbox styles, and a CI script verifies WCAG AA contrast for every theme in light and dark.

## 6. Tests

- **Atoms and molecules:** Vitest + Angular Testing Library (variants, disabled, keyboard path, accessible name).
- **Organisms and templates:** add two viewport widths.
- **Catalog:** Playwright screenshots, light and dark, on `main`.
- **Logic libraries:** the existing CLAUDE.md rules (store error paths, `HttpTestingController`).

## 7. Migration of existing code

| Today | Becomes |
|---|---|
| `TextInput`, `SelectComponent` | `uiInput` / `uiSelect` atoms + `ui-form-field` molecule |
| `SwitchButtons` | `ui-segmented-control` molecule |
| `DateInput`, `FilesInput`, `ErrorAlert`, `ContextMenu` | `ui-date-field`, `ui-file-picker`, `ui-alert`, `ui-menu` (CDK) molecules |
| `Loader` | `ui-spinner` atom |
| `ModalWrapper`, `Confirmations`, `Toast` | `ui-dialog`, `ui-confirm-dialog` (CDK), `ui-toast-region` organisms |
| `NavBar`, `AppNavbar`, `DrawerHeader` | `ui-top-bar`, `ui-side-rail`, `ui-bottom-tabs` organisms + `ui-app-shell` template |
| `ImageCropper` (fabric) | its own lazily loaded library |
| `validators`, `validators-messages` | `@shared/util-forms` |
| `TimesAgoPipe`, display-mode service | `@shared/util-format`, `@shared/ui-tokens` |
| `ripple.directive` | removed |
| `shared/auth` | `identity/data-access` + `identity/feature-auth` |
| `errors-displayer.service`, `http-errors-interceptor` | `http/data-access` + `http/feature-errors` |
| `shared/profile-section` | removed (empty) |

## 8. Order of work (one spec each, approved before code)

1. **Foundations:** merge the Angular 22 upgrade, add Vitest and Playwright, tag every project, write the depConstraints above, fix the known build issues.
2. **Tokens and themes:** `ui-tokens`, `theme-olivier`, the theme compiler, cascade layers, Bootstrap trim, `util-format`, the Stylelint and contrast checks.
3. **Atoms and catalog:** the 16 atoms in the Olivier design system, plus `apps/ui-catalog`.
4. **Molecules, organisms and templates:** CDK overlays, app shell; remove ng-bootstrap, `moment` and bootstrap-icons.
5. **Shared logic:** `http/*` and `identity/*`, with the auth pages rebuilt on the auth layout (Sanctum cookie strategy).

App architecture (expenses) comes after this, in `libs/expenses/`.
~~~~
