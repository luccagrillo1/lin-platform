import { Field } from 'lis-design-system';

export const Default = () => <Field label="Username or email" />;

export const WithValue = () => <Field label="Business name" value="Evans Brothers Coffee" />;

export const Error = () => (
  <Field label="Username or email" state="error" message="We don't recognise that username." />
);

export const Success = () => (
  <Field label="Business name" value="Evans Brothers Coffee" state="success" message="Name is available." />
);
