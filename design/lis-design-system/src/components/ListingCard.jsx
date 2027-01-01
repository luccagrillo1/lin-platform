import React from 'react';
import { color, font, radius } from '../tokens.js';
import Chip from './Chip.jsx';

/** Directory listing. Surface on Canvas, hairline border, no drop shadow. */
export default function ListingCard({
  name = 'Evans Brothers Coffee',
  meta = '524 Church St · Open until 5pm',
  categories = ['Cafés', 'Food & Drink'],
  ...rest
}) {
  return (
    <div
      style={{
        background: color['surface'],
        border: `1px solid ${color['line']}`,
        borderRadius: radius.sm,
        padding: '14px 15px 16px',
        fontFamily: font.body,
      }}
      {...rest}
    >
      <div style={{ fontFamily: font.display, fontSize: '1.0625rem', fontWeight: 600, letterSpacing: '-0.01em', color: color['ink-900'] }}>
        {name}
      </div>
      <div style={{ fontSize: '0.78125rem', color: color['ink-600'], marginTop: 3 }}>{meta}</div>
      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginTop: 11 }}>
        {categories.map((c) => <Chip key={c}>{c}</Chip>)}
      </div>
    </div>
  );
}
