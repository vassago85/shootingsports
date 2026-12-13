import { StyleSheet, Text, View, ViewStyle } from 'react-native';

import { colors, fonts } from '@/theme';

type Props = {
  /** Which corner of the photo the label sits in. */
  corner?: 'top' | 'bottom';
  style?: ViewStyle;
};

/**
 * "Illustrative photo" label for our AI-generated photos, as the
 * Terms of Use promise. The API flags these with
 * `photo_is_illustrative`; uploaded club photos never get the label.
 * Hidden from screen readers because the photo itself is decorative.
 */
export default function PhotoNote({ corner = 'bottom', style }: Props) {
  return (
    <View
      style={[styles.note, corner === 'top' ? styles.top : styles.bottom, style]}
      pointerEvents="none"
      accessibilityElementsHidden
      importantForAccessibility="no-hide-descendants"
      testID="photo-note"
    >
      <Text style={styles.text}>Illustrative photo</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  note: {
    position: 'absolute',
    right: 10,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
    backgroundColor: colors.forest,
  },
  top: {
    top: 10,
  },
  bottom: {
    bottom: 8,
  },
  text: {
    fontFamily: fonts.mono,
    fontSize: 10,
    letterSpacing: 0.4,
    color: colors.onForest,
  },
});
