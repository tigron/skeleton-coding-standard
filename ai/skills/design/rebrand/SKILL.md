---
name: rebrand
description: Rebrand or redesign an existing tool, admin panel, or customer-facing page without breaking what works. Load when asked to rebrand, redesign, restyle, modernise, unify or "make it look like ours" an existing surface. Runs an evidence audit of the current design, a keep/replace/reframe decision, the direction process on the parts being replaced, retrofit, and the design-review loop. Distinct from in-system feature work (frontend-design): here the incumbent look is evidence and anti-reference, not the reference.
---

# Rebrand — redesigning what exists

A rebrand is not greenfield work and it is not a polish pass. The existing
screen carries user expectation, muscle memory and content truth; the incumbent
look may also carry the AI tells and template defaults being removed. Treat
the current design as **evidence about what works plus an anti-reference for
what must go** — never as the style reference for the new one.

Before starting, read `DESIGN.md`, `doc/project/design-system.md` and, if it
exists, `doc/project/design-brief.md` (the `house-style` skill produces both).
If the rebrand replaces the visual world entirely, the direction process in
`house-style` runs first and its outcome gates everything below.

## 1. Audit before touching anything

Screenshot the current state at the project's configured breakpoints and
themes (`design-review` tooling), and audit what you *see*, not the code:

1. **Works** — patterns, copy, flows and densities users clearly navigate
   without help; content truth (every field, label, state that carries real
   meaning).
2. **Fails** — items on the `frontend-design` tell list and `DESIGN.md`'s
   project list; framework defaults left in place; screens with missing
   states; contrast and focus failures.
3. **Invents** — ad-hoc values outside the token system, one-off components,
   per-page colors. Each becomes a retrofit checklist item.

Also run the project's detector (`design-review` skill) and keep the report:
it is the baseline the rebrand is measured against, and it belongs in the
rebrand proposal.

## 2. Classify the job

| Type | Keeps | Replaces | Skill emphasis |
|------|-------|----------|----------------|
| **Refinement** | identity, copy, behavior, everything outside scope | defects, tells, missing states | audit + retrofit only |
| **Restyle** | structure, flows, copy, data | palette, type, spacing, component skin | direction process on the design layer |
| **Redesign** | content truth, functional requirements, constraints | the old look wholesale | full direction process; old design informs, inspires nothing |

State the classification in the proposal; a human confirms it. Silent
scope creep from restyle into redesign (or the reverse) is the main failure
mode of this skill.

## 3. Proposal — before any screen changes

Present and get a yes:

1. **Audit findings** grouped works/fails/invents, with the detector report.
2. **What is untouchable** — content truth, flows the PM approved,
   client-approved strings. A redesign may restyle a label's font, never its
   words; changing user-visible copy is an `interface-design` decision, not a
   design one.
3. **The target** — for restyle/redesign: the candidate directions from the
   `house-style` process (a named human picks; the agent never does). For
   refinement: the checklist of tells and defects being closed.
4. **Retrofit plan** — screens grouped by blast radius, which showcase
   components replace which incumbents, what gets retired from the codebase
   (one-off CSS, inline styles, unused components).
5. **Regression guard** — how behavior stays verifiable: existing tests,
   wireframe parity via `feature-verify`, and before/after screenshots.

## 4. Retrofit rules

* Replace framework defaults through the override layer only; never edit
  vendored files; never leave the old and new look side by side.
* Every changed screen converges on `design/tokens.css` and the showcase:
  after the rebrand, zero inline values may remain in its scope.
* Change one screen family per commit; before/after screenshots per family
  in the PR or feature folder — the human reviews deltas, not diffs of CSS.
* Retire, don't orphan: dead CSS and superseded components are removed in
  the same branch, so the next agent cannot find and copy them.

## 5. Proof

Run the full `design-review` loop on every changed page, plus one check
specific to rebrands: show old and new screenshots side by side and answer —
*which screen would a returning user still find in three seconds?* A rebrand
that passes the detector but breaks navigation is a failed rebrand; finding
your way around is content truth, not style.
