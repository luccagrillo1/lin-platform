import { ListingCard } from 'lis-design-system';

export const Default = () => (
  <ListingCard
    name="Evans Brothers Coffee"
    meta="524 Church St · Open until 5pm"
    categories={['Cafés', 'Food & Drink']}
  />
);

export const SingleCategory = () => (
  <ListingCard name="Selkirk Insurance Group" meta="Downtown · By appointment" categories={['Insurance']} />
);
