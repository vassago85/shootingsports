import { greetingFor } from '../greeting';

function at(hour: number): Date {
  const d = new Date(2026, 11, 13);
  d.setHours(hour, 0, 0, 0);
  return d;
}

describe('greetingFor', () => {
  it.each([
    [0, 'Good morning'],
    [11, 'Good morning'],
    [12, 'Good afternoon'],
    [16, 'Good afternoon'],
    [17, 'Good evening'],
    [23, 'Good evening'],
  ])('at %i:00 says "%s"', (hour, expected) => {
    expect(greetingFor(at(hour))).toBe(expected);
  });
});
