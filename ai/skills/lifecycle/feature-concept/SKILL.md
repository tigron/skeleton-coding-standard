---
name: feature-concept
description: CONCEPT phase of the feature lifecycle. Turns a raw idea or client feature request into the functional user scope that goes to the client with the offer: flow, wireframes, every user-facing string pinned word for word, client-facing effort. No code changes, no branch, not committed by default (the PM may commit a concept if they want to). Use when the user brings a new idea or a client feature request that should be scoped and quoted, or to continue a concept waiting in doc/spec/0-concept/.
---

# Feature concept

Load `feature-lifecycle` first. Follow `AGENTS.md`: the question protocol and
hard boundaries are mandatory. Load `interface-design` as soon as you establish
that the interface flow is affected (almost always: the client must see how the
feature takes shape).

The concept is what the client receives with the offer. Its only job: the
client knows exactly how the requested feature will work and what it will cost,
and approves the words they will read in the tool. Nothing here is built,
committed or branched by default — only the stage folder and its `.gitkeep`
live in git; the PM may commit a concept explicitly when they want to.

**Input:** `<feature-name> [client] [description or request]`. Normalise the
feature name to lowercase with dashes. If the requesting client is unknown,
ask: the header carries it and the offer is written for their eyes.

**Resuming:** if `doc/spec/0-concept/<feature-name>/` exists, do not start
over. Read it, report where it stands (draft, offer sent, waiting on open
questions), and continue at the first incomplete step. If the folder already
lives in `doc/spec/1-design/` or later, report it and stop: it has graduated.

## Steps

1. **Intake.** Record the request as the client asked it, plus who asks and
   why, in the *Why now* section. If the description is too
   thin to scope, ask the intent questions first: which problem, for whom,
   where in the product, what "done" looks like.

2. **Ground it.** Keep the investigation light; the full impact map is the
   design phase's job. Before asking questions, check that the idea fits how
   the product works today:
   - skim the relevant modules, templates and settings pages to know what
     exists (routes, labels, patterns the client already knows);
   - search all six `doc/spec/` phase directories, `0-concept/` included, for
     scopes that touch the same area; the concept must not contradict a
     shipped feature or another live concept;
   - note what you checked and what you found in the *Grounding* note at the
     bottom of the document.

3. **Ask.** Run question rounds until every functional decision is answered or
   explicitly deferred by the user. The client reads the answers, so cover:
   - which roles use it and what each can do;
   - every screen, step, field, setting, button and link the feature adds or
     changes, including empty, loading and error states;
   - edge cases the client will hit (limits, permissions, offline/external
     failures) and what they see when they do;
   - what is explicitly not in this offer;
   - whether the interface flow is affected (it almost always is, wireframes
     then follow the `interface-design` skill: Mermaid flow, ASCII wireframes
     with realistic content, numbered annotations, pattern reference per
     screen).
   Every answer goes into *Decisions* at the bottom of the document.

4. **Write the concept scope.**
   - Create `doc/spec/0-concept/<feature-name>/`.
   - Copy `templates/TEMPLATE_concept.md` from this skill's directory
     (the `templates/` folder beside this `SKILL.md`), renamed to
     `<feature-name>_user-scope.md`.
   - Fill the header block (Document `Concept (offer)`, Phase
     `concept · <today>`, Client, Last updated) and the first *History* line:
     `- <today> — concept started`.
   - Fill only the sections that apply; write "Not applicable — <reason>",
     never filler, and delete all guidance comments.

5. **Pin every word.** The customer reads the words, not the layout. Every
   user-visible string the feature introduces or changes goes into the
   *Pinned wording* table verbatim and appears in the wireframes in exactly
   that wording: labels, setting names, setting help text, tooltips, button
   captions, validation and error messages, confirmations, empty and loading
   states, email and notification subjects and bodies. Each entry states what
   the option does, what happens when it is off, and who it affects. An
   unpinned string is a question, not a choice: ask the user or the PM, never
   improvise, never write "some text here" or a paraphrase.

6. **Set the effort with the user.** Fill *What it takes* together with the
   user in chat: the effort in days per part (the client's estimate, not an
   internal burn-down), what the price covers, the assumptions it rests on,
   and how long the offer stands. Propose numbers from the grounding pass;
   the user sets them. Never send a document whose estimate the user has not
   confirmed.

7. **Self-review.** Fix anything that fails:
   - A first-time user reads the document top to bottom and knows
     exactly what they will get, what it does, and what it costs.
   - Every string in the wireframes appears in *Pinned wording* with the same
     wording, and vice versa; no string is a placeholder.
   - No storage talk: no table or column names, file paths, routes, or
     internal IDs (that belongs to the technical scope in design).
   - Labels use the client's own terminology (their role names, their words
     for their objects); no developer shorthand. Buttons start with a verb and
     name the result.
   - Every role in *Who uses it* appears in the flow; what a role cannot do
     is stated, not left as a dead end.
   - *Not included* is explicit; no expectation was left unsaid.
   - Every acceptance criterion is testable by the client in Given / When /
     Then form.
   - *Open questions* is empty or every entry is explicitly deferred with a
     reason.
   - Run the `humanizer` skill over the document; the client must not read a
     single AI tell. Keep wireframes, diagrams, commands and quoted strings
     byte-for-byte intact.

8. **PM word review, then stop.** Before the offer goes to any client: ask
   who acts as PM for this concept and whether they are in this session (per
   `interface-design`). Present the *Pinned wording* table and the wireframes;
   the PM approves words, not intentions. Record reviewer, date and outcome
   in the PM review note at the bottom of the document. If the PM is not
   available, finish everything else and report that the concept waits for
   the PM word review.
   Commit nothing on your own initiative (concepts are not committed by
   default). Report the file location, open questions, and end with:
   `When the client accepts the offer, ask the developer to confirm the approval — feature-lifecycle then graduates the folder onto its branch.`

## Rules

- **Never commit or stage anything under `doc/spec/0-concept/` on your own
  initiative** — the folder's own `.gitkeep` excepted. The PM decides whether
  a concept is committed; never do it for them.
- No code changes, no branch, no ticket ID needed. A concept may sit for
  months.
- Many concepts hang in the folder at once, in different states. Never
  delete, rename or tidy another concept; only the user retires them.
- Once the offer is sent, add the *History* line `- <today> — offer sent to
  <client>`. The gate to design is the client's acceptance stated by the user
  in chat **plus the developer's approval confirmation** (ticket type and
  number); `feature-lifecycle` then graduates the folder to `1-design/` and
  makes the first commit on the feature branch.
- After graduation the document is the sold contract: behaviour or wording
  changes need the client's knowledge. It also stays the source for every
  client-facing text — release notes and KB articles quote it, never the
  technical scope.
