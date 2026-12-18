# Using the AI coding guidelines — what happens in your project

Generated from `ai/index.md` (Skeleton Coding Standard, AI-assisted
development). This is the map, not the contract: the rules live in
`ai/index.md` and the lifecycle skills.

You asked the project's agent to adopt the coding guidelines. Here is the
timeline of what it will do — and where it needs you.

## Phase 0 — Trigger

| # | Who | What |
|---|-----|------|
| 0 | Developer | "Use the skeleton coding standards in this project." |
| 1 | Agent | Reads the standard, inspects the project (`doc/`, `.opencode/skills/`, `AGENTS.md`), reports what it will create vs. keep. Nothing is overwritten: existing files are kept and only completed where missing. |

## Phase 1 — Workflow skeleton

| # | Who | What |
|---|-----|------|
| 2 | Agent | Creates the stage folders: `doc/spec/0-concept/` … `4-implemented/` (with `4-implemented/hotfix/`) and `5-released/`, each committed with a `.gitkeep`. Dated `5-released/YYYY-MM-DD/` folders come with the release runs. |
| 3 | Agent | Copies the standard's skills into `.opencode/skills/`, keeping the group folders: `lifecycle/` (feature-lifecycle, feature-concept, feature-verify), `design/` (interface-design, frontend-design, house-style, rebrand, ui-components, design-review) and `content/` (release-documentation, translate, humanizer). Skills that already exist in the project are never overwritten — and a skill the project already has flat (`.opencode/skills/<id>/`) is *moved* into its group, never left beside the grouped copy: two folders with one skill ID make one silently override the other. |
| 4 | Agent | Copies the helpers into `doc/helper/` (spec-pdf, capture tooling, capture-user) and fills their project-configuration blocks. |
| 4a | You | Say which typeface the project's PDFs must use (Nunito Sans is the platform default) and supply the brand mark `.png` and the font's `.ttf`/`.ufm` files for the PDF media store — renders fail silently without them. |

## Phase 2 — Investigation and generation

| # | Who | What |
|---|-----|------|
| 5 | Agent | Writes `doc/spec/HOWTO.md`: the stage rules, gates, naming and transitions. |
| 6 | Agent | Reads the actual codebase and generates the `doc/project/` documents from facts — apps and routing, connecting to apps, database, migrations, issue-tracker access, release procedure, release-note configuration (never-expose list), spec-pdf contract, lifecycle overview. |
| 6a | You | Answer what cannot be found in code: issue tracker, branches, merge-request mechanism, customer languages, what must never reach client-facing text. |
| 7 | Agent | Creates `doc/release-note/` (README + template). |
| 8 | Agent | Creates or updates `AGENTS.md` (conventions, question protocol, hard boundaries) and commits the setup on a branch. |

## Phase 3 — Smoke test (not done until this passes)

| # | Who | What |
|---|-----|------|
| 9 | Agent | Renders a sample spec to PDF — proves the brand mark and fonts resolve. |
| 10 | You | Say yes to creating the throwaway capture account: `prepare-capture-user.php` writes to the database and runs only on your explicit OK. |
| 11 | Agent | Captures one screenshot via the Playwright tooling; `--remove` deletes exactly what it made. |
| 12 | Agent | Walks a dummy feature through `0-concept → 1-design` to prove gates, naming and header blocks behave. |
| 13 | Agent | Reports: created / kept / open decisions. A failed smoke test is reported as failed — no silent "all good". |

## Day to day, afterwards

* A feature is a folder; the stage folder is its status:
  `0-concept → 1-design → 2-build → 3-ready-for-test → 4-implemented → 5-released`.
* **Gates never open without your explicit word.** The agent never moves a
  folder, approves a build or passes a test phase on its own judgement.
* Tester feedback does not send a feature back to build by itself — you
  instruct that move.
* Test guides arrive as markdown plus PDF, screenshots taken by the house
  capture tooling and never committed.
* Release runs follow `doc/project/release-procedure.md`: the date comes
  from you, the merge-request gate blocks (no verdict is not a green light),
  the queue sweeps in one `git mv` batch, note and archive freeze after
  delivery.
