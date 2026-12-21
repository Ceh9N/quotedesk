# Design

QuoteDesk looks like a carbon-copy quote form. White sheets are where you work.
Yellow marks what the client can see, like the second sheet that is handed over.

## Colours

| Token | Value | Use |
| --- | --- | --- |
| `--ink` | `#1c2340` | Text, header, strong rules |
| `--muted` | `#525a78` | Labels and secondary text |
| `--desk` | `#eaedf4` | Page background |
| `--paper` | `#ffffff` | Sheets and inputs |
| `--blue` | `#2f3f9e` | Links, buttons, focus ring |
| `--copy` | `#fbf1bd` | Client link and client page only |
| `--danger` | `#a8281e` | Errors and removing things |

The PDF uses the same ink and grey. It has no background colour, so it prints
cleanly.

## Layout

| Space | Layout |
| --- | --- |
| Window of 64rem or more | Lines and the form on the left, totals and the client link on the right |
| Narrower window | One column: lines, form, totals, client link |
| Sheet narrower than 42rem | Each table row becomes a block, with the amount at the top right |

The last rule follows the width of the sheet and not of the window, so the
table also fits next to the totals. Nothing scrolls sideways, even with the
longest text and the largest amounts, from 320 px up.

## States

- **Empty.** The list and a new quote say what to do first. A quote without
  lines has no totals, PDF or link button.
- **Saved.** A message stays in view at the top. After a line is added, the
  cursor is in the empty form for the next one.
- **Refused input.** A list at the top links to each field. The field keeps
  what was typed and repeats the message.
- **Removing a line, replacing or turning off a link.** A second click is
  needed.
- **Error pages.** 404, 410, 419 and 500 say what happened and what to do. The
  pages for clients never link to the internal ones.

## Accessibility

- Text contrast is at least 4.5:1. Input borders and focus rings have 3:1.
- Everything works with a keyboard, and a skip link comes first.
- Tables keep their roles when the rows are stacked, so screen readers still
  announce them as tables.
- Hints and errors are tied to their fields. No state is shown by colour only.
- Buttons and inputs are at least 44 px high. There are no animations.

The pages were checked with axe-core for WCAG 2.2 A and AA in Chromium at 1280
and 390 px, with no violations. Automated checks find only part of all
problems. A screen reader and Safari have not been tried.
