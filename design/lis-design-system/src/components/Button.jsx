import React from 'react';
import { color, font, radius } from '../tokens.js';

const base = {
  fontFamily: font.body,
  fontSize: '0.90625rem',
  fontWeight: 600,
  letterSpacing: '-0.005em',
  padding: '10px 18px',
  borderRadius: radius.sm,
  border: '1px solid transparent',
  cursor: 'pointer',
  lineHeight: 1.2,
};

const variants = {
  // Pine. The default for anything that isn't a transaction.
  primary: { background: color['pine-700'], color: color['canvas'] },
  // Clay. Add listing, submit, buy a plan. One per screen, never on a Pine ground.
  cta: { background: color['clay-600'], color: '#FFFFFF' },
  ghost: { background: 'transparent', color: color['ink-900'], borderColor: color['line'] },
  // Use this instead of `cta` on any Pine field — Clay on Pine is 1.6:1.
  onDark: { background: color['canvas'], color: color['pine-900'] },
};

export default function Button({ variant = 'primary', children = 'Button', ...rest }) {
  return (
    <button type="button" style={{ ...base, ...(variants[variant] || variants.primary) }} {...rest}>
      {children}
    </button>
  );
}
