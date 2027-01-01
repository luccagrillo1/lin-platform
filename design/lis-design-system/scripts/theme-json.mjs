#!/usr/bin/env node
// Generates themes/lin/theme.json from src/tokens.json (Design System v2.0).
//
//   node design/lis-design-system/scripts/theme-json.mjs          write theme.json
//   node design/lis-design-system/scripts/theme-json.mjs --check  exit 1 if theme.json is stale
//
// theme.json is never edited by hand. Change tokens.json, then run this.
//
// What it locks in the editor: no custom colors, gradients, duotone, font
// sizes or spacing sizes, and none of WordPress's default palettes. Editors
// pick only from the Design System.
//
// What it deliberately leaves out of the editor palette:
//   clay-400: "Logo flick. Brand asset ink, never UI" (README rule 4). It stays
//   available to theme CSS as --wp--custom--brand--clay-400.
//
// It sets no `styles`: the first build is a 1:1 rebuild, so the theme must not
// restyle anything until a page is migrated on purpose.

import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const tokensPath = resolve(here, '../src/tokens.json');
const pkgPath = resolve(here, '../package.json');
const outPath = resolve(here, '../../../themes/lin/theme.json');

const BRAND_ONLY = new Set(['clay-400']);

const tokens = JSON.parse(readFileSync(tokensPath, 'utf8'));
const dsVersion = JSON.parse(readFileSync(pkgPath, 'utf8')).version;

// "pine-900" -> "Pine 900", "ink-600" -> "Ink 600", "d1" -> "D1"
const label = (slug) =>
  slug.split('-').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');

const entries = (group) => {
  if (!tokens[group]) throw new Error(`tokens.json has no "${group}" group`);
  return Object.entries(tokens[group]).map(([slug, t]) => {
    if (typeof t.value !== 'string' || t.value === '') {
      throw new Error(`tokens.json ${group}.${slug} has no value`);
    }
    return [slug, t];
  });
};

const palette = entries('color')
  .filter(([slug]) => !BRAND_ONLY.has(slug))
  .map(([slug, t]) => ({ slug, name: label(slug), color: t.value }));

const brand = Object.fromEntries(
  entries('color').filter(([slug]) => BRAND_ONLY.has(slug)).map(([slug, t]) => [slug, t.value])
);

const fontFamilies = entries('font').map(([slug, t]) => ({
  slug,
  name: label(slug),
  fontFamily: t.value,
}));

const fontSizes = entries('fontSize').map(([slug, t]) => ({
  slug,
  name: label(slug),
  size: t.value,
}));

// WordPress orders spacing presets by slug, so keep the 1–8 scale as slugs.
const spacingSizes = entries('space').map(([slug, t]) => ({
  slug,
  name: `Space ${slug}`,
  size: t.value,
}));

const radius = Object.fromEntries(entries('radius').map(([slug, t]) => [slug, t.value]));
const fontWeight = Object.fromEntries(entries('fontWeight').map(([slug, t]) => [slug, t.value]));

const themeJson = {
  $schema: 'https://schemas.wp.org/wp/6.7/theme.json',
  version: 3,
  title: `Generated from lis-design-system ${dsVersion}. Do not edit; run design/lis-design-system/scripts/theme-json.mjs.`,
  settings: {
    appearanceTools: false,
    color: {
      custom: false,
      customDuotone: false,
      customGradient: false,
      defaultDuotone: false,
      defaultGradients: false,
      defaultPalette: false,
      duotone: [],
      gradients: [],
      palette,
    },
    typography: {
      customFontSize: false,
      defaultFontSizes: false,
      dropCap: false,
      fluid: false,
      fontFamilies,
      fontSizes,
    },
    spacing: {
      customSpacingSize: false,
      defaultSpacingSizes: false,
      spacingSizes,
      units: ['px', 'rem', '%'],
    },
    custom: {
      brand,
      fontWeight,
      radius,
    },
  },
};

const out = JSON.stringify(themeJson, null, '\t') + '\n';

if (process.argv.includes('--check')) {
  let current = '';
  try {
    current = readFileSync(outPath, 'utf8');
  } catch {
    // missing file counts as stale
  }
  if (current !== out) {
    console.error('themes/lin/theme.json is out of date with tokens.json.');
    console.error('Run: node design/lis-design-system/scripts/theme-json.mjs');
    process.exit(1);
  }
  console.log('themes/lin/theme.json matches tokens.json.');
} else {
  mkdirSync(dirname(outPath), { recursive: true });
  writeFileSync(outPath, out);
  console.log(`Wrote themes/lin/theme.json (${palette.length} colors, ${fontSizes.length} font sizes, ${spacingSizes.length} spacing sizes).`);
}
