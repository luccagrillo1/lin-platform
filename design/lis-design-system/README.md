# LIS Design System

Brand and interface system for **Living in Sandpoint** (livinginsandpoint.com).

## Upload to Claude Design

```bash
cd path/to/lis-design-system
claude
/design-sync
```

Type `/design-sync` yourself at the prompt — asking Claude to run it won't work.

## What's here

| Path | Contents |
|---|---|
| `src/tokens.json` | Colour, type, space, radius tokens with descriptions |
| `src/tokens.js` | Same tokens as JS exports, used by the components |
| `src/tokens.css` | `--lis-*` custom properties + font loading |
| `src/components/` | React components |

## Colour

Pine is structure. Clay is transactional and scarce. Neutrals run warm.

- **Pine 900** `#16281F` · **Pine 700** `#2C5240` · **Pine 600** `#37654F` · **Pine 200** `#C3D3C8` · **Pine 100** `#E4EBE4`
- **Clay 700** `#8C3E20` · **Clay 600** `#A94F2C` · **Clay 400** `#D07B4F` · **Clay 200** `#E8CDBC` · **Clay 100** `#F6E8DF`
- **Canvas** `#FBFAF6` · **Surface** `#FFFFFF` · **Line** `#DEDFD8` · **Ink 600** `#5C6159` · **Ink 900** `#1A1D19`
- **Error** `#8E1D33` · **Info** `#2A5B78`

No success colour — Pine 700 with a check icon. No warning colour — Ink 900 on Clay 100.

## Type

**Gabarito** display, 600 (500 where 600 reads loud), tracking −2 to −3%.
**Source Sans 3** body, 400 body / 600 labels and buttons.

## Rules

1. **Clay never sits on Pine.** 1.6:1. Use `<Button variant="onDark">` on any Pine ground.
2. **One Clay element per screen.** Two and neither means anything.
3. **Taxonomies are never colour-coded.** Every category uses `<Chip>`.
4. **Only the logo's flick takes Clay.** Never the stroke, never a lighter Pine.
5. **Logo goes one-ink below 32px** or on any background you don't control.

All text pairings clear 5:1.

## Usage

```jsx
import { Logo, Heading, Button, ListingCard, PreferredVendorCard, Field, Notice } from 'lis-design-system';

<Logo width={120} ground="dark" />
<Heading level={1}>Find the right person for the right job</Heading>
<Button variant="cta">Add your listing</Button>
<ListingCard name="Evans Brothers Coffee" categories={['Cafés', 'Food & Drink']} />
<PreferredVendorCard name="Selkirk Insurance Group" category="Insurance" />
<Field label="Username or email" state="error" message="We don't recognise that username." />
<Notice tone="warning" title="Insurance is taken.">Join the waitlist.</Notice>
```
