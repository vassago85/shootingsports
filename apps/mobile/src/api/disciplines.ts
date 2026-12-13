import { apiFetch } from './client';

/**
 * Discipline shape returned by `GET /api/v1/disciplines`. Mirrors
 * `App\Http\Resources\Api\V1\DisciplineResource`.
 *
 * `family` is the firearm family (rifle / handgun / shotgun / airgun /
 * multi) that groups chip rows on Calendar. `upcoming_count` is used
 * to hide empty disciplines from the filter row so the user never sees
 * a chip that would return zero matches.
 */
export type Discipline = {
  id: number;
  slug: string;
  /**
   * The discipline's own name (e.g. "PR22 Rimfire", "PRS"). Always
   * the specific label a shooter would recognise on the day — the
   * mobile card, the filter chip, and the website event page all
   * show this string. Keep grouping work separate under `family` /
   * `family_label`.
   */
  name: string;
  /**
   * Rolled-up parent label (e.g. "Precision Rifle" for both "PRS" and
   * "PR22 Rimfire"). Use only where a denser surface needs to show
   * one row per family instead of one per discipline — the dense
   * MatchRow and the detail header should use `name`.
   */
  display_name: string;
  family: string | null;
  family_label: string | null;
  short_blurb: string | null;
  parent_id: number | null;
  upcoming_count: number;
  /** Same picture the website shows for this sport. Absent on older servers. */
  photo_url?: string | null;
  /** True when `photo_url` is one of our AI photos (show "Illustrative photo"). */
  photo_is_illustrative?: boolean;
  url: string;
};

/**
 * The busiest sports that have a photo, for the Home "Explore by
 * sport" tiles. Ties keep the API's sort order.
 */
export function featuredSports(all: Discipline[], limit = 4): Discipline[] {
  return all
    .filter((d) => d.upcoming_count > 0 && typeof d.photo_url === 'string' && d.photo_url.length > 0)
    .map((d, index) => ({ d, index }))
    .sort((a, b) => b.d.upcoming_count - a.d.upcoming_count || a.index - b.index)
    .slice(0, limit)
    .map(({ d }) => d);
}

/**
 * Fetch top-level (parent-null) disciplines. Only the "active" set
 * (ones with at least 1 upcoming match) is useful for the Calendar
 * chip row — call `activeDisciplines()` for that filtered view.
 */
export async function listDisciplines(): Promise<Discipline[]> {
  const response = await apiFetch<{ data: Discipline[] }>('/disciplines', {
    auth: false,
  });
  return response.data;
}

/**
 * Disciplines with at least one upcoming match, grouped so the
 * Calendar can show only families and disciplines that will actually
 * return results. Preserves the sort order from the API (which uses
 * `sort_order` server-side).
 */
export function activeDisciplines(all: Discipline[]): Discipline[] {
  return all.filter((d) => d.upcoming_count > 0);
}

/**
 * Fixed display order for the discipline family headers inside the
 * Calendar Filters sheet and the Find Sports tiles. Mirrors the
 * FAMILIES order used on the inline family chip row so every
 * surface reads left-to-right in the same sequence.
 */
export const DISCIPLINE_FAMILY_ORDER: ReadonlyArray<{
  key: string;
  label: string;
}> = [
  { key: 'rifle', label: 'Rifle' },
  { key: 'handgun', label: 'Handgun' },
  { key: 'shotgun', label: 'Shotgun' },
  { key: 'airgun', label: 'Airgun' },
  { key: 'multi', label: 'Multi' },
];

export type DisciplineGroup = {
  key: string;
  label: string;
  disciplines: Discipline[];
};

/**
 * Bucket disciplines under their family header. Shown unconditionally
 * in the Calendar Filters sheet so the user can see every option at
 * once without first having to narrow the family chip row outside the
 * sheet. Families with no disciplines are omitted so empty headers
 * never render.
 */
export function groupDisciplinesByFamily(
  disciplines: Discipline[],
): DisciplineGroup[] {
  const byFamily = new Map<string, Discipline[]>();

  for (const d of disciplines) {
    const key = d.family ?? 'other';
    const bucket = byFamily.get(key) ?? [];
    bucket.push(d);
    byFamily.set(key, bucket);
  }

  const groups = DISCIPLINE_FAMILY_ORDER.filter(
    (f) => (byFamily.get(f.key) ?? []).length > 0,
  ).map((f) => ({
    key: f.key,
    label: f.label,
    disciplines: byFamily.get(f.key) ?? [],
  }));

  const other = byFamily.get('other') ?? [];
  if (other.length > 0) {
    groups.push({ key: 'other', label: 'Other', disciplines: other });
  }

  return groups;
}
