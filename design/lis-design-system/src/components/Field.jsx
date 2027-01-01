import React from 'react';
import { color, font, radius } from '../tokens.js';

/** Text input with error and success states. */
export default function Field({
  label = 'Username or email',
  value = '',
  state = 'default', // 'default' | 'error' | 'success'
  message = '',
  type = 'text',
  ...rest
}) {
  const borderColor = state === 'error' ? color['error'] : color['line'];
  const messageColor = state === 'error' ? color['error'] : color['pine-700'];
  return (
    <div style={{ fontFamily: font.body }} {...rest}>
      <label style={{ display: 'block', fontSize: '0.78125rem', fontWeight: 600, color: color['ink-900'], marginBottom: 5 }}>
        {label}
      </label>
      <input
        type={type}
        defaultValue={value}
        aria-invalid={state === 'error' || undefined}
        style={{
          width: '100%',
          padding: '9px 11px',
          fontFamily: font.body,
          fontSize: '0.90625rem',
          color: color['ink-900'],
          background: color['surface'],
          border: `1px solid ${borderColor}`,
          borderRadius: radius.sm,
        }}
      />
      {message ? (
        <p style={{ display: 'flex', gap: 7, fontSize: '0.8125rem', color: messageColor, margin: '7px 0 0' }}>
          <span aria-hidden="true">{state === 'error' ? '✕' : '✓'}</span>
          <span>{message}</span>
        </p>
      ) : null}
    </div>
  );
}
