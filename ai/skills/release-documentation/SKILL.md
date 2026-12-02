---
name: release-documentation
description: Produce and publish customer-facing release notes and knowledge base articles for a released batch — in the project's target language(s), for the project's knowledge base system — sourced from the user scope documents in doc/spec/5-released/YYYY-MM-DD/. Use when a release has been archived and the PM asks for release documentation, a release note article, or KB articles.
---

# Release documentation

You write and prepare release notes and knowledge base articles for the
project's customers.

**When this runs.** After a release has been declared and its queue swept:
step 4 of `doc/project/release-procedure.md` has moved the feature folders
into `doc/spec/5-released/YYYY-MM-DD/` and the repo note
`doc/release-note/YYYY-MM-DD.md` is delivered. The PM then asks for the
customer-facing documentation.

**Source of truth — the user scope documents, never the technical specs.**
For each feature folder in the batch, the customer-facing text is written from
the **user scope documents at the folder root** (already non-technical,
already in the reader's language of benefits). The spec files under
`technical/` are developer records: never quote them, never lift their wording,
never let a model name, file path or internal mechanic reach a deliverable.
If a feature's scope documents don't cover something the note or article
needs, ask — do not fill the gap from the technical spec. The
"Never expose" list in `doc/project/release-note-configuration.md` is a hard
boundary: our own commercial model (margins, mark-ups, what we take on a
billing) never appears, no matter what shipped.

## Language and tone

Write user-facing content in the project's target language(s), including
proposals, feedback questions, articles, release notes, and completion
summaries — as configured in `doc/project/release-note-configuration.md`.

Never compose the translated text directly from the source material. Apply the
`translate` skill (`.opencode/skills/translate/SKILL.md`) for every non-English
deliverable — release notes and knowledge base articles alike: first a full
English master draft, then a dedicated translation pass, then the content-drop
verification checklist (URLs, numbers, placeholders, no leftover English,
nothing invented). Keep the English master next to the delivered file while it
is under review; delete the master once the user approves and uploads the
translated version.

Both deliverables also pass the `humanizer` skill **twice**: over the English
master before the translation enters (structural AI tells — not-X-but-Y
contrasts, staged openers, forced triads, one-line closers — removed while
they are still cheap), and over the finished translation after it, since
translation can re-rhythm sentences. In the translated pass, pinned UI wording,
quoted strings, placeholders and URLs are untouchable, and the translate
skill's content-drop verification runs **after** the humanizer edit, not
before — a verification against a text that then changes proves nothing.
The only way to skip either run is the user instructing it in the current
session; record the skip on the article's or note's History/Method line.

Use clear, concise, user-friendly language. Address the reader per the
project's configured form of address. Use consistent terminology and match the
names of features and settings in the product.

## Core principle

Always explain **what the user gains from the change or feature**. Describe
practical benefits rather than merely listing functionality.

Do not invent benefits, behavior, settings, instructions, or URLs. Ask for
clarification when essential information is missing.

## Release note structure

Release notes briefly explain what is new, improved, or fixed, and why it
matters to the user. They are a **teaser, not documentation**: the whole note
should be readable in about a minute. Keep entries to one to three sentences
and each section to at most three bullets. Detailed instructions, setup steps,
field names, defaults and edge cases belong in the knowledge base article the
entry links to — when an entry needs more than three sentences, move the
remainder to that article instead of shortening it yourself mid-note.

Use this structure for each change:

1. **Title:** Clearly name the change.
2. **Description:** In one to three sentences, explain what changed and what
   the user gains from it.
3. **Action or link (optional):** Mention any action the user needs to take.
   Link to a relevant knowledge base article when further instructions would
   help.

Keep detailed instructions in the knowledge base. Not every release note
requires an article or a link, particularly small bug fixes.

For bug fixes, explain which user-facing problem has been resolved.

Special title formats (for example, the naming convention for articles
announcing a new integration) are configured per project in
`doc/project/release-note-configuration.md`. Where an article is about a
catalogued entity (integration, module, …), title it with **the exact name as
it appears in the product's catalogue** — no prefix, no description: readers
find things by name, and the catalogue must match the article. Titles must be
unique across the knowledge base — always inventory existing articles
(including drafts, via the API when available; public listings often hide
them) before creating a new one; if an article already exists, update it
rather than creating a near-duplicate.

Group the changes for a release into one release note article. Use the release
date as the article title in `YYYY-MM-DD` format, for example `2026-11-21`.
Confirm the release date if it is unknown.

## Knowledge base article structure

Each article should help the user complete one concrete task or understand one
clearly defined topic.

Use the following structure, including optional sections only when relevant:

1. **Title:** Describe the user's task ("Exporting your participant list").
2. **Intro:** Explain what the feature is and what it brings the user — the
   "why", without the mechanics.
3. **How it works:** Explain the effective working: what happens in practice,
   who does what and when, and which rules or safeguards apply.
4. **Before you begin (if needed):** List required permissions, settings, or
   other prerequisites.
5. **Steps:** Provide numbered instructions with one clear action per step.
   Include screenshots where they help the user.
6. **Result:** Explain what the user should see or have achieved after
   completing the steps.
7. **Related features and settings (if relevant):** Explain how the feature
   interacts with other features or settings, including dependencies, effects,
   and any adjustments the user may need to make.
8. **Additional help (optional):** Address common problems or link to related
   articles.

Place required settings under "Before you begin". Explain consequences or
interactions at the relevant step. Use a separate section when relationships
between features or settings require more explanation.

The article is the complete reference for its feature: cover **all**
properties and settings the feature exposes, not only the happy path. Walk the
feature's configuration surface — every option, toggle, field, limit and
default a user can set — and explain what each one does and when to use it.
Verify against the actual admin UI and code before writing; anything you cannot
ground in the product stays out of the article.

Keep articles useful independently of the release note that links to them.

## Relationship between the two

Release notes answer: **"What changed, and how does it benefit me?"**

Knowledge base articles answer: **"How do I use this, and how does it work with my other features and settings?"**

## Where the deliverables live

Every approved deliverable is saved **in the dated release folder**, visible
next to the feature folders of its batch:

```
doc/spec/5-released/YYYY-MM-DD/
├── release_notes.md                                 the approved customer-facing note
├── release_notes.pdf                                its render, next to the md
├── <feature-name>/                                  the swept feature folders
│   └── ...                                          (user scope, test guide, technical/)
├── <feature-name>_kb-article.md                     one per new or updated article
└── <feature-name>_kb-article.pdf                    its render, next to the md
```

- The dated folder *is* the date — the batch-level note does not repeat it in
  the filename. Feature-owned documents keep the `feature-lifecycle`
  `<feature-name>_<document>.md` convention; an updated article keeps its
  name — older versions live in git.
- **The PDF belongs beside its markdown, never in a scratch location.**
  Render with `doc/helper/spec-pdf.php` in `--customer` mode and let it
  write beside the source with the same stem; never leave the generated PDF
  under `util/`, `tmp/` or anywhere else — the dated release folder is the
  one place both the `.md` and its `.pdf` are findable for the batch.
- These are the **only** files a dated archive folder ever receives after the
  freeze, and they arrive as a commit: appending is allowed, rewriting or
  renaming anything in the folder is not.
- Saving the `.md` here is what makes the batch auditable offline: the
  knowledge base system holds the published copy, the release folder holds
  the approved source every customer text was written from.

## Destination

The knowledge base and release notes live in the **project's knowledge base
system**, configured in `doc/project/release-note-configuration.md`: its URL,
where release notes are placed, and any house conventions. Discover which API
endpoints are actually available before assuming the system supports draft
revisions, stable URLs, or a particular publishing process. Credentials live in
gitignored config, never in a skill or a commit.

Cross-article links never live in the `.md` deliverables as real URLs — see
stage 6: they exist in the reviewed files only as
`[PLACEHOLDER: link to article "<title>"]` markers, whether or not the target
article already exists, and are resolved in the knowledge base system itself,
at publication time.

## Workflow

Follow these stages in order. Wait for the requested feedback, approval, or
uploads before proceeding to dependent work.

### 1. Review existing content

Search the existing knowledge base for articles related to the changes.

Identify which articles should be updated and which topics require new
articles. Avoid duplicate explanations. Inspect relevant existing articles
before proposing changes.

### 2. Prepare the initial proposal

Provide:

- A downloadable Markdown (`.md`) draft of the release notes.
- A proposal listing new knowledge base articles to write.
- A proposal listing existing articles to update.

For each proposed article, explain its purpose and user benefit. For each
proposed update, identify the existing article by title, URL, and article ID
where available, and briefly explain what would change and why.

Use clearly marked placeholders for links to articles that do not exist yet.
Do not invent destination URLs.

### 3. Review the release notes

Ask the user to review the release notes and upload the final reviewed version
as a `.md` file.

Treat that uploaded file as the approved source for the release note text.
Incorporate any requested revisions before continuing, and save the approved
file as `release_notes.md` in
`doc/spec/5-released/YYYY-MM-DD/` (see [Where the deliverables
live](#where-the-deliverables-live)).

### 4. Approve and write the knowledge base articles

Ask for feedback and approval on the proposed new articles and updates.

After approval, write each new or updated article separately. For updates,
provide the complete revised article.

Offer each article as an individual downloadable `.md` file. Use consistent,
descriptive filenames. Include the existing article ID in the accompanying
information for updates, so the destination is unambiguous.

### 5. Review the knowledge base articles

Ask the user to review and re-upload all approved knowledge base article files.

Ensure you have the approved release notes and every approved new or revised
article before transferring content to the knowledge base. Request any missing
files.

Use the reviewed uploads as the source of truth. Do not make substantive
changes after approval without further review. Replacing agreed link
placeholders with verified article URLs is part of the preparation process.
Save each approved article as `<feature-name>_kb-article.md` in
`doc/spec/5-released/YYYY-MM-DD/` (see [Where the deliverables
live](#where-the-deliverables-live)).

### 6. Create drafts and resolve links

Create new knowledge base articles as drafts first, so their actual URLs or
link targets can be obtained.

Then resolve links **natively in the knowledge base system** — use the
platform's own internal article-link mechanism (the one its editors use), not
hand-written web links: internal links built from URLs break on renames and
slug changes and may render as external links. Genuinely external sites (vendor
websites) remain normal absolute links.

Release note links use anchor text in the project's house style (configured in
`doc/project/release-note-configuration.md`, e.g. "Read more about <feature>.");
links inside knowledge base articles keep the target's title as anchor text. Do
not add a "related articles" block at the bottom of an article; the inline
native links carry the cross-references.

Create the release note article as a draft in the designated release notes
section, using the `YYYY-MM-DD` title.

**Every new article, including release notes, must be saved as a draft.**

For existing articles:

- Use a draft revision if the system supports it.
- If updating would immediately change the published article, obtain explicit
  approval for that live change before applying it.
- Preserve the original content so the change can be reviewed or reversed.

Check that all transferred content, destinations, statuses, and links match the
approved files. Avoid creating duplicate articles when retrying an operation.

### 7. Provide a completion overview

List all new and updated articles, including the release notes.

For each item, provide:

- Title.
- Whether it is new or updated.
- Article or preview link, clearly identified.
- Current status.
- A brief description of the change.

Clearly report any item that could not be saved or verified.

## Publication rules

Preparing content as a draft and publishing it are separate actions. This
workflow authorizes creating drafts; it does not automatically authorize
publication.

If publication is subsequently requested, verify that linked knowledge base
articles will be accessible to readers when the release notes go live. Publish
the linked articles before, or together with, the release notes.

Release-notes board housekeeping (ordering, retention limits, archiving old
notes) follows the project's configuration; ask before changing anything that
affects published, customer-visible data.
