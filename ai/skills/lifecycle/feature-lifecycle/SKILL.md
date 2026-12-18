---
name: feature-lifecycle
description: Shared rules of the feature lifecycle — the six stages under doc/spec/, their gates, full/lite tracks, folder and file naming, the document header block, and the phase transition procedure. Load before any work in doc/spec/ and together with feature-concept, feature-verify or interface-design. Not for coding conventions (those are in AGENTS.md).
---

# Feature lifecycle

Every feature starts as a concept and moves through the phases below. The
**folder a feature lives in is the source of truth for its status**; the
*Phase* line in each document repeats it for copies that leave the repository.
Only the transition procedure below updates that line. Work that is quoted to
a client (new features, integrations, any client-visible behaviour change)
starts in `0-concept/`; fixes and scripts on the lite track may start directly
in design.

The canonical description of the stages for humans is `doc/spec/HOWTO.md`;
`AGENTS.md` routes agents to the phase skills. This skill is the machine
contract both point at — if they disagree, this skill and `doc/spec/` win on
structure, `AGENTS.md` wins on coding and commit conventions.

## Phases and gates

| Phase | Directory | Skill | What happens | Gate to leave |
|---|---|---|---|---|
| Concept | `doc/spec/0-concept/` | `feature-concept` | Functional user scope the client receives with the offer: flow, wireframes, every user-facing string pinned, client-facing effort. **No code, no branch, not committed by default.** | Client accepts the offer (stated by the user) **and** the developer confirms the approval with ticket type and number |
| Design | `doc/spec/1-design/` | — (HOWTO) | Investigate, write the technical scope, wireframe, PM word review. **No code changes.** | Wireframes approved by the PM (when the interface is affected), then the developer explicitly approves the build |
| Build | `doc/spec/2-build/` | — (HOWTO) | Implement, test, keep the technical scope and the user scope accurate. | Build done: tests pass, developer confirms verification can start |
| Ready for test | `doc/spec/3-ready-for-test/` | `feature-verify` | Test guide (md + PDF, screenshots) delivered with the folder; PM/testers test against the user scope and the guide. | PM/testers pass the feature **and** the developer confirms |
| Implemented | `doc/spec/4-implemented/` | `feature-verify` | Confirmed and merged to `development`. Hotfix-delivered work sits in `4-implemented/hotfix/`. | Release run declares it live (see release-procedure) |
| Released | `doc/spec/5-released/YYYY-MM-DD/` | `release-procedure.md` | Read-only archive, one dated folder per release; the join to `doc/release-note/YYYY-MM-DD.md`. | — (frozen; customer docs via the `release-documentation` skill) |

A gate is passed only by an **explicit statement from the user in the current
session**. Never pass a gate on your own judgement, and never move a folder
back from `3-ready-for-test/` to `2-build/` on test feedback alone — the
developer instructs that.

### Writing quality

The `humanizer` skill runs are mandatory where the phase skills demand them —
concept self-review before an offer leaves (`feature-concept`), user-scope
sync after a drift or fix (`feature-verify`). Wireframes, diagrams, commands
and quoted (pinned) strings stay byte-for-byte in every such run. The only
waiver is an explicit instruction in the current session by the user or
developer; a waived run is recorded on the document's *History* line
(`- 2026-11-25 — humanizer pass waived by <who>`) so no document quietly
ships unchecked.

## Tracks

Propose a track during design; the developer confirms it in chat.

- **Full** — new features, integrations, and any change to client-visible
  behaviour, database schema, or permissions.
- **Lite** — fixes and scripts with no client-visible behaviour change and no
  schema change. Uses only the `lite`/`all` sections of the templates.

Whenever the interface flow is affected, the `interface-design` skill applies
on both tracks.

## Folder structure

```
doc/spec/
├── 0-concept/                        not committed by default, the PM decides
│   └── <feature-name>/
│       └── <feature-name>_user-scope.md
├── 1-design/
│   └── <feature-name>/
│       ├── <feature-name>_user-scope.md
│       └── technical/
│           └── <feature-name>_technical-scope.md
├── 2-build/ … 5-released/YYYY-MM-DD/
```

- The feature folder is named after the feature, lowercase kebab-case, and
  **never renamed**; it moves with `git mv` so history follows the feature —
  except graduation out of `0-concept/`, whose files are normally untracked
  (see below).
- **User scope** documents sit at the **folder root** together with the other
  PM-facing artifacts (test guide and its PDF). **Technical scope** documents
  and developer-owned artifacts (reference images, OpenAPI contracts) live in
  `technical/`. Everything in the folder moves as one unit.
- Concepts normally sit in `doc/spec/0-concept/` uncommitted, so many
  concepts can hang there side by side at different states of maturity
  without polluting the repository. The stage folder itself **is** committed
  via its `.gitkeep`, like every other stage directory. Never delete, rename
  or tidy another concept — only the user retires them.
- A concept is **not committed by default**; the PM may choose to commit one.
  Unless committed, its files enter git at graduation, on the feature branch
  from design onward.
- Screenshots (test guides, references) are captured with the tooling in
  `doc/helper/`, embed into the generated PDF, and are **never committed**.
- Templates: the `feature-concept` skill's `templates/` directory.

## File naming

Every file that can leave the repository carries the feature in its name:

```
<feature-name>_<document>.md
```

- `<document>` is one of `user-scope`, `technical-scope`, `test-guide`,
  `release-notes`, `kb-article`, `email-announcement`, `ui-copy`, `faq`;
  owned artifacts use the same prefix (`<feature-name>_reference-map.png`).
- Underscores separate the two parts; dashes only inside a part.
- Example: `ticket-transfer_user-scope.md` at the folder root,
  `technical/ticket-transfer_technical-scope.md` inside `technical/`.

## Header block

Every scope document (concept user scope, user scope, technical scope) opens
with this block, directly under the title:

```
| | |
|---|---|
| Feature | <feature title> (`<feature-name>`) |
| Document | Concept (offer) / User scope / Technical scope |
| Phase | <phase> · YYYY-MM-DD |
| Last updated | YYYY-MM-DD |
```

Update *Last updated* whenever you change the document. A concept document
adds one line after *Feature*: `| Client | <requesting client> |`. This block
is the status line — `doc/spec/HOWTO.md`'s older "Status:" prose line is
retired.

## Two documents, two audiences

- **User scope** — for clients and the single source for **all**
  client-facing content: release notes and knowledge base articles are
  written from it, never from the technical scope. Describes behaviour, never
  storage: no table or column names, file paths, or internal IDs. It is born
  in the concept phase as the scope the client accepts with the offer, and it
  is **kept up to date whenever the build drifts** — human-readable language
  only. Written in the project's authoring language (English by default);
  translated in-product strings flow through the project's usual translation
  channels.
- **Technical scope** — for developers and agents, under `technical/`.
  Everything needed to build without redoing the investigation, including the
  mapping of every UI field to its storage. The "Never expose" list in
  `doc/project/release-note-configuration.md` is why the split exists: our
  own commercial model and internal mechanics must never reach client-facing
  text.

## Phase transition procedure

Use exactly this whenever a feature moves to the next phase:

1. Confirm the gate for the current phase is met (see the table above).
2. Graduating a concept: if its files are untracked (the default), they have
   no history — `mv doc/spec/0-concept/<feature-name> doc/spec/1-design/` and
   `git add` it there; `git mv` fails on untracked files. If the PM committed
   the concept, use `git mv`. Graduation runs as one approval on the
   developer's word: create (or continue on) the feature branch, move the
   folder, commit. For every other move, check that the working tree is
   clean, be on the feature branch, and use
   `git mv doc/spec/<from>/<feature-name> doc/spec/<to>/`.
3. In every scope file that exists: set *Phase* to `<new phase> · <today>`
   and update *Last updated*.
4. Append a line to *History* in the technical scope (the user scope while it
   is still a concept): `- <today> — moved to <phase>`.
5. Commit on the feature branch, message per the `AGENTS.md` ticket-prefix
   convention: `<T>#<id>: <feature-name> — <phase>` (prefix follows the
   branch type). Push and merge remain separate, explicit developer
   decisions unless `AGENTS.md` pre-authorises lifecycle commits on the
   feature branch. Always name the branch when pushing
   (`git push origin <feature-branch>`).

## Branch naming

`<bug|support|feature>/<ticket-number>/<feature-name>` off `development` —
same slug as the feature folder. Ticket type and number come from the
developer at approval; never infer either. Commit prefixes follow the branch
type (`F#`, `B#`, `S#`) per `AGENTS.md`.

## Locating a feature

Find a feature by its folder name across all six phase directories,
`0-concept/` included, and `4-implemented/hotfix/`. If it is not in the
directory the current skill expects, report where it is and stop.
