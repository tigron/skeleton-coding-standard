# AI-assisted development

Projects which follow this coding standard develop features together with
an AI agent. To keep that collaboration predictable for everyone touching a
feature — project managers, testers and developers — all projects follow the
same feature lifecycle described in this section.

A feature is a folder which walks six stages. The folder is its status.

When a feature touches visible UI, the visual design rules in
[Designing interfaces with AI](design.md) apply on top of the lifecycle:
build against the project's design reference, never invent values, and run
the review loop before anything ships.

## Principles

* A feature is a folder; the stage folder it lives in is its status.
* A gate (stage transition) only opens on an explicit statement from the
  responsible human — never on the agent's own judgement.
* The user scope is the client's contract. Client-facing text (release
  notes, knowledge base articles, customer documentation) is always written
  from the user scope, never from the technical scope.
* Whenever the build drifts from what the user scope describes, the user
  scope is updated, still in human language.
* Nothing from the technical scope — no file paths, no internal mechanics,
  nothing about margins or billing — ever reaches client-facing text.

## The lifecycle

All stages live under `doc/spec/`:

```
0-concept
│  PM writes the user scope: flow, wireframes, pinned wording, effort
│  quote. Not committed by default; the PM may commit if they want to.
│  gate: client accepts the offer + developer confirms the approval
│  (ticket type + number) → branch + first commit
▼
1-design
│  Technical scope, impact investigation, full/lite track, wireframes
│  PM-approved when the interface is affected.
│  gate: developer approves the build. No code changes before this.
▼
2-build
│  Implement, test, keep the user scope true to what ships.
│  gate: verification walks checks + acceptance criteria + wireframes with
│  the developer; test guide (md + PDF) made.
▼
3-ready-for-test
│  PM/testers test with the guide and the user scope. Feedback goes back
│  to 2-build, but ONLY on the developer's instruction.
│  gate: tests passed + developer confirms.
▼
4-implemented
│  Queue. Merged to development. Hotfix work lives in 4-implemented/hotfix/.
│  gate: a release is declared — developer supplies the date.
▼
5-released/YYYY-MM-DD/
   Whole queue swept in one batch (git mv). Frozen.
```

### Stage overview

| Stage | Who works | Lives in | Leaves when… |
|-------|-----------|----------|--------------|
| 0 Concept | PM (+ agent) | `doc/spec/0-concept/<feature>/` — not committed by default, the PM decides | Client accepts the offer and the developer confirms the approval with ticket type and number → folder moves to `1-design` on a new branch |
| 1 Design | Developer / agent | `doc/spec/1-design/<feature>/technical/` | Wireframes PM-approved (when the interface is affected), then the developer explicitly approves the build. No code changes. |
| 2 Build | Developer / agent | `doc/spec/2-build/<feature>/` | Build done: tests pass, verification walked with the developer |
| 3 Ready for test | PM / testers | `doc/spec/3-ready-for-test/<feature>/` | Tests pass and the developer confirms |
| 4 Implemented | — (queue) | `doc/spec/4-implemented/<feature>/`, hotfix work in `4-implemented/hotfix/` | A release is declared |
| 5 Released | — (archive) | `doc/spec/5-released/YYYY-MM-DD/<feature>/` | Never — it is frozen |

## Folders and documents

One feature folder, two documents (plus the test guide):

```
<feature-name>/
├── <feature-name>_user-scope.md      ← written first in 0-concept, kept true
├── <feature-name>_test-guide.md      ┐ created during 3-ready-for-test
├── <feature-name>_test-guide.pdf     ┘ (screenshots live only in the PDF)
└── technical/
    └── <feature-name>_technical-scope.md
```

### User scope

The user scope is written first, during the concept stage, and is kept true
to what actually ships. It must:

* be written in non-technical language;
* pin every user-facing string word for word;
* contain Given/When/Then acceptance criteria;
* contain the effort quote.

It is the source for release notes and knowledge base articles.

### Technical scope

The technical scope is the developer's record. It must contain the full
impact investigation, the UI-field-to-storage mapping and the verification
results. It never reaches client-facing text.

### Test guide

Created during `3-ready-for-test`, in Markdown plus a PDF rendering.
Screenshots live only in the PDF.

### Header block

Every document carries a header block:

```
Feature:       <feature name>
Document:      <user scope | technical scope | test guide>
Phase:         <current stage>
Last updated:  <YYYY-MM-DD>
Client:        <client>   (concepts only)
```

Only the transition procedure changes the `Phase` line.

## Two tracks

* **Full** — anything a client can see, any schema or permission change.
* **Lite** — invisible fixes and scripts; same stages, fewer sections.

The agent proposes the track during design, the developer confirms.

## Branch naming

Branches are created at the concept → design gate, named:

    <bug|support|feature>/<ticket>/<feature>

The ticket type and number are supplied by the developer when confirming the
approval.

## Release procedure

The runbook lives in the project's `doc/project/release-procedure.md`; this
standard defines what the run must do. One run, two stops: it halts for the
developer's release date and for the developer's read of the note. The run is
idempotent — rerunning it while the note and its archive folder already exist
resumes the batch instead of duplicating it.

1. **The release date comes from the developer** — never inferred from git,
   from a tag, or from the calendar. It is used in exactly `YYYY-MM-DD` form
   in two filenames that must never diverge: `doc/release-note/YYYY-MM-DD.md`
   and `doc/spec/5-released/YYYY-MM-DD/`.

2. **Block if anything is outstanding against `development`.** Use the
   project's merge-request mechanism (see `AGENTS.md`). A timeout, an
   unreachable host or a refused authentication each count as **blocked**,
   never as clear: no verdict is not a green light. Anything outstanding:
   stop, list the merge requests, alert the developer, create nothing. This
   run only reads — merging is a separate action and needs a human OK per
   merge request.

3. **Create the note** `doc/release-note/YYYY-MM-DD.md`, per the project's
   `doc/release-note/README.md`:
   * The queue is what sits in `doc/spec/4-implemented/` when the release
     starts. Folders still in `3-ready-for-test/` are **not** queue
     material: nothing ships before the PM or testers have verified it.
   * Every entry is written from the **user scope** at the feature folder's
     root — never the technical scope — for an external audience; our
     commercial model never appears.
   * Work with nothing to tell the customer — margin or billing tweaks,
     internal tooling — ships **silently**: excluded from the note, still
     swept by step 4.
   * Reconcile against the commits since the last release boundary (recorded
     in the previous note's scope line): a commit with no spec behind it
     still goes in, named as un-specced work; work that already reached
     production through a hotfix merge stays out — it shipped, so it is not
     being announced.
   * Write both range endpoints into the note's **scope line**, so the next
     release starts where this one ended.

4. **Move the released specs.** One `git mv` batch, the whole queue: every
   feature folder from `4-implemented/` into `5-released/YYYY-MM-DD/`,
   **including** everything under its `hotfix/` subfolder (moved as a
   `hotfix/` group so the archive keeps showing what reached production
   outside the release train) **and** the specs of internal work that never
   appears in the note. `git mv` only — history is what makes an archived
   spec worth reading. The dated folder records what was in the queue; the
   note records what the reader hears.

5. **Deliver, then freeze.** The developer reads the note — that is the
   freeze point. Until the release actually goes out the date may still
   move, and renaming the note **and** its archive folder with `git mv` is
   normal. After delivery both are append-only: never rewritten, never
   renamed. A date that slipped without the files being corrected is
   explained in the *next* note.

### Hotfixes

Work cut from and merged into the hotfix branch skips the release train: its
folder goes to `4-implemented/hotfix/`, and the next release run acknowledges
it in the note's "Shipped ahead" section.

### After the cut

Three follow-ups belong to the release rather than to a feature:

* **Release documentation** — the PM can request the customer-facing pieces:
  the release note and knowledge base articles, drafted in English,
  translated via the `translate` skill, and placed as drafts in the
  project's documentation system until someone explicitly says publish
  (handled by the `release-documentation` skill). The approved deliverables —
  and their PDF renders, written beside their markdown, never in a scratch
  location like `util/` — are saved in `doc/spec/5-released/YYYY-MM-DD/`,
  visible next to the feature folders of their batch.
* **Flagged follow-ups become specs** — anything the note flags as
  outstanding (a duplicate migration, a schema question) becomes its own
  spec in `doc/spec/1-design/`, not a footnote that survives three releases.

## Project setup

Every project adopting this standard must provide:

| Topic | Source of truth |
|-------|-----------------|
| Stage rules, gates, naming, transitions | `doc/spec/HOWTO.md` + `feature-lifecycle` skill |
| Concept phase (offer, pinned wording) | `feature-concept` skill + its template |
| Wireframes, UX review, PM approval | `interface-design` skill |
| Visual build discipline (tokens, anti-defaults, context rule sets) | `frontend-design` skill + the project's `design/` reference |
| Design brief (developer questionnaire) and the house style / direction process | `house-style` skill + `doc/project/design-brief.md` |
| Rebranding or redesigning an existing tool or page | `rebrand` skill |
| Component choice and open-source intake | `ui-components` skill |
| Proof-before-ship design review | `design-review` skill |
| Brand decisions and their reasons | `DESIGN.md` |
| Design system map, detector command, breakpoints | `doc/project/design-system.md` |
| Verification and test handover | `feature-verify` skill |
| Declaring a release, sweeping the queue | `doc/project/release-procedure.md` |
| Writing the release note | `doc/release-note/` (template + configuration) |
| Customer documentation | `release-documentation` skill |
| Translated deliverables | `translate` skill |
| Removing AI writing tells from prose | `humanizer` skill |
| Coding conventions for the agent | `AGENTS.md` |

### Installing the skills

This standard ships the skills above, ready to copy, grouped by domain:

```
ai/skills/
├── lifecycle/
│   ├── feature-lifecycle/
│   ├── feature-concept/    (+ templates/TEMPLATE_concept.md)
│   └── feature-verify/
├── design/
│   ├── interface-design/
│   ├── frontend-design/
│   ├── house-style/        (+ templates/TEMPLATE_design-brief.md)
│   ├── rebrand/
│   ├── ui-components/
│   └── design-review/
├── content/
│   ├── release-documentation/
│   ├── translate/
│   └── humanizer/
└── vendor/                 (vendored community guidance, see below)
```

Copy them into the adopting project's `.opencode/skills/` directory,
**keeping the group folders** (`.opencode/skills/design/frontend-design/`
…). The groups organize; they do not rename: a skill's ID stays its folder
name (`design/frontend-design` → ID `frontend-design`), so skills keep
referring to each other by ID whatever the layout — and a project may keep
a flat layout it already has. What a project must not do is have both: a
skill folder moved into a group and an old flat copy of the same ID side by
side, where one silently wins by load order.
Vendored community guidance (distilled anti-default references, attributed
and license-pinned) lives in `ai/skills/vendor/`; projects that want it copy
it the same way — it informs, it never overrides the project's `DESIGN.md`.

* **Never overwrite a skill that already exists in the project.** A
  project-specific version of a skill wins: it contains the project's own,
  more specific guidelines. Diff against the standard's version instead, and
  only add what the project version lacks.
* The skills are generic on purpose: anything project-specific (knowledge
  base system, languages, tooling, naming conventions, detector choice) is
  configured in the project files they reference — `doc/spec/HOWTO.md`,
  `doc/project/release-procedure.md`,
  `doc/project/release-note-configuration.md`, `doc/project/design-system.md`
  and `AGENTS.md`.

Additionally:

* A `.gitkeep` file must be available in `doc/spec/0-concept/` so the
  stage structure exists in the repository. Concept files are not
  committed by default; the PM may commit them if they want to.

* Every skill listed above must exist in the project and cover the listed
  responsibility; the agent uses them to enforce the lifecycle.

## Adopting the standard in a project

When a project asks to use this standard, the agent runs the following setup.
Nothing here overwrites existing project files: everything that already
exists is kept and only completed where it is missing.

1. **Create the stage structure** `doc/spec/0-concept/` through
   `doc/spec/4-implemented/` (plus `4-implemented/hotfix/`) and
   `doc/spec/5-released/`, each committed with a `.gitkeep`; the dated
   `5-released/YYYY-MM-DD/` folders are created by the release runs.

2. **Copy the skills** from `ai/skills/` (groups included, see
   [Installing the skills](#installing-the-skills)) into the project's
   `.opencode/skills/` — never overwriting a skill that already exists
   (see [Installing the skills](#installing-the-skills)).

3. **Copy the helpers** from `ai/helper/` into the project's `doc/helper/`
   and set their project configuration blocks:

   ```
   ai/helper/
   ├── README.md                   the helper contract and rules of thumb
   ├── spec-pdf.php                markdown spec → A4 PDF (brand mark and
   │                               kicker are constants at the top)
   ├── capture.js                  Playwright capture client (job files)
   ├── capture-screenshot.php      one-shot screenshots: crop, pad, annotate
   └── prepare-capture-user.php    throwaway capture account (project model
                                   access is marked PROJECT-SPECIFIC)
   ```

   The lifecycle depends on these: the test guide of every feature is
   delivered as markdown **plus a PDF** produced by `spec-pdf.php` with
   screenshots from the capture tooling.

   `spec-pdf.php` renders only what the platform's PDF media store
   (`store/dompdf/master/media/`) holds: **ask the developer which typeface
   the project's PDFs must use** (Nunito Sans, the platform default, is the
   out-of-the-box value) and have them supply the brand mark (`.png`) and
   the font's `.ttf` files with their `.ufm` metrics there **before the
   first render** — without them dompdf silently falls back to Helvetica or
   prints no mark, which is exactly the failure the smoke test below
   catches.

4. **Create `doc/spec/HOWTO.md`** — the human-facing description of the
   stages, gates, naming and transitions, matching the `feature-lifecycle`
   skill.

5. **Set up the design contract**
   ([Designing interfaces with AI](design.md)). If the project already has
   a visual design system, check it against the contract — `design/`
   (tokens, override layer, pinned framework, fonts, showcase), `DESIGN.md`
   and the project map below — and complete what is missing. If it has
   none, run the `house-style` skill: collect the design brief
   (questionnaire), present candidate directions, have **a named human
   pick** (the agent never chooses the brand), then codify the choice into
   `design/` and `DESIGN.md`. The standard ships a seedable reference
   implementation (`ai/reference/`: admin baseline, tokens,
   override layer, public direction candidates) to start from — starting
   from it is allowed, shipping it unapproved is not.

6. **Generate the project documents** in `doc/project/` **from the project
   itself**: the agent investigates the codebase and writes facts, never
   boilerplate. Required files and what each must make findable:

   | File | What it must document |
   |------|-----------------------|
   | `apps-and-routing.md` | the project's apps; how a hostname becomes an app; routes, modules and controllers; actions; auto-routing; what to check when a URL does not do what you expect |
   | `connecting-to-apps.md` | the hostname rule; hostnames that live in the database; where hostnames are configured; exceptions; API base URIs; connecting from a developer machine |
   | `database.md` | table/column naming; magic columns and soft delete; data types; column order; foreign keys; deprecating tables or columns; the object layer; caching pitfalls around raw SQL; SQL style; tenant scoping |
   | `design-system.md` | the design contract filled in for this project: admin UI framework and its pinned version; override-layer layout; the detector command; screenshot breakpoints and shipped themes; where tokens, fonts and the showcase live; vendored community guidance |
   | `migrations.md` | the migration commands; where files live; what decides whether a migration runs; package migrations; test environments and snapshots; known gotchas |
   | `issue-tracker-access.md` | read-only ticket access for the agent: authentication, endpoints, the fields and journals worth reading, how this repository references tickets |
   | `release-procedure.md` | the runbook for declaring a release — this standard's [Release procedure](#release-procedure) filled in with the project's own mechanisms |
   | `release-note-configuration.md` | identity and branches; merge-request mechanism; issue tracker and key patterns; systems touched; business domains; commands and files; translation artifacts; audience conventions; the **never-expose list**; the publish rule |
   | `spec-pdf-generation.md` | the PDF contract for `spec-pdf.php`: fixed rules, audiences and outputs, image policy, procedure, markdown constraints, engine gotchas, options/CSS/footer contract, verifying the output |
   | `feature-lifecycle-overview.md` | the one-page map for PMs, testers and developers, generated from this section with the project's paths and tooling filled in |

7. **Create `doc/release-note/`** — its `README.md` (how a note is written)
   and template; the values the procedure reads live in
   `doc/project/release-note-configuration.md`.

8. **Create or update `AGENTS.md`** — the coding conventions, the question
   protocol, the hard boundaries, and routing to the lifecycle skills.

After the setup, verify it end to end: render a sample spec to PDF, capture
one screenshot, walk one feature folder through `0-concept` → `1-design` to
prove the gates and helpers work in the new project, and run the
`design-review` loop once against a showcase page to prove the detector and
screenshot tooling work. The capture test needs a throwaway account:
`prepare-capture-user.php` **writes to the
database**, so it runs only after the developer has explicitly said yes to
that exact command — and `--remove` afterwards deletes exactly what it made.
