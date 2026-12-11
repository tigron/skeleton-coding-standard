---
name: translate
description: Produce high-quality non-authoring-language user-facing content (release notes, knowledge base articles, announcements) with the English-first two-pass method from opencode-translate. Use whenever text in any non-English (or non-authoring) language must be written for end users, or when user-facing output quality in such a language is questioned.
---

# Translate

LLMs write measurably worse in non-English: identical tasks that score 5/5 in
English drop to 0–1/5 in other languages (LILT 2025; Anthropic's own
multilingual numbers). The `opencode-translate` plugin works around this by
letting the user speak their language while the model always hears English.
This skill applies the same principle to *deliverables*: never compose
user-facing non-English text directly from the source material. Draft in
English, then translate in a separate, verifiable pass.

## The two-pass method

### Pass 1 — English master draft

Write the complete content in English first: facts, benefits, structure,
links, placeholders. This is the model's strongest language; use it where the
thinking happens. The English master is a working artifact — keep it next to
the final file (e.g. `2026-11-24.en.md`) so every translated sentence has a
traceable source.

### Pass 2 — Dedicated translation pass

Translate the full English master into the target language in one deliberate
pass, top to bottom. Translate the text; do not rewrite it from memory. Keep
the original order and layout; never merge, reorder or drop paragraphs.

### Verification (after every translation pass)

Content drops are the known failure mode. Check mechanically, not by eye:

- Every URL, link, e-mail address and file path from the master appears in the
  translation, byte-identical and in the same order.
- Every number (prices, dates, percentages, ticket IDs) is present and
  unchanged.
- Every inline code span and `[PLACEHOLDER: ...]` marker survived.
- No English sentence from the master remains untranslated in the output.
- Nothing appears in the translation that has no sentence behind it in the
  master — that is invention; remove it.

If a check fails, redo the affected section, do not patch words in by hand.

## Target-language specifics

Configure per project in `doc/project/release-note-configuration.md` (or the
project's equivalent); the principles are fixed, the values are not:

- **Punctuation fingerprints.** Some characters are obvious AI tells in
  certain languages — an em dash in running text of some of them, for
  example. Deliverables must respect the target language's conventions:
  split into shorter sentences, or use a comma, colon or parentheses
  instead. State per language which characters must not appear at all in the
  delivered file.
- **Regional variant and address form.** Pick the right regional variant per
  target language and a consistent form of address (informal/formal), both
  configured per project.
- **Match product terminology exactly** — settings and feature names as they
  appear in the product (check the article or the admin UI); never paraphrase
  a label into a near-synonym.
- **White-labelled providers stay invisible; named providers that are
  customer-facing features keep their brand.**
- **No anglicisms where a common word in the target language exists** — unless
  the anglicism is established usage. Read-the-sentence-aloud test: would a
  native end user write this themselves?
- **Keep the house style** of existing release notes and knowledge base
  articles: benefit first, mechanics second, one to three sentences per item.

## What this skill is not

It is not the plugin: it does not intercept chat messages. The bilingual
conversation experience is `opencode-translate` itself
(`bun add -g opencode-translate`, configure `lang: "<target language>"` in
`~/.config/opencode/opencode.jsonc`). This skill governs the quality of the
files this agent delivers.
