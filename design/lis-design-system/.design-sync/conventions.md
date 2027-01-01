## Setup

No provider or root wrapper is required — components read colors/fonts directly from `tokens.js`, not from React context. Just import and use:

```jsx
import { Logo, Heading, Button, ListingCard, PreferredVendorCard, Field, Notice, Chip } from 'lis-design-system';
```

The one side effect to keep: `tokens.css` (bundled here as `styles.css`) loads the Gabarito and Source Sans 3 webfonts via a remote `@import`. It's already in this project's `styles.css` closure, so nothing to do — just don't strip it.

## Styling idiom: no CSS classes, no free-form colors — variant props only

This system has **no utility classes and no `className`/`style` overrides on components**. Every visual state is a small enum prop; components render fixed inline styles internally. Compose by picking the right prop value, not by adding CSS:

| Component | Variant prop | Values |
|---|---|---|
| `Button` | `variant` | `primary` (default) · `cta` · `ghost` · `onDark` |
| `Heading` | `level` / `ground` | `level`: 1–3 · `ground`: `light` (default) · `dark` |
| `Logo` | `ground` / `ink` | `ground`: `light`/`dark` · `ink`: `two` (default) · `one` |
| `Notice` | `tone` | `info` (default) · `warning` |
| `Field` | `state` | `default` · `error` · `success` |

Anything laid out *around* these components (page backgrounds, spacing, custom text) should pull from the same token set instead of inventing new colors — either the `--lis-*` custom properties in `styles.css`, or `import { color, font, space, radius } from 'lis-design-system'` for JS-side values (space is a 1–8 scale in px, e.g. `space[4]` = 16).

**Brand rules that constrain composition** (from the DS's own README — follow these, don't just default to `primary`/`cta`):
- Clay (`cta` button, `clay-*` colors) never sits on a Pine background — use `variant="onDark"` / `ground="dark"` there instead.
- At most **one** `cta` Button per screen.
- Category/taxonomy labels always use `<Chip>` — never color-code a category by hand.

## Where the truth lives

Read `styles.css` (defines the `--lis-*` custom properties and loads the fonts) and each component's own `.prompt.md` for full usage details and prop tables before styling or composing with it.

## Example

```jsx
<Heading level={1}>Find the right person for the right job</Heading>
<ListingCard
  name="Evans Brothers Coffee"
  meta="524 Church St · Open until 5pm"
  categories={['Cafés', 'Food & Drink']}
/>
<Button variant="cta">Add your listing</Button>
```
