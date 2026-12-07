package za.co.shootingsports.domain

/**
 * Supplier categories for the Find > Shops category filter.
 *
 * `slug` matches `App\Enums\ProviderCategory` on the API, so it can be
 * passed straight into GET /api/v1/providers?category=.
 *
 * Distributor is deliberately omitted — distributors are advertising
 * accounts, not shopping destinations, and are already excluded by
 * the backend's `scopeListed()` on the index endpoint.
 *
 * Mirrors apps/mobile/src/api/provider-categories.ts.
 */
data class ProviderCategory(val slug: String, val label: String)

object ProviderCategories {
    val ALL: List<ProviderCategory> = listOf(
        ProviderCategory("gunsmith", "Gunsmith"),
        ProviderCategory("dealer", "Dealer"),
        ProviderCategory("instructor", "Instructor"),
        ProviderCategory("reloading_components", "Reloading"),
        ProviderCategory("ammunition", "Ammunition"),
        ProviderCategory("optics", "Optics"),
        ProviderCategory("chassis_stocks", "Chassis & stocks"),
        ProviderCategory("ballistics_electronics", "Ballistics"),
        ProviderCategory("range_equipment", "Range equipment"),
        ProviderCategory("safes_storage", "Safes & storage"),
        ProviderCategory("transport", "Transport"),
        ProviderCategory("insurance", "Insurance")
    )

    fun bySlug(slug: String?): ProviderCategory? = ALL.firstOrNull { it.slug == slug }
}
