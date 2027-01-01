import { Logo } from 'lis-design-system';

export const Light = () => <Logo width={160} ground="light" />;

export const Dark = () => (
  <div style={{ background: '#16281F', padding: 24 }}>
    <Logo width={160} ground="dark" />
  </div>
);

export const OneInk = () => <Logo width={28} ink="one" />;
