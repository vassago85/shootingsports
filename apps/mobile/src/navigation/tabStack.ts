import { colors, fonts } from '@/theme';

/**
 * Shared options for the Stack inside each tab (spec §3.1). Pushed
 * screens keep the tab bar and the correct tab active; the forest
 * header carries the labelled back button, and edge swipe stays on.
 */
export const tabStackScreenOptions = {
  headerStyle: { backgroundColor: colors.forest },
  headerTintColor: colors.lime,
  headerTitleStyle: { fontFamily: fonts.display, fontSize: 18, color: colors.onForest },
  contentStyle: { backgroundColor: colors.page },
  gestureEnabled: true,
} as const;
