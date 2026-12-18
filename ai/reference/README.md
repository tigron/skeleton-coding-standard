# Design reference — seedable implementation

The reference implementation of the coding standard's design contract
(*Designing interfaces with AI*): a real, runnable codebase agents copy from,
as the plan's principle says — *consistency by copying a curated reference,
not by inventing from prose rules*.

**Status: candidate, not brand.** The admin baseline is codified for
approval; the three public directions are *proposals a named human must pick
between* (`house-style` skill, step 3). Starting a project from this folder
is allowed; shipping it unapproved is not.

## What's here

```
reference/
├── README.md                 this file
├── DESIGN.template.md        copy → project's DESIGN.md, fill with decisions
└── design/
    ├── tokens.css            admin baseline: one token system as custom
    │                         properties (light + dark). The only place
    │                         values exist.
    ├── overrides.css         Tabler override layer — load order is fixed:
    │                         tabler.min.css → tokens.css → overrides.css
    ├── fonts.css             @font-face for the self-hosted faces
    ├── fonts/                woff2 files (SIL OFL 1.1, see LICENSES.txt)
    ├── icons/                Tabler Icons 3.56.0 outline set (subset in use)
    ├── tabler/               pinned Tabler 1.8.2 (VERSION.txt) — never edit
    └── showcase/
        ├── admin/            list + detail + settings + auth, built from
        │                     Tabler + the override layer
        ├── public/           three direction candidates (a/b/c), same real
        │                     content, three visual worlds
        └── patterns.html     the pattern book: every token, component and
        patterns.css          state on one page — the approval artifact
```

## How a project uses it

1. Copy `design/` → project's `design/`; copy `DESIGN.template.md` →
   `DESIGN.md`.
2. Run the `house-style` skill's brief questionnaire (the answers may
   override anything here — the brief wins).
3. For **admin/tools**: adopt or adjust the baseline; every adjustment is a
   decision recorded in `DESIGN.md` with its reason.
4. For **public pages**: the human picks direction A, B or C (or rejects
   all three with reasons → new candidates). The winner is rewritten as the
   project's `tokens.css` + `public.css`; the losers move to `DESIGN.md`'s
   rejected list so nobody re-pitches them.
5. Open `design/showcase/patterns.html` (the pattern book — start here) and
   the showcase pages, run the `design-review` loop, approve visually —
   only then does anything here become the reference agents copy. Every
   later component must earn its place on the pattern-book page.

## The faces in this baseline, and why

| Face | Role | Notes |
|---|---|---|
| Archivo | admin identity/UI | grotesque with tight fit; tabular-friendly; not on the detector's overused list |
| IBM Plex Mono | numerals, code, timestamps | pairs with all directions |
| Newsreader + Karla | direction A "Ledger" | display serif without the cream-serif-terracotta cluster feel |
| Bricolage Grotesque | direction B "Harbour" | one family, sized hard — signage register |
| Sora + IBM Plex Sans | direction C "Deck Plan" | engineering-drawing register |

Deliberately absent (detector's overused list + tell list): Inter, Roboto,
Open Sans, Poppins, Fraunces, Geist, Plus Jakarta Sans, Space Grotesk.

## Rules (recap — the contract governs)

* Framework files are never edited; the override layer changes them.
* Versions are pinned; upgrading Tabler or a font is a visual change with
  screenshots.
* New components enter through the `ui-components` intake and land in the
  showcase before any screen uses them.
* Every value lives in a token file; a hex code outside one is a review
  failure.
