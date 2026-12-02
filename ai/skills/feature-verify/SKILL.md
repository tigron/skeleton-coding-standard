---
name: feature-verify
description: VERIFY steps of the feature lifecycle — re-run all checks, walk every acceptance criterion and wireframe with the developer, sync the user scope to what was actually built, deliver the test guide, and move the folder from 2-build to 3-ready-for-test (and on to 4-implemented after testing) on explicit confirmation. Use when the user asks to verify, confirm, sign off, test or finish a feature in doc/spec/2-build/ or doc/spec/3-ready-for-test/.
---

# Feature verify

Load `feature-lifecycle` first. Follow `AGENTS.md` — the question protocol and
hard boundaries are mandatory. Load `interface-design` when *Interface affected*
is yes.

This skill covers the two verification gates of the lifecycle: the developer
check that ends the build (`2-build → 3-ready-for-test`), and the tested-and-
confirmed gate that ends testing (`3-ready-for-test → 4-implemented`). Which
one runs depends on where the folder sits.

## Gate 1 — build to ready-for-test (folder in `doc/spec/2-build/`)

1. **Preflight.** Check out the feature branch; the working tree must be
   clean. Report where the folder actually is if it is not in `2-build/`.

2. **Re-run every check** defined in `AGENTS.md` (the project's checks —
   scoped test runs, static analysis on touched paths — as configured there)
   and update *Verification results*. If anything fails, stop and report. Do
   not fix it here; the developer decides whether to go back into the build.

3. **Walk the acceptance criteria.** Present every AC as one of:
   - ✅ verified automatically — name the test
   - 🔎 needs manual check — exact steps
   - ❌ failing or not covered — explain
   Ask the developer (with the `question` tool when available) to confirm each
   manual check. Without explicit confirmation of every AC, stop.

4. **Check against the wireframes** (interface affected). For every approved
   wireframe and state, have the developer open it in the running app and
   confirm it matches. Record each in the wireframe table of *Verification
   results*. An unapproved deviation blocks: back to build, or the PM approves
   it now and the wireframe is updated.

5. **Sync the user scope** with what was actually built (*Decisions*,
   *Implementation notes*, wording): human-readable language only, no
   developer terms, no code — it is the contract the client accepted and the
   source for release documentation. Ask when the correct client-facing
   description is unclear; run the `humanizer` skill over changed prose.

6. **Deliver the test guide.** Create at the folder root:
   `<feature-name>_test-guide.md` plus its PDF via the project's spec-PDF
   tooling (`doc/helper/`) — a screenshot per step (capture tooling in
   `doc/helper/`, screenshots never committed), and an opening *What this
   feature touches* section naming the screens or applications the change
   affects, in the words a user would recognise.

7. **Move** the folder to `3-ready-for-test/` with the phase transition
   procedure.

8. **Report** per `AGENTS.md`. End with:
   `Hand the test guide and the user scope to the PM/testers. When they pass and the developer confirms, run verify again to move to 4-implemented.`

## Gate 2 — tested to implemented (folder in `doc/spec/3-ready-for-test/`)

1. Collect the test outcome from the PM/testers: pass, or feedback. Feedback
   alone does **not** send the folder back to `2-build/` — report it and wait
   for the developer's instruction.

2. On a pass **and** the developer's explicit confirmation: move the folder to
   `4-implemented/` with the phase transition procedure — or to
   `4-implemented/hotfix/` when the work was cut from and merged into the
   `hotfix` branch.

3. **Merge** into `development` only if the developer explicitly asks in this
   session; otherwise give the exact commands. Never push without instruction.

4. **Report** per `AGENTS.md`. End with:
   `The feature now sits in the release queue. When a release is declared, doc/project/release-procedure.md sweeps it into 5-released/<date>/; customer-facing release notes and KB articles come from the user scope via the release-documentation skill.`
