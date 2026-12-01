# Off-spec fix — mobile polish after spec 007 (before spec 008)

Repo: `angular-frontend-toolbox`. Start from `main` (spec 007 merged in #10). Create branch `fix/007-mobile-polish`.
One PR, three commits, one per issue below. Keep each commit small, around 100 lines if you can. Don't write a new spec folder. Instead, add a short "Follow-up fixes (post-merge)" section at the end of `specs/007-categories-operations/tasks.md` that lists the three items and links them to this PR.

Follow `CLAUDE.md` exactly. In particular: run no tests, lint or builds, and don't serve or open a browser. CI and the owner do that. Do update or add the Vitest specs next to the code you change. Follow the toolbox rules: `--ui-*` tokens only, CSS logical properties only (Stylelint, RTL for Arabic), Lucide icons, UI text through UI_TEXT in the toolbox and through translations (fr / en / ar) in the app, motion tokens (durations 120/200/320 ms, easing `cubic-bezier(0.2,0,0,1)`, 0 ms under `prefers-reduced-motion`).

If anything below conflicts with the code you find, stop and ask before you guess.

---

## 1. Dialog / bottom sheet doesn't scroll on phones (toolbox bug, affects every dialog)

**Repro (375×667):** on /operations, tap + to open "Nouvelle opération". The sheet fills the screen and the "Enregistrer" button is cut off at the bottom edge. You can't scroll, so you can't submit the form.

**Root cause (measured in the DOM):** `.cdk-overlay-pane.ui-dialog-pane` is 667 px tall with `overflow: hidden`. The `cdk-dialog-container` inside it grows to its content (762 px). Its `max-block-size: inherit` resolves to a percentage of a parent that has no definite height, so it never limits the container, and its `overflow-y: auto` never starts. File: `shared/ui/organisms/src/styles/overlays.scss` (`.ui-dialog-pane`, `.ui-dialog-pane--sheet`, `.ui-dialog-pane .cdk-dialog-container`).

**Fix in the toolbox Dialog organism, not in the entry sheet:**
- Make the pane a flex column (`display: flex; flex-direction: column`). The container gets `flex: 1 1 auto; min-block-size: 0`.
- Layout inside the dialog: `ui-dialog-header` stays fixed at the top, `ui-dialog-body` is the only part that scrolls (`overflow-y: auto; overscroll-behavior: contain`, momentum scrolling on iOS), and `ui-dialog-footer` stays visible at the bottom, padded with `env(safe-area-inset-bottom)`. The primary action must always be visible without scrolling.
- Check that the 132 px sheet footer is really needed. Trim it if it's only padding.
- Keyboard: when the soft keyboard opens on the amount or comment field, the focused field and the footer must stay reachable. Use `dvh` units, and add `interactive-widget=resizes-content` to the app's viewport meta tag if it isn't there yet.
- Check every other dialog for regressions: the category picker, book/household dialogs, ConfirmDialog, and both desktop dialog and phone sheet presentations.
- Tests: assert the layout contract (body is the scroll container, footer stays outside it) in `dialog.spec.ts`.

## 2. FAB on phones for adding an operation

Today the only add control on a phone is a small ghost "+" in the top bar (`signed-in-shell.html`, `uiTopBarTrailing`). It's easy to miss. The page's primary "Ajouter" button only appears on wider screens.

- Toolbox: add a generic FAB (either a `fab` variant of `UiButton` or a small `ui-fab` atom, whichever fits the atom conventions better): 56 px, round, primary colour from the theme, shadow token, focus ring, icon plus a required `aria-label`.
- AppShell template: add a `uiShellFab` slot. Below the medium breakpoint (820) it's fixed at `inset-inline-end: var(--ui-space-4)`, just above the bottom tabs, with the safe-area inset taken into account. From medium up, the slot is hidden, because the side rail already has the "Ajouter une dépense" button. Mirror it in RTL.
- When the FAB is shown, the content area gets bottom padding so the last list row is never hidden behind it.
- App: in the signed-in shell, put the FAB in the slot when `canAdd()` is true (same `add()` handler and same `shell.addExpense` label). Remove the top-bar "+" so phones don't show two add buttons.
- Small entrance animation (scale and fade, 200 ms). Show the FAB on Accueil and Opérations, and hide it on Foyer and Compte, where adding an operation doesn't make sense. Add a route data flag if that's the cleanest way.

## 3. Category picker: an expanding accordion instead of drill-down

File: `apps/expenses-management/src/app/categories/parts/category-picker.ts` (and `.html`). Today, tapping a top category (e.g. "Alimentation") replaces the list with its children and a back arrow, and the sheet jumps from full height to half height. The owner wants every category to stay on screen and expand in place.

- Replace the `Step` drill-down (`step`, `back()`, `moveTo()`) with expansion state. Only one top category is open at a time: opening one closes the one that was open, so the list stays short.
- Hierarchy is top → group → leaf. Inside an open top, show its groups. A group with leaves expands the same way (only one group open per top), with its leaves indented one level and laid out with logical properties. Tapping a leaf picks it, as today.
- Filter mode (`mode: 'filter'`): branches can be selected, so an open top or group shows an "All of <name>" row first (add translation keys in fr/en/ar).
- Animation: fluid height animation using the CSS `grid-template-rows: 0fr → 1fr` technique (no JS height measuring), 320 ms with the easing token. Chevron rotates 90° (mirrored in RTL), children fade and slide in slightly. 0 ms under reduced motion. After opening, scroll the opened header into view smoothly if its children would end up below the fold.
- Accessibility: each expandable row is a `<button>` with `aria-expanded` and `aria-controls`. Collapsed content is `inert`/hidden from assistive tech. Keyboard: Enter or Space toggles. Keep focus on the toggled header (drop the current heading-focus logic, which was only needed for drill-down).
- Search stays as it is: when the query isn't empty, show the flat results list with paths. Recents and the "Objectif d'épargne" chip stay at the top.
- The sheet must not jump in height when a category expands. With fix 1 in place, the picker body scrolls inside a stable sheet.
- Update `category-picker.spec.ts`: expand/collapse, single-open behaviour, pick a leaf, filter-mode "All of" rows, and aria-expanded values.

## Also noticed (small, include it if it's trivial)

Opening the category picker from the entry sheet marks the empty Montant field as touched, so "Saisissez un montant" appears before the user has tried to save. Show validation errors only after a submit attempt, or after the user has typed in and left the field.

## Done when

The PR description lists the three fixes with the root cause of #1, and gives a manual check list for the owner to run at 375×667, in both fr and ar (RTL): the sheet scrolls to Enregistrer, the FAB sits above the tabs and doesn't cover the last row, and the accordion expands smoothly with no height jump.
