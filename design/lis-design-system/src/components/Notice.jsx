import React from 'react';
import { color, font } from '../tokens.js';

/**
 * System notice. `info` for pending review and system messages,
 * `warning` for blocked or taken states — there is no amber in this system,
 * so warnings are Ink on Clay 100.
 */
export default function Notice({ tone = 'info', title = 'Pending review.', children = "Your listing goes live once we've checked it.", ...rest }) {
  const isWarning = tone === 'warning';
  return (
    <div
      style={{
        fontFamily: font.body,
        fontSize: '0.84375rem',
        color: color['ink-900'],
        background: isWarning ? color['clay-100'] : color['surface'],
        borderLeft: `3px solid ${isWarning ? color['clay-600'] : color['info']}`,
        padding: '11px 13px',
      }}
      {...rest}
    >
      <b style={{ color: isWarning ? color['clay-700'] : color['info'] }}>{title}</b>{' '}
      {children}
    </div>
  );
}
