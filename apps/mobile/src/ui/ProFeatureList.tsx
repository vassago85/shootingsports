import { StyleSheet, Text, View } from 'react-native';

import type { ProFeature } from '@/api/me';
import { colors, fonts } from '@/theme';

/**
 * Free vs Pro rows from `/api/v1/me` `pro_features`, the same list the
 * website renders. `owned` shows a checklist of the Pro features the
 * user already has (Pro, Trial); otherwise each row shows the Free value
 * (with usage where capped) next to the Pro value, followed by what
 * every plan includes.
 */
type Props = {
  features: ProFeature[];
  owned?: boolean;
  onForest?: boolean;
};

function freeText(feature: ProFeature): string {
  if (feature.used !== null && feature.limit !== null) {
    return `${feature.used} of ${feature.limit} used`;
  }

  return feature.free;
}

export default function ProFeatureList({ features, owned = false, onForest = false }: Props) {
  const textColor = onForest ? colors.onForest : colors.ink;
  const accent = onForest ? colors.lime : colors.link;
  const subdued = onForest ? colors.onForestMuted : colors.muted;
  const ruleColor = onForest ? colors.onForestMuted : colors.rule;

  const planDifferences = features.filter((feature) => !feature.every_plan);
  const everyPlan = features.filter((feature) => feature.every_plan);

  if (owned) {
    return (
      <View style={styles.list} accessibilityRole="list">
        {planDifferences.map((feature) => (
          <View key={feature.key} style={styles.ownedRow}>
            <Text style={[styles.check, { color: accent }]} accessibilityElementsHidden importantForAccessibility="no">
              ✓
            </Text>
            <Text style={[styles.ownedText, { color: textColor }]}>{feature.pro_summary}</Text>
          </View>
        ))}
      </View>
    );
  }

  return (
    <View style={styles.list}>
      <View accessibilityRole="list">
        {planDifferences.map((feature) => {
          const free = freeText(feature);

          return (
            <View
              key={feature.key}
              style={[styles.row, { borderBottomColor: ruleColor }]}
              accessible
              accessibilityLabel={`${feature.label}. Free: ${free}${feature.at_limit ? ', limit reached' : ''}. Pro: ${feature.pro}.`}
              testID={`pro-feature-${feature.key}`}
            >
              <Text style={[styles.label, { color: textColor }]}>{feature.label}</Text>
              <View style={styles.values}>
                <Text style={[styles.value, { color: subdued }]}>
                  Free: {free}
                  {feature.at_limit ? ' · Limit reached' : ''}
                </Text>
                <Text style={[styles.value, styles.proValue, { color: accent }]}>Pro: {feature.pro}</Text>
              </View>
            </View>
          );
        })}
      </View>

      {everyPlan.length > 0 && (
        <View style={styles.group}>
          <Text style={[styles.groupTitle, { color: subdued }]} accessibilityRole="header">
            On every plan
          </Text>
          <View accessibilityRole="list">
            {everyPlan.map((feature) => (
              <View key={feature.key} style={styles.ownedRow}>
                <Text style={[styles.check, { color: accent }]} accessibilityElementsHidden importantForAccessibility="no">
                  ✓
                </Text>
                <Text style={[styles.ownedText, { color: textColor }]}>{feature.label}</Text>
              </View>
            ))}
          </View>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: 2 },
  row: {
    paddingVertical: 8,
    borderBottomWidth: StyleSheet.hairlineWidth,
    gap: 2,
  },
  label: { fontFamily: fonts.bodyMedium, fontSize: 14, lineHeight: 20 },
  values: { flexDirection: 'row', flexWrap: 'wrap', columnGap: 12 },
  value: { fontFamily: fonts.body, fontSize: 13, lineHeight: 18 },
  proValue: { fontFamily: fonts.bodySemi },
  group: { marginTop: 12, gap: 4 },
  groupTitle: { fontFamily: fonts.monoSemi, fontSize: 11, letterSpacing: 1.6, textTransform: 'uppercase' },
  ownedRow: { flexDirection: 'row', gap: 8, paddingVertical: 3 },
  check: { fontFamily: fonts.bodySemi, fontSize: 15, lineHeight: 21 },
  ownedText: { flex: 1, fontFamily: fonts.body, fontSize: 15, lineHeight: 21 },
});
