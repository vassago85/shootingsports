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

  it('labels an AI photo as illustrative, and only an AI photo', async () => {
    const { rerender } = await render(
      <SportTile
        name="IPSC"
        familyLabel="Handgun"
        upcomingCount={4}
        photoUrl="https://example.test/ipsc.jpg"
        photoIsIllustrative
        onPress={jest.fn()}
      />,
    );
    expect(screen.getByText('Illustrative photo', { includeHiddenElements: true })).toBeTruthy();

    await rerender(
      <SportTile
        name="IPSC"
        familyLabel="Handgun"
        upcomingCount={4}
        photoUrl="https://example.test/club-upload.jpg"
        onPress={jest.fn()}
      />,
    );
    expect(screen.queryByText('Illustrative photo', { includeHiddenElements: true })).toBeNull();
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
