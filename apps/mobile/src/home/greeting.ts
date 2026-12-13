/**
 * Time-of-day greeting for the Home hero. Deliberately carries no
 * name: Home copy stays generic until the personalised feed ships
 * (BUILD_SPEC §3.2 M2).
 */
export function greetingFor(now: Date): string {
  const hour = now.getHours();

  if (hour < 12) {
    return 'Good morning';
  }

  if (hour < 17) {
    return 'Good afternoon';
  }

  return 'Good evening';
}
