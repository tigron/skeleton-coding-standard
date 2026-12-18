---
name: ui-components
description: Choose and introduce modern open-source UI components into a screen — tables, pickers, charts, modals, menus, tabs, toasts. Load when a needed component is missing from the project's showcase, when picking a framework or component library for a new tool, or when auditing component provenance. Decides through a ladder (showcase first, then vetted open-source intake), fixes license and pinning, and admits no component that keeps its vendor's default look.
---

# UI components — picking modern, open-source pieces

A component is never typed into existence per page and never installed on a
hunch. This skill is the intake gate: where a component may come from, what
makes it acceptable, and how it enters the project's reference so the next
screen copies it instead of inventing it.

Read first: `design/tokens.css` + `design/showcase/` (what already exists),
`DESIGN.md` and `doc/project/design-system.md` (the project's framework and
pinned versions), and `doc/project/design-brief.md` §6 (what was promised).

## 1. The ladder — stop at the first rung that satisfies

1. **The showcase.** The component exists in `design/showcase/` or the
   project's app components: use it. Done — do not browse the internet for
   what the house already has.
2. **The pinned framework.** The project's admin framework (default: Tabler)
   has it: use it *through the override layer*, never bare (the stock
   framework look is itself a review failure).
3. **Vetted open-source intake.** Nothing on either rung: bring in an
   external component under the rules below, then promote it into the
   showcase so it becomes house property.
4. **Hand-build** on the token system: only when no library reasonably
   covers the need (a bespoke visualization, a domain-specific control) and
   the plan says why.

## 2. Framework-free is allowed — with a spine

Modern open-source components are welcome beyond the incumbent framework
(e.g. copy-in "registry"-style component collections, headless primitive
libraries, standalone widgets) provided the result obeys the contract:

* **Server-rendered HTML + CSS stays the base.** No JS framework may be
  introduced into a server-rendered project to get one dropdown.
* **Tokens win over themes.** The component's markup/classes may come from
  anywhere; its *appearance* must be restyled to come from `design/tokens.css`
  — colors, spacing, radii, shadows, type. A component that ships visible
  vendor defaults (its own blue, its own radius, its own font) fails review
  until retokenized. The test: can you tell which library it came from? Then
  it isn't done.
* **Behavior is small, local and progressive.** Small vanilla JS or a tiny
  dependency is fine (menus, tabs, dialogs via native elements where
  possible); the screen must still render and its primary action still work
  without the enhancement.
* **Accessibility comes with the component, not after it.** Prefer a library
  that ships correct focus management, keyboard support and ARIA (headless
  libraries earn their keep exactly here). If it doesn't, it's not
  "modern", it's a liability — pick another.

## 3. Intake checklist — every new dependency, once

Record the filled checklist per component in `doc/project/design-system.md`
(or its components section):

- [ ] **License**: MIT / Apache-2.0 / BSD / ISC (or another genuinely
      permissive license, recorded). Copyleft UI code needs a developer
      decision, not an agent's shrug.
- [ ] **Pinned and self-hosted**: exact version in-repo; fonts, CSS and JS
      files vendored, no CDN at runtime.
- [ ] **Provenance**: source repo + URL + version, so an update or audit can
      find its way back.
- [ ] **Retokenized**: zero vendor colors/sizes surviving; everything traces
      to `design/tokens.css`.
- [ ] **Showcased**: added to `design/showcase/` in its project appearance
      **and** to the pattern book (`design/showcase/patterns.html`) with its
      token/class label; these are the copy-sources for every later screen.
- [ ] **Detector-clean**: `design-review`'s detector runs over the component
      and passes.
- [ ] **Small**: dependency weight is proportionate to what it does; a
      200 KB library for a tooltip fails.

**Default-refuse list** (a human may still approve, with a `DESIGN.md`
entry): anything pulling a JS framework into a server-rendered page;
icon fonts (use SVG icons — the project's set per `DESIGN.md`, Tabler Icons
by default); any component whose default theme is visible in the product;
anything that phones home (analytics, update pings, remote fonts).

## 4. Updating and removing

* Framework/component versions are **pinned**; upgrading is a change with
  screenshots, same as a redesign — an unpinned UI library is a silent
  redesign.
* A component leaving the roster retires its CSS, its showcase entry and its
  call sites in one branch. No orphans for the next agent to find.
