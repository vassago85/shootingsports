import { ImageBackground, Pressable, StyleSheet, Text, View } from 'react-native';

import { colors, fonts, radius } from '@/theme';

import PhotoNote from './PhotoNote';

type Props = {
  name: string;
  familyLabel: string | null;
  upcomingCount: number;
  onPress: () => void;
  /**
   * Set to false when the tile already sits inside a family-labelled
   * group (Rifle, Handgun, …) on Find Sports — the group header
   * conveys the same information, so the per-tile family pill is
   * just visual noise. Defaults to true for callers that render
   * tiles outside a group.
   */
  showFamilyLabel?: boolean;
  /**
   * Discipline photo from the API (`photo_url`). Drawn under a forest
   * tint so the name and count keep their contrast. Ignored on muted
   * tiles, which stay quiet on purpose.
   */
  photoUrl?: string | null;
  /** API `photo_is_illustrative`: adds the "Illustrative photo" label. */
  photoIsIllustrative?: boolean;
};

/**
 * Sport tile — the discipline name on top and a mono "N UPCOMING"
 * count below (or "NO UPCOMING" when the discipline has nothing
 * scheduled, with a muted colour ramp so tiles with upcoming matches
 * stand out).
 *
 * Tapping deep-links to Calendar scoped to that discipline. The spec
 * also lists an R3 sport page (Articles + Magazine covers) as a
 * future state — when that lands, swap the onPress handler to push
 * `/find/sport/[slug]` instead.
 */
export default function SportTile({
  name,
  familyLabel,
  upcomingCount,
  onPress,
  showFamilyLabel = true,
  photoUrl = null,
  photoIsIllustrative = false,
}: Props) {
  const isMuted = upcomingCount === 0;
  const countLabel = isMuted ? 'NO UPCOMING' : `${upcomingCount} UPCOMING`;
  const showPhoto = !isMuted && typeof photoUrl === 'string' && photoUrl.length > 0;

  const body = (
    <>
      <Text
        style={[styles.name, isMuted && styles.nameMuted]}
        numberOfLines={2}
      >
        {name}
      </Text>
      <View style={styles.footerRow}>
        <Text style={[styles.count, isMuted && styles.countMuted]}>
          {countLabel}
        </Text>
        {showFamilyLabel && familyLabel !== null && (
          <View style={styles.familyPill}>
            <Text style={styles.familyPillText}>{familyLabel}</Text>
          </View>
        )}
      </View>
    </>
  );

  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={
        isMuted
          ? `${name}, no upcoming matches`
          : `${name}, ${upcomingCount} upcoming`
      }
      style={({ pressed }) => [
        styles.tile,
        isMuted && styles.tileMuted,
        pressed && styles.pressed,
      ]}
    >
      {showPhoto ? (
        <ImageBackground
          source={{ uri: photoUrl as string }}
          style={styles.photo}
          resizeMode="cover"
          accessibilityIgnoresInvertColors
          testID="sport-tile-photo"
        >
          <View style={styles.photoTint} pointerEvents="none" />
          <View style={styles.inner}>{body}</View>
          {photoIsIllustrative && <PhotoNote corner="top" />}
        </ImageBackground>
      ) : (
        <View style={styles.inner}>{body}</View>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  tile: {
    flex: 1,
    minHeight: 118,
    borderRadius: radius.card,
    backgroundColor: colors.forest,
    overflow: 'hidden',
  },
  photo: {
    flex: 1,
  },
  photoTint: {
    ...StyleSheet.absoluteFill,
    backgroundColor: colors.forest,
    opacity: 0.55,
  },
  inner: {
    flex: 1,
    padding: 14,
    justifyContent: 'space-between',
  },
  // Dark-but-dimmed card for disciplines with nothing on the
  // calendar yet. Still tappable (the Calendar scope still works)
  // but visually clearly a "come back later" option so active
  // tiles rise to the top of the page.
  tileMuted: {
    backgroundColor: colors.tint,
  },
  pressed: {
    opacity: 0.85,
  },
  name: {
    fontFamily: fonts.display,
    fontSize: 20,
    color: colors.onForest,
    textTransform: 'uppercase',
    letterSpacing: 0.6,
    lineHeight: 24,
  },
  nameMuted: {
    color: colors.muted,
  },
  footerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  count: {
    fontFamily: fonts.monoSemi,
    fontSize: 11,
    letterSpacing: 1.3,
    color: colors.lime,
  },
  countMuted: {
    color: colors.link,
  },
  familyPill: {
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
    backgroundColor: 'rgba(255, 255, 255, 0.12)',
  },
  familyPillText: {
    fontFamily: fonts.monoSemi,
    fontSize: 10,
    letterSpacing: 1,
    textTransform: 'uppercase',
    color: colors.onForestMuted,
  },
});
