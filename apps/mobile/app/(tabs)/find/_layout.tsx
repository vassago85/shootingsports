import { Stack } from 'expo-router';

import { tabStackScreenOptions } from '@/navigation/tabStack';

export const unstable_settings = { initialRouteName: 'index' };

export default function FindStack() {
  return (
    <Stack screenOptions={tabStackScreenOptions}>
      <Stack.Screen name="index" options={{ title: 'Find', headerShown: false }} />
    </Stack>
  );
}
