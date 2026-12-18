---
name: design-review
description: Mandatory proof-before-ship review loop for any change that touches visible UI — screenshot critique at every configured breakpoint and theme, the project's deterministic anti-slop detector, CI gate parity, and distilling human corrections into DESIGN.md. Run as the final step of every UI task before the work is called done; also run standalone when asked to review a page, audit a UI for AI tells, or verify screens against the design system.
---

# Design review — proof before ship

No UI change is done on the agent's own say-so. This skill is the gate:
three checks, all run, verdict reported. It pairs with `feature-verify`:
that skill checks the screen matches the approved wireframe; this skill
checks it looks like a designed product and not an AI default.

Read `DESIGN.md` and `doc/project/design-system.md` first: they carry the
project's tell list, breakpoints, themes and detector configuration.

## 1. Screenshot critique

For every changed page or component:

1. Render headless at every breakpoint and theme configured in
   `doc/project/design-system.md` (at minimum mobile + desktop, every
   shipped theme). Use the project's capture tooling (`doc/helper/`).
2. Look at each screenshot — actually read the image, do not reason from
   the code. A picture is worth a thousand tokens.
3. Critique against the checklist, rating findings **Blocker / Major /
   Minor** with a concrete alternative per finding:

* Tokens: zero inline colors/sizes/shadows; everything traces to
  `design/tokens.css`.
* Pattern book: any component this change introduces or alters has a
  specimen on `design/showcase/patterns.html` — no specimen, not shipped.
* Typography: identity font rendered (no silent fallback), real type
  scale, comfortable measure, long translated words fit.
* Hierarchy: one primary action per screen; tiered radii/shadows, not one
  value everywhere; admin screens dense and quiet, public pages with one
  memorable element and restrained surroundings.
* States: empty, loading, error and success designed, not missing; content
  that is long, many-row, or untranslated handled.
* Anti-defaults: nothing on the tell list (`frontend-design` skill §3 plus
  `DESIGN.md`'s project list) appears without a recorded approval.
* Accessibility floor: labels on inputs, logical focus order, contrast at
  both themes, meaning never carried by colour alone.

If a check finds nothing, say so. Never invent findings to look thorough.

## 2. Deterministic detector

Run the project's configured detector over the changed files — the command
lives in `doc/project/design-system.md` (Tigron default:
`npx impeccable detect src/`). It needs no LLM and is reproducible; CI runs
the same tool, so this is the local rehearsal of the gate.

* Findings are **Blockers** by default; fix and re-run until clean.
* A finding that is genuinely wrong gets an inline waiver with a written
  reason — reviewable by a human, mirrored in `DESIGN.md`'s waivers
  section. Unused waivers are failures; prune them.

## 3. Verdict and report

Report per `AGENTS.md`:

* pages checked, screenshots per page, findings and fixes per severity;
* detector result (clean / waived, with the waiver list);
* the single weakest remaining point of the design, even if acceptable.

**Blockers outstanding → the work is not done.** Report and wait; do not
move the feature forward and do not hand it to verification.

## 4. Compound the taste

After the review, collect every correction a human made to agent-designed
UI in this session and distill each into a rule in `DESIGN.md` (or flag it
as a candidate if it needs a team decision). Corrections that stay in chat
are lost; rules in `DESIGN.md` are permanent. The system should drift
toward the project's taste, not relearn it every feature.
