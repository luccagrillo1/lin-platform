import React from 'react';
import { color, font, radius } from '../tokens.js';

/**
 * Preferred Vendor placement. The only card allowed to carry Clay.
 * One active vendor per category. The label is disclosure, not decoration.
 */
export default function PreferredVendorCard({
  name = 'Selkirk Insurance Group',
  category = 'Insurance',
  tagline = 'For all your insurance needs',
  ...rest
}) {
  return (
    <div
      style={{
        background: color['clay-100'],
        border: `1px solid ${color['clay-200']}`,
        borderRadius: radius.sm,
        padding: '14px 15px 16px',
        fontFamily: font.body,
      }}
      {...rest}
    >
      <span style={{ display: 'block', fontSize: '0.59375rem', fontWeight: 700, letterSpacing: '0.13em', textTransform: 'uppercase', color: color['clay-700'], marginBottom: 5 }}>
        Preferred partner · {category}
      </span>
      <div style={{ fontFamily: font.display, fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.01em', color: color['ink-900'] }}>
        {name}
      </div>
      <div style={{ fontSize: '0.78125rem', color: color['ink-600'], marginTop: 3 }}>{tagline}</div>
    </div>
  );
}
