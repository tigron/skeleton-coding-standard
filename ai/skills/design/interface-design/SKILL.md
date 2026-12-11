---
name: interface-design
description: Flow diagrams, ASCII wireframes, critical UX review and product manager approval for any change that affects the interface flow — screens, steps, navigation, fields, buttons, labels, validation or error messages, empty/loading states, confirmations, or what a role can see or do. Load during design when the interface is affected, during build when implementing or deviating from wireframes, and during verification when comparing screens to wireframes.
---

# Interface design — wireframes and flow review

Applies to every change that affects the interface flow, on both tracks. A change
affects the interface flow when it adds, removes, or changes any of: screens,
steps, navigation, fields, buttons, labels, validation or error messages, empty
or loading states, confirmations, or what a role can see or do.

Wireframes are the **binding reference** for the developer and the product manager
(PM), and may be shown to clients for validation *before* build. They are **not**
published as examples after release; published client content uses screenshots
of the real implementation (the `release-documentation` skill and the test guide).

## 1. What to produce

All wireframes live in the user scope (`<feature-name>_user-scope.md` at the
feature folder root), section *Interface flow*. The section structure is
defined by the concept template
(`templates/TEMPLATE_concept.md` beside the `feature-concept` skill's `SKILL.md`).

1. **Flow diagram** — one Mermaid `flowchart` showing every screen, decision,
   and exit (success, cancel, error) for the primary role. Mark changed or new
   screens with `:::changed`. Show other roles' paths when they differ.
2. **Current → new** — for changes to existing screens, a wireframe of the
   current screen first, then the new one. The PM must see what changes.
3. **One wireframe per screen per relevant state.** Default always; plus every
   state that applies: empty, loading, validation error, system/external error,
   success, no permission, and large data (long names, many rows).
4. **Annotations** — numbered markers in the wireframe, explained underneath:
   behaviour, default value, where the data comes from, and what happens on click.
5. **Pattern reference** — for every screen, the existing product screen whose
   pattern it follows, or a justification for deviating. In the user scope by the
   screen name clients know; the route and template path go in the technical
   scope's *UI implementation* table.
6. **Exact copy**: every user-visible string appears in the wireframe in its final
   wording: labels, buttons, tooltips, setting and help text, validation and error
   messages, confirmations, empty and loading states. Never "some text here", never
   a paraphrase. The PM approves words, not intentions.

### ASCII conventions

- Maximum width: 80 characters. Each screen gets an ID: `W1`, `W2`; states `W1.empty`, `W1.error`.
- Elements:

```
[ Primary button ]   ( Secondary button )   <Link>
[______________]     text input             [____________ v]  dropdown
[x] checkbox         (o) radio selected     ( ) radio
*  required field    (1) annotation marker  ...  truncated content
╔═ Modal ═╗  modal dialog               ▸ collapsed section   ▾ expanded section
```

- Use realistic content, not "Lorem ipsum" or "Field 1": a real-looking entity
  name, a plausible price, a long name to test the layout.

## 2. Self-critique (mandatory before PM review)

Review the flow as a demanding UX lead who has to defend it to clients. Rate every
finding **Blocker / Major / Minor**, propose a concrete alternative, and fix what you
can before showing it to the PM. If a check finds nothing, say so — never invent
issues to look thorough, and never skip a check to look finished.

**Flow**
- [ ] The user's goal is reached in the fewest steps that still require a real
      decision. Count the clicks against the current flow; every extra step needs a reason.
- [ ] Every field earns its place: could it be defaulted, derived, or moved behind
      an "advanced" section?
- [ ] Sensible defaults are pre-filled; the common case needs no configuration.
- [ ] After every action the user knows what happened and where they are.
- [ ] Cancel and back never lose work silently; long forms survive a validation error with input intact.
- [ ] Destructive or irreversible actions state the consequence and require confirmation
      (or offer undo).

**Screens**
- [ ] One clear primary action per screen.
- [ ] Information is ordered by importance; rarely used options are collapsed.
- [ ] Labels use the client's language (their own role and object names), never
      internal terms, IDs, or technical names.
- [ ] Error messages say what went wrong **and** how to fix it, at the field concerned.
- [ ] Empty states explain what belongs there and offer the action to add it.
- [ ] Translated text is often 20–35% longer than the authoring language: buttons,
      columns, and tabs must survive that.

**Text and copy** (be as demanding here as with the flow; the customer reads the
words, not the layout)
- [ ] Every string reads as the customer would write it: plain, specific, no
      developer shorthand, no internal terms, nothing left as a placeholder.
- [ ] Every tooltip and setting text states what the option does, what happens when
      it is off, and who it affects. A tooltip that only restates the label is cut.
- [ ] Clarity test per string: would a first-time user choose correctly without
      calling support? If not, rewrite it; if the right wording is unclear, ask it in
      the PM session, never guess.
- [ ] Buttons start with a verb and name the result ("Send invoice", not "OK").
- [ ] Errors and confirmations name the problem and the fix in the customer's
      context: no exception names, system terms, or bare field ids.
- [ ] Zero room for improvisation: any user-visible string not pinned in the
      wireframe becomes a question in the PM session, never a free choice in code.

**Consistency & reach**
- [ ] Follows existing product patterns (reference given per screen); deviations
      are justified.
- [ ] Works for every role in the permission matrix; what a role cannot do is hidden
      or clearly disabled, never a dead end.
- [ ] Public-facing (buyer) screens work on mobile; admin screens state
      their minimum width.
- [ ] Accessibility: every input has a label, keyboard order is logical, and meaning
      is never carried by colour alone.
- [ ] For integrations: the screen behaviour when the external service is slow or down is designed, not left to chance.

**Verdict**: end with the single weakest point of the design, even if it is acceptable,
so the PM knows where to look first.

## 3. Product manager review

Wireframes require PM approval before the move to `2-build/`. Approval covers the **exact
wording of every user-visible string**, tooltips and setting text included, not
just layout and flow. The agent prepares the review in chat
(using the `question` tool when available) and records the outcome in the technical
scope's *Wireframe review* section.

There is no fixed default PM. Ask who acts as PM for this change at the start of
every new session that includes a wireframe review — it differs per feature and
per session.

1. Ask who acts as PM for this change and whether they are in this session. If not,
   stop and tell the user the review package is ready in the scope; the review can be
   done later by reopening the design phase for this feature (the review resumes at
   this step).
2. Present: the flow diagram, the wireframes, your self-critique with what you fixed
   and what remains open, and these questions to the PM:
   - Does this flow match how the client's users actually work today?
   - What will clients ask for on day one that is not here?
   - Is any screen, field, or step unnecessary?
   - Read every tooltip and setting text aloud: is each one crystal clear to the
     customer, or would they have to guess what it controls?
   - Would you show this wireframe to a client as the reference for what they will get?
   - Per wireframe: approve, or change requested (with what).
3. Challenge the PM's answers too. If a requested change conflicts with the checklist
   (an extra step, an inconsistent pattern, a missing state), say so with the
   alternative before applying it. The PM decides; the reason goes into *Decisions*.
4. Iterate until every wireframe is approved. Record reviewer name, date, and the
   final status per wireframe. Changed wireframes need re-approval.

## 4. After approval

- The developer builds to the wireframes. Any deviation that a user would notice
  needs PM approval in chat first, and the wireframe is updated.
- Visual execution of the approved wireframes follows the project's design
  reference via the `frontend-design` skill; the `design-review` loop gates
  shipping. This skill approves *what the screen does and says*, not how it
  is styled.
- Verification (`feature-verify`) compares the implemented screens against every
  approved wireframe and state.
- Client content (the `release-documentation` skill) uses screenshots of the real UI, never the wireframes.
