import { fireEvent, render, screen } from '@testing-library/react-native';

import SportTile from '../SportTile';

describe('SportTile', () => {
  it('shows the sport photo behind an active tile and stays one tap target', async () => {
    const onPress = jest.fn();
    await render(
      <SportTile
        name="IPSC"
        familyLabel="Handgun"
        upcomingCount={4}
        photoUrl="https://example.test/ipsc.jpg"
        onPress={onPress}
      />,
    );

    expect(screen.getByTestId('sport-tile-photo')).toBeTruthy();
    fireEvent.press(screen.getByRole('button', { name: 'IPSC, 4 upcoming' }));
    expect(onPress).toHaveBeenCalledTimes(1);
  });

  it('keeps a quiet tile without a photo when nothing is upcoming', async () => {
    await render(
      <SportTile
        name="Skeet"
        familyLabel="Shotgun"
        upcomingCount={0}
        photoUrl="https://example.test/skeet.jpg"
        onPress={jest.fn()}
      />,
    );

    expect(screen.queryByTestId('sport-tile-photo')).toBeNull();
    expect(screen.getByText('NO UPCOMING')).toBeTruthy();
  });

  it('falls back to the plain forest tile when there is no photo', async () => {
    await render(<SportTile name="Trap" familyLabel="Shotgun" upcomingCount={46} onPress={jest.fn()} />);

    expect(screen.queryByTestId('sport-tile-photo')).toBeNull();
    expect(screen.getByText('46 UPCOMING')).toBeTruthy();
  });
});
