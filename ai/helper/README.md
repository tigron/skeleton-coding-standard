# `doc/helper/` — reusable workflow helpers

Small, reusable scripts that make the documentation workflow itself easier.
Per `doc/README.md`, everything here is versioned, worth keeping and worth
re-running; throwaway scratch scripts do **not** belong here — they go to `tmp/`
(agent and tool scratch) or `util/tmp/` (CLI output).

## spec-pdf.php — markdown spec to PDF

Renders a markdown spec under `doc/spec/…` as a white A4 PDF: the configured
typeface (`PDF_FONT_FAMILY`, default Nunito Sans — the face the platform's
PDF templates use), the
project's brand mark top left of every page, a cover page with the spec name and the
date, and a footer page counter — the contract is documented in
[`doc/project/spec-pdf-generation.md`](../project/spec-pdf-generation.md).

**Two audiences, two outputs.**

```
# internal review: the whole spec, scratch output, never committed
php doc/helper/spec-pdf.php doc/spec/2-build/<spec>.md [output.pdf]
   -> tmp/spec-pdf/<slug>_<Ymd>.pdf

# customer deliverable: a manual is its own file, guarded, and committed beside it
php doc/helper/spec-pdf.php doc/manual/customer/<manual>.md [output.pdf] --customer
   -> doc/manual/customer/<manual>.pdf
```

- Argument 1 (required): the markdown file to render — a spec, or in `--customer`
  mode a manual under `doc/manual/customer/`.
- `--customer`: the file **is** the customer document; there is no section to
  extract. The cover changes (the configured brand kicker, e.g. `PROJECT GUIDE` /
  `Issued <date>`, and the internal
  `.md` filename is suppressed), the footer carries the document's own title, and
  the PDF is written beside the markdown with the same stem. **Only the PDF is
  kept** — the markdown is the working file and is removed once the page is
  signed off, so fix it while the source is still in hand (`doc/README.md` rule 5
  carve-out).
- Argument 2 (optional): output path, overriding the default for either mode.
- A title copied from a spec loses its document-type suffix — "… — Technical
  scope" is never what a customer reads in the cover, footer or filename.
- `SPEC_PDF_DEBUG=1` also writes the intermediate HTML next to the PDF, which is
  the first thing to look at when the layout is wrong.

**`--customer` fails closed; it does not redact.** The run aborts with exit 2,
listing the offending lines, when the manual contains file paths, class or method
names, property access, variables, code spans or fences, migration timestamps,
secret-shaped tokens, or a term on the never-expose list. The author rewrites the
prose; nothing is silently stripped, because a client document that *looks* clean
is the failure mode that reaches the customer. Verified against a clean fixture
(2 pages, no `## Requirements` content in the PDF) and a deliberately leaky one
(refused, two lines named).

Ticket references such as `F#42682` are allowed in client output — release notes
carry them too, for support traceability.

- **A person signs off the client PDF before it is committed.** `--customer`
  output goes to `doc/manual/customer/` and leaves the building: a named reviewer
  reads the rendered PDF, and the review is recorded in the commit message.
  Automated checks catch leaked detail, not unreadable prose.
- **Client output is English by decision** — the PDF is the source text and the
  team explains or translates it at handover. If that ever changes, the cover
  labels belong behind the `dompdf` translation domain like the application PDFs,
  not in the generator.

The script boots the framework for its autoloader and configuration the way
`util/bin/skeleton` does, but the framework never loads it. It converts markdown
with the bundled `\Michelf\MarkdownExtra` and renders with the bundled dompdf 3 —
the engine `lib/base/Pdf.php` uses for invoices and credit notes — with
`isPhpEnabled` and `isRemoteEnabled` off, so a spec file can neither execute PHP
nor reach the network during a run.

## Three things to know before changing it

- **Keep the `@font-face` block.** dompdf resolves an unknown family by silently
  falling back to core Helvetica — no warning, no non-zero exit. The
  declarations generated from `PDF_FONT_FAMILY` / `PDF_FONT_FACES` are what
  make the configured typeface appear; strip them
  and the PDF still looks plausible next to anything that is not an invoice.
  **Ask the developer which font the project's PDFs must use** and set the
  constants; ship the `.ttf` files and their `.ufm` metrics to the media store
  before the first render.
- **The MarkdownExtra call is wrapped in an `error_reporting()` toggle on
  purpose.** `\Michelf\MarkdownExtra` passes a null attribute string to
  `doExtraAttributes()` for headings without an id block, which raises a PHP 8.1
  deprecation; the Skeleton error handler promotes deprecations to exceptions, so
  an unguarded `transform()` aborts on any spec with a heading. Deprecations are
  silenced for that one call and the previous level restored. Do not "clean up"
  the toggle, and do not patch the vendor package.
- **Paths are pinned to the platform's PDF media store.** `chroot`, `fontDir` and
  `basePath` all point at `store/dompdf/master/media/`, which is where the
  configured font faces, their `.ufm` metrics and the brand mark (`brand.png`) live.
  Nothing outside it is
  readable from disk, which is why authored figures are embedded as `data:` URIs.

## Images

Two kinds, and they are treated differently:

- **Authored figures** — diagrams, maps, charts committed beside the spec. They
  are part of the repository, and `<img>` referencing them is embedded, sized to
  the 170mm content width and captioned `Figure N — <alt text>`.
- **Screenshots** — produced by the capture tool below, written to `tmp/`, and
  **not committed**: they age with the interface and are re-taken rather than
  maintained.

A missing image prints `! image not embedded: <path>` and leaves a visible
placeholder in the PDF. Treat that as an error: commit the figure or remove the
reference. Remote images are never fetched — `isRemoteEnabled` is off, so a run
is reproducible offline.

## Capturing figures

The browser is the house Playwright server — start it once, and keep the client
on the same image so client and server speak the same version:

```
util/bin/start-playwright        # ws://127.0.0.1:3000/playwright, PW_BROWSER=firefox

php doc/helper/prepare-capture-user.php --organization=48 --role=both
php doc/helper/capture-screenshot.php <url> /tmp/opencode/shots/<name>.png \
    --selector='<css>' --pad=30 --wait=1500
```

`prepare-capture-user.php` creates the throwaway account used to log in — named
`doc-capture*`, TFA off, linked to one organisation — writes its credentials to
`/tmp/opencode/capture.json` (0600) and never prints the password. `--remove`
deletes exactly what it made.

Options worth knowing: `--server=` and `--browser=` must agree with how the
container was started (`connect()` to a firefox server asking for chromium is
refused with a bare `400 Bad Request`); `--job=` merges a hand-written job file
for multi-step figures; `--image=` overrides the client image.

Rules that the tooling cannot enforce for you:

- **Always crop, with a generous pad.** `--selector` plus `--pad` — around 70px,
  not 24. A plain element shot slices labels and descenders, and Bootstrap rows
  carry negative margins, which puts a form's labels *outside* the box
  `boundingBox()` reports: too small a pad and the first letters of the left-hand
  labels vanish from the figure, unnoticed until a customer asks what
  "utocomplete" is. A `--full` page, on the other hand, carries environment
  furniture — a yellow `DEVELOPMENT` badge in the header — and the surrounding
  menu, which may name another organisation.
- **Mark it, don't crop it out**, when the reader needs to know where they are.
  `--annotate='<css>'` with `--annotate-label='…'` draws a ring and a chip on the
  subject while `--clip-to` keeps the header, breadcrumb and sidebar in frame. The
  chip is pinned inside the ring's own corner — above or below it lands on whatever
  the page has there, and no "flip if there is room" rule can know what is readable
  underneath.
- **Shoot wide enough that nothing is cut, and at `--scale=2`.** A viewport narrower
  than the layout clips the right-hand column silently; a wider one also collapses
  the grid into fewer, shorter rows, which is what let a full-screen figure share a
  page with its text instead of forcing a half-empty page. `--scale=2` renders twice
  the pixels, so small UI type stays crisp on paper and under zoom.
- **Never toggle with a blind click.** Use `ensure_on` / `ensure_off` in the job
  file: clicking a switch that is already on turns it off, and a "show the
  enabled state" run then quietly saves the disabled one.
- **Crop the screen, not the widget, when the widget lies about its size.** Some
  components report a box smaller than what they paint — the integrations card
  renders its description past the bottom of its own element, so every tight crop
  cut the sentence mid-word (`--pad` cannot help, because the box itself is wrong,
  and `+ *` reaches into the neighbouring card instead). When two attempts still
  clip, stop: shoot the containing screen with its header and breadcrumb, and let
  the prose carry the detail. A figure that shows where something lives beats one
  that is larger but cut off.
- **Hide environment furniture, don't crop around it.** `--hide` sets
  `display: none` on a selector before the shot; used for the yellow
  `div.label.label-warning` that marks this as a development box. Cropping it out
  would have taken the breadcrumb with it, which is the whole point of the figure.
- **`--job=<file>` is the escape hatch** for multi-step figures — install an
  integration, open a modal — because a URL cannot express a state.
- **Discover selectors with the tool, do not guess them.** `--dump
  --dump-selector='<css>'` prints the classes and text Playwright can actually
  use; `:has-text()` works in actions and crops, but **not** in
  `querySelectorAll`, so a hand-written probe that uses it will look like a
  missing element.
- **Use `--until=load` (the default) for admin pages.** `networkidle` never
  settles there. After an AJAX login, a second navigation needs to wait for the
  page's own redirect, which `capture.js` handles; if you bypass it, expect
  `ERR_ABORTED`.
- This box serves the apps over **plain HTTP**; an `https://` URL is refused.
