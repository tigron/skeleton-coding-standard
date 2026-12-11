# Vendored community design skills

Pinned, attributed copies of the open-source design guidance this standard
builds on (coding standard, *Designing interfaces with AI* → Tooling policy:
adopting community guidance is encouraged; re-inventing it is not).

**These skills inform; they never override.** A project's `DESIGN.md`,
`design/tokens.css` and the skills in `ai/skills/` always win. A project
that installs one of these into `.opencode/skills/` keeps its own version if
one exists — same rule as the standard's own skills.

| Directory | Source | Commit (pinned) | License | Why it's here |
|---|---|---|---|---|
| `anthropic-frontend-design/` | [anthropics/skills](https://github.com/anthropics/skills) — `skills/frontend-design` | `c82f95bc9d46711013adb11f692bcd915f559ce0` | Apache-2.0 | Canonical anti-default guidance and the plan→critique→build→self-critique process our `frontend-design` skill is distilled from. |
| `impeccable/` | [pbakaus/impeccable](https://github.com/pbakaus/impeccable) v4.13.1 (CLI `npx impeccable install --target opencode`) | `ea6c368455ab63a77ae59aabe933fa560691c019` | Apache-2.0 | Steering vocabulary, scored critique/audit, and the deterministic 62-rule detector our review loop runs (`npx impeccable detect`). `command.md` is the `/impeccable` command for OpenCode. |
| `emil/` | [emilkowalski/skills](https://github.com/emilkowalski/skills) — `emil-design-eng`, `review-animations`, `learn-taste`, `fix-layout-shift`, `animation-performance`, `pick-ui-library` (+ `ui-cheatsheet.md`) | `17a34418ac3085aa806f09be5669100ad13117a5` | MIT | The small compounding tells agents miss: easing, hover detail, tooltip timing; `learn-taste` turns corrections into `DESIGN.md` rules. React/Expo-specific siblings deliberately not vendored. |
| `vercel/` | [vercel-labs/agent-skills](https://github.com/vercel-labs/agent-skills) — `web-design-guidelines`, `writing-guidelines` | `5a37a6329fbad3666c3207392a6a7c0110e92efb` | MIT | The quality floor: accessibility, focus states, responsive, semantics. |

Each directory carries its upstream `LICENSE` (verbatim).

## Updating a pin

1. Fetch the new commit/tag; diff against the pinned copy.
2. Re-read the diff for anything that contradicts the standard's contract
   (framework defaults, the model's default fonts, token discipline); where
   they conflict, the standard wins — record the divergence in this README.
3. Update the commit hash here; commit both together.
