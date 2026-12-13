import { Stack } from 'expo-router';

import { tabStackScreenOptions } from '@/navigation/tabStack';

export const unstable_settings = { initialRouteName: 'index' };

export default function HomeStack() {
  return (
    <Stack screenOptions={tabStackScreenOptions}>
      <Stack.Screen name="index" options={{ title: 'Home', headerShown: false }} />
      <Stack.Screen name="match/[slug]" options={{ title: 'Match' }} />
    </Stack>
  );
}
