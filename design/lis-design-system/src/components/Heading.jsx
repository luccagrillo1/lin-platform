import React from 'react';
import { color, font } from '../tokens.js';

const levels = {
  1: { fontSize: '2.75rem', letterSpacing: '-0.03em', lineHeight: 1.02 },
  2: { fontSize: '2rem', letterSpacing: '-0.02em', lineHeight: 1.1 },
  3: { fontSize: '1.3125rem', letterSpacing: '-0.01em', lineHeight: 1.25 },
};

/** Gabarito at 600. Use 500 where 600 reads loud. */
export default function Heading({ level = 2, ground = 'light', children = 'Find the right person for the right job', ...rest }) {
  const Tag = `h${level}`;
  return (
    <Tag
      style={{
        fontFamily: font.display,
        fontWeight: 600,
        color: ground === 'dark' ? color['canvas'] : color['pine-700'],
        margin: 0,
        ...(levels[level] || levels[2]),
      }}
      {...rest}
    >
      {children}
    </Tag>
  );
}
