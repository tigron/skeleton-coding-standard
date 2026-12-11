---
name: house-style
description: Create or update a project's house style — the brand and design reference every UI is built from. Load when a project has no design reference yet, when a rebrand needs a new visual world, when the team asks for a style guide/house style/design tokens, or to (re)collect the design brief. Runs the developer questionnaire, produces candidate directions, gets a named human to choose, codifies the result into design/ and DESIGN.md. Never chooses the brand itself.
---

# House style — brief, directions, reference

The house style is the project's single visual truth: `design/` (tokens,
override layer, fonts, showcase), `DESIGN.md` (decisions with reasons) and
`doc/project/design-system.md` (the map). This skill creates and updates it.
Feature work *uses* the reference (`frontend-design`); rebrands *change* it
here, then retrofit through `rebrand`.

The one iron rule, from the coding standard: **the agent presents, a named
human decides.** No palette, typeface or direction ships because the agent
liked it.

## 1. The brief (questionnaire)

Ask the developer (and, for public pages, whoever owns the brand) the
questionnaire in `templates/TEMPLATE_design-brief.md`, using the `question`
tool when available — interactively, not as a form dump. Store the answers as
`doc/project/design-brief.md`; the human may also fill the template offline
and hand it over. The brief is binding input: a pinned aesthetic in the brief
outranks the agent's taste, exactly as `DESIGN.md` outranks it later.

Anything unanswered is asked, never guessed. A vague answer ("modern, clean")
gets probed: *clean like a bank or clean like a tool?*

## 2. Candidate directions

Per the direction process (coding standard, *Designing interfaces with AI*):

* **Public/marketing** — three candidates. Each is one page of proposal:
  named palette (4–6 hex values), 1–2 typefaces with roles, layout concept
  with an ASCII wireframe, one-sentence principle, and *why this fits the
  brief* — grounded in the subject matter, audience and job named in it.
* **Admin/tools** — one baseline: dense, quiet, precision over color. Its
  identity is spacing rhythm, type scale and table behavior, not a palette
  statement.
* Every candidate passes the anti-new-uniformity check first: against the
  `frontend-design` tell list, `DESIGN.md`'s project list, and the overused
  fonts the detector flags (the model's defaults — Inter, Roboto, Open Sans,
  Poppins and friends — are never proposals).
* Present candidates as **real HTML mockups with real content from the
  brief**, not mood boards: the same copy in all three, so the comparison is
  about the design. The reference implementation in this standard's
  `ai/reference/` is the starting vocabulary; diverge deliberately.

## 3. The human decision

One named person picks (or rejects with reasons). Record in `DESIGN.md`:
the choice, the rejected candidates in one line each, the reasons, the date,
the decider. Rejected directions stay recorded so nobody re-pitches them.

## 4. Codify

Turn the chosen direction into the contract — content project-owned, shape
fixed by the standard:

1. `design/tokens.css` — colors named, neutrals as a ramp, real type scale,
   spacing rhythm, tiered radii/shadows per hierarchy level, every supported
   theme. Values exist *only* here.
2. `design/fonts/` — self-hosted files of the chosen faces, license recorded
   per family in `DESIGN.md`.
3. `design/overrides.css` — the framework override layer (framework choice
   and component intake go through the `ui-components` skill).
4. `design/showcase/` — at least one page per shipped context (public
   landing; admin list + detail + settings + auth), built only from tokens
   and intake-approved components. The showcase is approved visually by the
   human before it becomes the reference.
5. `design/showcase/patterns.html` — the **pattern book**: every token,
   every element and **every component the pinned framework provides** on
   one page, restyled to the tokens (typography and text elements; buttons;
   links; badges and statuses; alerts; banners; avatars; cards; lists;
   tables; empty states; loaders, dimmers, toasts, tooltips, popovers;
   dropdowns, modals, offcanvas; pagination, tabs, subnav, accordion;
   progress and steps; timeline; the full form-control family; icons; plus
   the project's own components). Interactive components render in their
   representative state. The shape of the corporate-identity sheets, but
   rendered from the real stylesheet. This is the page the human approves
   the house style on, the map a new agent reads first, and the contract
   with the team: *a component not on the pattern-book page does not exist
   for the showcase.* Never copy a framework component out-of-the-box to
   ship it: its presence on the page means the tokens reached it. Every
   intake component and every `DESIGN.md` rule with a visual consequence
   gets a specimen here, labeled with its token/class names, in every
   shipped theme.
6. `doc/project/design-system.md` — the map: framework and pinned version,
   override layer, detector command, breakpoints and themes, where tokens,
   fonts and showcase live, vendored guidance.
7. New screen types recur? Add the component to the showcase first, then use
   it (the import-never-invent rule applies to the reference itself).

## 5. Updating the house style

* A correction a human makes during any `design-review` becomes a rule in
  `DESIGN.md`; a rule that contradicts a token is a direction change and
  returns to step 3.
* Rebrand of the whole system → this skill's steps 2–4 (classification and
  retrofit live in `rebrand`).
* Quarterly-ish: re-run the detector's tell list against showcase and recent
  pages — AI-cluster looks shift; yesterday's distinctive is today's default.
