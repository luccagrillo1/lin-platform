import React from 'react';
import { color, font, radius } from '../tokens.js';

/**
 * Category chip. Every taxonomy term uses this one treatment —
 * directory categories and event types are never colour-coded.
 */
export default function Chip({ children = 'Category', ...rest }) {
  return (
    <span
      style={{
        display: 'inline-block',
        fontFamily: font.body,
        fontSize: '0.75rem',
        color: color['ink-900'],
        background: color['pine-100'],
        border: `1px solid ${color['pine-200']}`,
        borderRadius: radius.pill,
        padding: '3px 10px',
      }}
      {...rest}
    >
      {children}
    </span>
  );
}
