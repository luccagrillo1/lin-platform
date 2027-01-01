import { Heading } from 'lis-design-system';

export const Level1 = () => <Heading level={1}>Find the right person for the right job</Heading>;

export const Level2 = () => <Heading level={2}>Preferred vendors</Heading>;

export const Level3 = () => <Heading level={3}>Insurance</Heading>;

export const OnDark = () => (
  <div style={{ background: '#16281F', padding: 24 }}>
    <Heading level={2} ground="dark">Add your listing</Heading>
  </div>
);
