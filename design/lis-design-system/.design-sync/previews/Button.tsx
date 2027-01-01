import { Button } from 'lis-design-system';

export const Primary = () => <Button variant="primary">Publish listing</Button>;

export const CTA = () => <Button variant="cta">Add your listing</Button>;

export const Ghost = () => <Button variant="ghost">Cancel</Button>;

export const OnDark = () => (
  <div style={{ background: '#2C5240', padding: 24 }}>
    <Button variant="onDark">Get started</Button>
  </div>
);
