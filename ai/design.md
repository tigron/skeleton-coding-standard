# Designing interfaces with AI

Every front end an agent (or human) builds in a project following this
standard — public pages and admin tools alike — must look professionally
designed, not AI-generated, and consistently so, without needing a designer
in the loop for every screen.

This section defines the **method and the contract**. It never defines brand
values: no palette, no typeface, no radius is written into this standard.
Values live in the project's own design reference (see
[The contract](#the-contract)); the standard prescribes only that the
reference must exist, what it must contain, and how it is used.

## Principles

* **Agents produce consistency by copying a curated reference, not by
  inventing from prose rules.** Prose guidance removes the bad; only a real
  codebase of tokens and components guarantees the good.
* **Two contexts, two rule sets.** Public/marketing pages are distinctive,
  subject-driven, one memorable element per page. Admin and tools are
  explicitly *not* landing-page-flavored: dense, quiet, information-first;
  motion only in response to user action; hierarchy through type weight and
  spacing, never decoration.
* **Import, never invent.** If a token, component or font already exists in
  the project's design reference, it is imported. Inventing new values is a
  review-loop failure, not a style choice.
* **Decisions are recorded with their reasons** in `DESIGN.md`, so future
  agents and humans do not relitigate them.
* **Gates open on human statements only** — the same rule as the feature
  lifecycle [index.md](index.md). No visual direction ships because the
  agent likes it; a named human approves it.
* **Guard against new uniformity.** Whatever direction is chosen is checked
  against the current list of AI-generated cluster looks, so replacing one
  default with another is caught.

## Where design work happens

| Situation | What runs |
|-----------|-----------|
| Project has no design reference yet | `house-style` skill: brief questionnaire → the full direction process below, once, before any UI work |
| Feature changes visible UI inside the existing system | `frontend-design` skill during `1-design` and `2-build`; build to the existing reference |
| Feature needs a component the showcase lacks | `ui-components` skill — the intake ladder (showcase → framework → vetted open-source → hand-build) |
| Existing tool or customer page gets a new look | `rebrand` skill — audit, classification (refinement / restyle / redesign), retrofit; the direction process runs through `house-style` when the visual world is replaced |
| Feature introduces a genuinely new screen type | Direction process for that pattern only; outcome recorded in `DESIGN.md` |
| Any UI change before it ships | `design-review` skill — mandatory, no exemptions |

Wireframes and flow (structure, copy, PM approval) remain governed by the
`interface-design` skill; this section governs the **visual execution** of
what `interface-design` approved.

## The direction process (bootstrap)

Run once per project, typically during adoption of this standard.

1. **Brief.** The `house-style` skill collects it: audience, contexts
   (public, admin, or both), the content that must fit, hard constraints
   (existing tools to retrofit, languages), pinned aesthetics and the
   named human who decides. Stored as `doc/project/design-brief.md`; a
   pinned answer outranks the agent's taste.
2. **Candidate directions — directions, not pixels.** For public: three
   candidates, each one page of proposals containing a named palette (4–6
   hex values), 1–2 typefaces with roles, a layout concept with an ASCII
   wireframe, and a one-sentence principle. For admin: one baseline — admin
   is boring on purpose; its identity is density and precision, not color.
3. **Anti-new-uniformity check.** Every candidate is checked against the
   tell list in the `frontend-design` skill and the AI-cluster looks of the
   moment (cream/serif/terracotta, acid-green-on-black, broadsheet
   hairlines…). A candidate that matches a cluster is rejected or revised.
4. **Typography is decided here, not later.** Type carries most of the
   not-AI signal. Constraints: self-hosted webfont files, correct language
   coverage, variable or few fixed weights, a license that allows
   self-hosting. The model's defaults (Inter, Roboto, Open Sans, Poppins and
   friends) are not proposals — they are the tell.
5. **A named human picks.** The team, not the agent. The agent presents;
   the human decides. The decision and its *reasons* go into `DESIGN.md`.
6. **Codify.** The chosen direction becomes `design/tokens.css`, the
   override layer, and the showcase (see the contract). The showcase is
   approved visually before it becomes the reference.

Projects that already have a brand or an existing design system skip the
proposal step: steps 3, 5 and 6 still run, with the existing brand as the
single candidate.

## The contract

Every project adopting this standard provides a design reference. The
standard fixes the file contract; the content is the project's own:

```
design/
├── tokens.css                    one token system as CSS custom properties:
│                                 named base colors, neutrals as a ramp (no
│                                 ad-hoc greys), a real type scale, spacing
│                                 rhythm, tiered radii/shadows that encode
│                                 hierarchy, every supported theme
├── overrides.css                 the framework override layer (when the
│                                 project builds on a UI framework)
├── fonts/                        self-hosted webfont files
└── showcase/                     running examples: at least one page per
                                  context the project ships (public landing,
                                  admin list + detail + settings + auth),
                                  plus patterns.html — the pattern book:
                                  every token and component on one page, the
                                  human's approval artifact and the rule that
                                  a component not shown there does not exist
DESIGN.md                         decisions and reasons, approved directions,
                                  the project's tell list, review waivers
doc/project/design-brief.md       the developer questionnaire answers (the
                                  house-style skill's template), binding input
doc/project/design-system.md      the map: what exists, where, how to use it
```

Rules of the contract:

* **Never edit vendored framework files.** Layer overrides after the
  framework's stylesheet and redefine its variables on `:root`.
* **Pin the framework version** in-repo. An unpinned UI framework is a
  silent redesign.
* **Keep the framework's good parts**: layout primitives, icon set, form
  structure. Replace only what reads as default (stock blue, airy marketing
  density, gradient widgets, stat-card grids).
* **The showcase is the source agents copy from.** Every component an agent
  needs exists there or in the token file; if it is missing, it is added to
  the reference first, then used — never improvised per page.
* Out-of-the-box framework styling on a shipped page is a review failure.

## The review loop

Baked into the `design-review` skill as a non-optional final step of every
UI task. Proof before ship, three checks:

1. **Screenshots.** Every changed page, rendered headless at the project's
   configured breakpoints and themes; the agent critiques each against the
   checklist. A picture is worth a thousand tokens.
2. **A deterministic detector.** The project configures one tool that
   checks raw HTML/CSS against the anti-default list without an LLM, so the
   result is reproducible and CI-usable. The standard requires *a*
   detector; which one is project configuration (the Tigron default is
   `impeccable`, run as `npx impeccable detect`).
3. **CI gate.** The same detector runs in the pipeline; findings block
   merge like lint errors. Inline waivers are explicit, carry a reason, are
   reviewable, and unused waivers are reported as failures.

Feedback loop: every correction a human makes to agent-designed UI during
review becomes a rule in `DESIGN.md`. The system compounds and drifts
toward the project's taste over time.

## Tooling policy

The standard is tool-agnostic on purpose. Configured per project in
`doc/project/design-system.md`:

| Knob | Standard's requirement | Typical value |
|------|------------------------|---------------|
| Admin UI framework | one, pinned, with an override layer | Tabler (Bootstrap-based, no JS framework) |
| Public pages | hand-written CSS on the token system | — |
| UI components | showcase first, then framework, then vetted open-source intake (`ui-components` skill); framework-free libraries allowed if retokenized, behavior is small and progressive, no JS framework enters a server-rendered page | showcase components; Tabler; framework-free MIT/Apache libraries |
| Detector | deterministic, runs on raw HTML/CSS, CI-usable | impeccable |
| Breakpoints & themes for screenshots | at least mobile + desktop, every shipped theme | 375px + 1440px, light/dark |
| Community guidance skills | may be vendored into `.opencode/skills/`; a project-specific version always wins | vendored set in this standard's `ai/skills/vendor/` |

Adopting community guidance (vendor pinned, attributed, with its license)
is encouraged; re-inventing it is not. But no community skill overrides the
project's `DESIGN.md` or the token contract.
