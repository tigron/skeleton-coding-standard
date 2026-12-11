---
name: frontend-design
description: Build discipline for any work that creates or changes visible UI — public pages, admin screens, tools, emails. Loads the project's design reference (design/ tokens, overrides, showcase, DESIGN.md) and enforces plan-first, copy-don't-invent, and the anti-default rules before code is written. Use during 1-design when the interface is visually affected and during 2-build when implementing UI. Ends by requiring the design-review skill before ship.
---

# Front-end design

Companion to `interface-design`: that skill approves *what the screen does
and says* (flow, wireframes, wording, PM approval); this skill governs *how
it looks and feels*. Both apply to any change a user can see.

Load the project's design reference first — it is binding:

* `design/tokens.css`, `design/overrides.css`, `design/fonts/`
* `design/showcase/` — the components you are allowed to copy; start at
  `design/showcase/patterns.html`, the pattern book that shows every token
  and component in one page
* `DESIGN.md` — decisions, reasons, and the project's tell list
* `doc/project/design-system.md` — the map of what exists where

If `design/` does not exist, stop: run the bootstrap direction process
(*Designing interfaces with AI* in the coding standard) before building UI.
Never design a project's look ad hoc per page.

## 1. Plan before code (mandatory)

For every UI task, present a short plan and get a yes before writing
screens:

1. **Context**: public/marketing or admin/tool — the rule sets differ and
   must not mix.
2. **Reference**: which showcase screen or existing component this work
   copies. A new screen type names its closest cousin and what differs;
   inventing a new pattern needs a reason in the plan.
3. **Content**: the real strings and data that will appear. Lorem-style
   filler is banned; layout is designed around real content, and translated
   text runs 20–35% longer.
4. **Deviation**: any new token, component or font this task needs, and why
   the reference lacks it. New values go into `design/` first, then get
   imported — never defined inline.

Critique the plan yourself before showing it: the weakest point, named.

## 2. Import, never invent

* Colors, spacing, radii, shadows, type sizes come from `tokens.css`
  custom properties. A hex code outside `design/` is a review failure.
* Components come from the showcase. If what you need is missing, add it to
  the reference (one place, reused), then use it.
* Fonts come from `design/fonts/`. Falling back to a system or web font is
  a review failure.
* Framework files are never edited; only the override layer changes them.

## 3. Anti-defaults (the tell list)

These read as AI-generated. They are banned unless `DESIGN.md` records an
explicit approval:

* Inter/system/Roboto/Open Sans/Poppins as the identity font.
* Purple-blue gradients; gradient heroes with the "big number + small
  label" stat pairing.
* Cream + serif + terracotta; acid green on black; broadsheet hairlines —
  the current AI-cluster looks; keep `DESIGN.md`'s list current.
* Uniform rounded cards with one identical soft shadow on everything
  (hierarchy is encoded in *tiered* radii and shadows, not one value).
* ALL-CAPS eyebrow labels above every heading; `→` on every button; emoji
  as icons (use the project's icon set).
* fade-slide-up on every section; motion that decorates instead of
  responding to user action.
* Lorem-style filler copy; placeholder names; screens with no data state.

## 4. Context rule sets

**Public/marketing** — distinctive and subject-driven: ground the design in
what the site is about, one memorable element per page, everything else
restrained. Type and color carry the personality before imagery does.

**Admin/tools** — information-first, Linear-style quiet: dense rows, tight
spacing, no hero treatment on a dashboard, no stat-card grid reflex,
hierarchy through type weight and spacing, motion only as feedback to an
action. The stock framework look (default blue, airy marketing density,
gradient widgets) is the failure state — the override layer exists to
prevent it.

## 5. Self-critique before hand-off

Before calling the work done, screenshot what you built and critique it as
a demanding design lead: which single element would embarrass the team in a
portfolio review? Fix it, then run the `design-review` skill — shipping
UI without that loop is not allowed.
