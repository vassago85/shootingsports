import { render, screen } from '@testing-library/react-native';

import type { ProFeature } from '@/api/me';

import ProFeatureList from '../ProFeatureList';

const features: ProFeature[] = [
  {
    key: 'saved_events',
    label: 'Saved matches',
    pro_summary: 'Unlimited saved matches',
    free: '3',
    pro: 'Unlimited',
    used: 3,
    limit: 3,
    at_limit: true,
    every_plan: false,
  },
  {
    key: 'export',
    label: 'Log export (PDF and CSV)',
    pro_summary: 'Log export (PDF and CSV)',
    free: 'Not included',
    pro: 'Included',
    used: null,
    limit: null,
    at_limit: false,
    every_plan: false,
  },
  {
    key: 'calendar_sync',
    label: 'Sync to Google, Apple or Outlook calendar',
    pro_summary: 'Sync to Google, Apple or Outlook calendar',
    free: 'Included',
    pro: 'Included',
    used: null,
    limit: null,
    at_limit: false,
    every_plan: true,
  },
];

it('compares Free usage with Pro for a Free user', async () => {
  await render(<ProFeatureList features={features} />);

  expect(screen.getByText('Free: 3 of 3 used · Limit reached')).toBeTruthy();
  expect(screen.getByText('Pro: Unlimited')).toBeTruthy();
  expect(screen.getByText('Free: Not included')).toBeTruthy();
  expect(screen.getByLabelText('Saved matches. Free: 3 of 3 used, limit reached. Pro: Unlimited.')).toBeTruthy();
  expect(screen.getByText('On every plan')).toBeTruthy();
  expect(screen.getByText('Sync to Google, Apple or Outlook calendar')).toBeTruthy();
});

it('lists what the plan includes for Pro and Trial users', async () => {
  await render(<ProFeatureList features={features} owned />);

  expect(screen.getByText('Unlimited saved matches')).toBeTruthy();
  expect(screen.getByText('Log export (PDF and CSV)')).toBeTruthy();
  expect(screen.queryByText(/Free:/)).toBeNull();
  expect(screen.queryByText('Sync to Google, Apple or Outlook calendar')).toBeNull();
});
