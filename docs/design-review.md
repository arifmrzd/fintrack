# UI/UX design review — December 2026

Reviewed every page at desktop (1024 px) and phone (375 px) width with the design-critique, accessibility-review (WCAG 2.1 AA) and dataviz skills, plus the antislop UI checklist. Stage: refinement of a working app. Direction kept: light neutral canvas, white cards, one evergreen hero element, emerald for income and red for expenses.

## Overall impression

The identity holds up: the evergreen Total balance card is the one bold element, numbers use Indonesian formatting, and empty states say what to do next. The weak spots were the charts (two of them misrepresented the data), the phone transaction list hidden below a long filter form, and keyboard focus escaping open dialogs.

## Findings and what changed

### Charts (dataviz skill)

| Finding | Severity | Change |
| --- | --- | --- |
| Line charts used a free spline (tension 0.35) that swung above and below the real values between points | High | Monotone interpolation: curves pass through the data without overshooting |
| Dashboard cash flow was a line with a y-axis that did not start at zero, so a small month looked like a crash | High | Bars from zero, green above and red below |
| Doughnuts for comparing close category totals (12% vs 11.3%) | Medium | Ranked horizontal bars with name, share and amount (dashboard and analytics) |
| Light pink "other months" bars were faint against the highlight | Medium | Neutral grey context bars, red only for the selected month |
| Month labels rotated 45° on narrow screens; the forecast chart dropped its own "estimate" label | Medium | Labels stay horizontal; the forecast keeps all four labels (Sep, Oct, Nov, Dec est.) |
| Validator: Bills yellow `#ca8a04` at 2.94:1 on white, below the 3:1 graphics minimum | Medium | Default changed to `#a16207` |
| Validator: income green vs expense red only 7.3 ΔE for protan vision | Low | Allowed with secondary cues; the legend, fixed order and bar gap provide them |
| Charts had no text alternative beyond a label | Medium | Every chart also renders a screen-reader table of its values |
| Per-chart axis options replaced the shared rupiah tick format | Bug | Axis options are now merged |

### Accessibility (WCAG 2.1 AA)

| Finding | Criterion | Change |
| --- | --- | --- |
| "Exceeded" red on its pink badge: 4.43:1 | 1.4.3 Contrast | Expense text colour `#B93434` (5.1:1 on the badge, 5.8:1 on white) |
| Placeholders (including the DD/MM/YYYY hint) at about 2.6:1 | 1.4.3 Contrast | Placeholder colour `#687770` (4.7:1) |
| Tab moved focus out of open dialogs and the mobile menu; focus wasn't returned on close | 2.4.3 Focus order | Alpine focus plugin: focus is trapped inside, the page behind is hidden from screen readers, and focus returns to the button that opened it. Cancel is the first focus in delete dialogs |
| "View all" links were 20 px tall | 2.5.8 Target size | 32 px tall touch area |
| Automated scan: no unlabeled controls, no images without alt, landmarks and one `h1` per page | — | No change needed |

### Usability and layout

| Finding | Severity | Change |
| --- | --- | --- |
| Phone: the filter form filled the first screen, so transactions started below the fold | High | Search stays; the other filters fold behind "More filters" (opens by itself when a filter is active) |
| The "Add transaction" button showed on the Add transaction page itself | Low | Hidden on the add and edit pages |
| Analytics stat cards crowded at 1024 px; amounts touched the card edge | Medium | Two columns until wide screens |
| Averages and the forecast showed cents (Rp5.770.666,67) | Low | Shown in whole rupiah; the exact value is still used in calculations |
| Budget cards had a separate footer row just for two icons | Low | Edit and delete sit on the "remaining" line; cards are shorter |
| The amount field looked like any other field | Low | Larger amount input on the transaction and recurring forms |
| Large hero numbers used tabular digits, which look loose at display size | Low | Proportional digits for the balance hero, analytics stats and the forecast; tabular digits stay in cards, tables and lists where numbers line up |

## What works well

- One clear focal point per page: the balance card on the dashboard, the summary card on budgets.
- Consistent tokens: one font, three radii, one shadow, semantic income/expense/warning colours with soft tints.
- Every empty state names the cause and the next action.
- Indonesian number and date formatting everywhere, with dates typed as DD/MM/YYYY in every browser.

## Left for later

- Dark mode (would need its own validated chart steps, not an automatic flip).
- An Indonesian interface option.
- On the dashboard at 1024–1279 px the cards stack in one long column; a two-column layout there needs real-device testing first.
