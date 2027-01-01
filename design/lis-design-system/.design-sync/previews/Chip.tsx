import { Chip } from 'lis-design-system';

export const Default = () => <Chip>Cafés</Chip>;

export const Group = () => (
  <div style={{ display: 'flex', gap: 6 }}>
    <Chip>Cafés</Chip>
    <Chip>Food & Drink</Chip>
    <Chip>Insurance</Chip>
  </div>
);
