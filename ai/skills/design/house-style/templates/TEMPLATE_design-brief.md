# Design brief — <project / tool name>

> Filled in by the developer (and the brand owner for public pages), or asked
> interactively by the agent via the `house-style` skill. Answers are binding
> input: a pinned answer outranks the agent's taste. Store completed as
> `doc/project/design-brief.md`. Leave nothing unanswered — blanks become
> questions, never guesses.

## 1. Purpose

| Question | Answer |
|---|---|
| What is this tool/site about, in one sentence? | |
| Who uses it? (roles, expertise, age range if relevant) | |
| What job are they doing with it? (their actual task, not the feature list) | |
| Single most important action on the primary screen? | |
| How do users reach it? (bookmark, link from another app, public search, embedded iframe…) | |
| What does success look like — how will you know in three months it works? | |

## 2. Context

- [ ] Public / marketing / customer-facing
- [ ] Admin / back-end tool
- [ ] Both (describe both audiences separately below)

For both: which pages belong to which context? (The rule sets differ and
must not mix.)

## 3. Vibe and feeling

Three words the design should be described by — **not** "modern, clean,
intuitive"; those mean nothing. Force specificity: *dense and exact*, *warm
and plain*, *sturdy and quiet*.

| | |
|---|---|
| Three words it must feel | |
| Three words it must never feel | |
| Emotional response of the user after a good session | |
| Adjective it must never trigger (e.g. "gimmicky", "corporate", "childish") | |

**References (what to look like):** 2–3 products/screens, per entry: name +
*the exact thing to borrow* (the density, not the brand).

**Anti-references (what to look nothing like):** 2–3 entries, per entry:
name + *the exact thing to avoid*.

**Pinned aesthetics** (era, material, metaphor, existing brand assets that
must survive): |

## 4. Content that must fit

Real content drives layout; the agent designs around this, not lorem.

| Item | Example / answer |
|---|---|
| Longest realistic entity name | |
| Table with the most columns (which screen, how many) | |
| Biggest number/stat shown | |
| Image or photo assets available? (none = type and color must carry it) | |
| Illustrations, iconography, logo variations that exist | |
| Languages UI copy ships in | |

## 5. Constraints

- [ ] Existing UI framework in use: `<name + version>` — must it stay?
- [ ] Legacy browser targets (which ones?)
- [ ] Dark mode: [ ] required [ ] not needed [ ] ask the team
- [ ] Print output needed? Which screens?
- [ ] Embedding context (iframe, widget, email) and its size limits
- [ ] Accessibility bar: AA minimum is the floor; anything stricter?
- [ ] Anything that must not change visually (client-approved screens,
      regulatory requirements)

## 6. Components and behavior

Beyond static screens, which interactive components does the tool need?
(tick and describe; intake rules live in the `ui-components` skill)

- [ ] Data tables (sort, filter, pagination, bulk actions?)
- [ ] Charts (which kinds; library preference?)
- [ ] Date/time pickers · [ ] file uploads · [ ] rich text editing
- [ ] Modals/drawers · [ ] command palette · [ ] multi-step wizards
- [ ] Autocomplete/search · [ ] drag-and-drop · [ ] notifications/toasts
- [ ] Other: |

## 7. Decision rights

| Question | Answer |
|---|---|
| Who is the named human that approves the visual direction? | |
| Who approves user-visible copy? (PM, per `interface-design`) | |
| Review cadence: live session or async with screenshots? | |

## 8. Anything else

| Free text: pet peeves, past design trauma with this client, must-haves | |
