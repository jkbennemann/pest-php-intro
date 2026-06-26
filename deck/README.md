# Deck — team.blue Slidev theme

The presentation in `slides.md`, with a lightweight **team.blue theme layer** applied
on top of the base `seriph` theme.

```bash
npm install
npm run dev      # http://localhost:3030  (press `p` for presenter + notes)
npm run export   # PDF (needs playwright-chromium, installed on first run)
```

## Brand

| Token | Value | Use |
|-------|-------|-----|
| Navy | `#1c3f6e` | headings, logo wordmark, navy slide backgrounds |
| Cyan | `#16ace2` | accents, the logo dot, links, `strong` on navy |
| Font | Nunito (rounded geometric sans) | set via the `fonts:` block in `slides.md` |

## How the theme is wired (project-level, no separate package)

Slidev auto-loads these from the deck root, so they layer on top of `seriph`:

```
style.css              Brand colors, Nunito headings, cyan title accent, code framing,
                       navy "feature" slide styling, footer styling.
components/TeamBlue.vue The recolourable "team.blue" wordmark (cyan dot). <TeamBlue /> /
                       <TeamBlue light /> — auto-imported, usable in any slide/layout.
layouts/cover.vue      Navy cover with the logo top-left.
layouts/section.vue    Navy section divider with the logo.
layouts/statement.vue  Navy full-bleed statement (white headline + cyan subline).
layouts/default.vue    Content slides + a footer (logo · page number).
```

Layout usage in `slides.md` frontmatter: `layout: cover` / `section` / `statement`; everything
else falls through to the branded `default`.

## Swapping in the official logo

`TeamBlue.vue` renders the wordmark as styled text (Nunito + cyan dot) so it recolours for
light/dark backgrounds and stays in version control. For pixel-perfect fidelity, drop the
official SVG into `components/TeamBlue.vue` (keep the `light` prop driving `fill`/`currentColor`).

> Fonts are fetched from Google Fonts on first `dev`/`build` and inlined into `export`. Build
> once online before presenting offline.
