import { Notice } from 'lis-design-system';

export const Info = () => (
  <Notice tone="info" title="Pending review.">Your listing goes live once we've checked it.</Notice>
);

export const Warning = () => (
  <Notice tone="warning" title="Insurance is taken.">Join the waitlist.</Notice>
);
