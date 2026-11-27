<!--
TEMPLATE: concept (offer) scope. Audience: the client, with the quote.
Save as: doc/spec/0-concept/<feature-name>/<feature-name>_user-scope.md
(see "File naming" in the feature-lifecycle skill).
Rules:
- Written in the project's authoring language. The client reads this document together with the offer.
- Describe behaviour, never storage: no table/column names, file paths, routes, internal IDs.
- Text only: ASCII wireframes and Mermaid diagrams, per the interface-design skill.
- Every user-visible string goes in Pinned wording verbatim and appears in the
  wireframes with exactly that wording. An unpinned string is a question, not a choice.
- The What it takes section is client-facing. The user sets the numbers, never the agent.
- If a section does not apply, write "Not applicable — <reason>". Never fill with filler.
- Run the humanizer skill over the finished document. Remove all guidance comments when filling in.
- Concepts are not committed by default; the PM may commit one if they want to.
-->

# <Feature title> — Concept

| | |
|---|---|
| Feature | <feature title> (`<feature-name>`) |
| Client | <requesting client / organisation> |
| Document | Concept (offer) |
| Phase | concept · YYYY-MM-DD |
| Last updated | YYYY-MM-DD |

## Why now

<!-- Intake note, kept for us: what the client asked for, in their words, who
asked, when, and why. A few sentences; quoted request where available. -->

## What you get

<!-- The overview the client reads first: what the feature is, where it lives
(admin panel / public environment / client portal), which problem it solves for
them. 3–6 sentences, their language, no jargon. -->

## Who uses it

<!-- Roles involved and what each can do. What a role cannot do is stated
here, never left as a dead end in the flow. Must match the permission matrix
the technical scope will carry in design. -->

## How it works

<!-- Required whenever the interface flow is affected. Follow the
interface-design skill exactly: Mermaid flowchart of every screen, decision and
exit (success, cancel, error), marking changed or new screens. For changes to
existing screens: current wireframe first, then new one, so the client sees
what changes. One wireframe per relevant state (default, empty, loading,
validation error, no permission, large data). Numbered annotations underneath:
behaviour, default value, what happens on click. Realistic content, never
"Field 1". -->

### Flow

```mermaid
flowchart TD
  A[Screen] --> B{Decision}
```

### Screens

#### W1 — <screen name>

Same pattern as: <existing product screen, by the name clients know it>

```
(wireframe, max 80 chars wide)
```

1. <annotation>

## Step by step

<!-- The user journey per primary role, referring to the wireframe IDs: what
they do, what they see, what feedback they get. This is the paragraph the
client should be able to walk through and nod at. -->

## Fields and settings

<!-- One row per field or setting the client will meet. The Exact label and
Help text columns are binding: copy them from Pinned wording. -->

| Exact label | Type | Required | What it does | Help text (pinned) | Validation / limits |
|---|---|---|---|---|---|

## Pinned wording

<!-- The heart of the offer. Every string the client will ever read, written
out word for word. Tooltips and setting text state what the option does, what
happens when it is off, and who it affects; a tooltip that only restates the
label is cut. Buttons start with a verb and name the result ("Send invoice",
not "OK"). Translations follow the project's translation workflow after
build; pin the authoring-language strings now. -->

| Where | Exact text | Notes |
|---|---|---|
| <screen / email / popup> | "<the literal string>" | <when it shows, what it affects> |

## Edge cases and messages

<!-- What the client sees when things go sideways: empty, loading, validation
error, external service down, no permission. Reference the pinned strings; say
what the user can do about it. -->

## Acceptance criteria

<!-- What "done" looks like from the client's seat, Given / When / Then. The
client accepts the offer on these; feature-verify walks them one by one. -->

- **AC1** — Given …, when …, then …

## Not included

<!-- What this offer explicitly does not contain. Expectations left unsaid
become disputes later; be concrete ("no mobile app changes", "reports keep
their current columns"). -->

## What it takes

<!-- Client-facing effort, set together with the user, never invented by the
agent. Days per part, what the price covers, the assumptions the estimate
rests on, and how long the offer stands. -->

| Part | Effort (days) | What it covers |
|---|---|---|

**The estimate assumes:** <list>
**Offer valid until:** <date>

## Open questions

<!-- Must be empty before the offer goes out; every remaining entry is
explicitly deferred by the user with a reason. -->

## Decisions

<!-- One line per question answered in chat: `- <today> — <decision> (asked:
<question>)`. -->

## Grounding

<!-- What was checked so the concept fits today's product: modules, settings
pages and existing scopes read (all spec/ phases, 0-concept/ included), and
what they told us. Keeps design from re-doing it blindly. -->

## PM word review

<!-- Per interface-design: the PM approves the exact wording of every string
before the offer leaves. Record name, date, outcome, and any change requested
and re-approved. -->

| Reviewer | Date | Outcome | Notes |
|---|---|---|---|

## History

<!-- `- <today> — concept started`, then `- <today> — offer sent to <client>`,
`- <today> — offer accepted`, and the graduation line written by the
feature-lifecycle transition procedure. -->
