package com.shootingsports.android.domain

/**
 * The nine South African provinces, in the order the website's
 * filter uses. These are hard-coded on purpose — the set is fixed
 * by the Constitution and does not need a round-trip to the API every
 * time the Calendar renders.
 *
 * `slug` matches `venues.province_slug` on the API, so it can be
 * passed straight into GET /api/v1/events?province=.
 *
 * Mirrors apps/mobile/src/api/provinces.ts.
 */
data class Province(val slug: String, val name: String, val short: String)

object Provinces {
    val ALL: List<Province> = listOf(
        Province("eastern-cape", "Eastern Cape", "EC"),
        Province("free-state", "Free State", "FS"),
        Province("gauteng", "Gauteng", "GP"),
        Province("kwazulu-natal", "KwaZulu-Natal", "KZN"),
        Province("limpopo", "Limpopo", "LP"),
        Province("mpumalanga", "Mpumalanga", "MP"),
        Province("northern-cape", "Northern Cape", "NC"),
        Province("north-west", "North West", "NW"),
        Province("western-cape", "Western Cape", "WC")
    )

    fun bySlug(slug: String?): Province? = ALL.firstOrNull { it.slug == slug }

    /**
     * Resolve a province slug to its display name. Returns the slug
     * humanised ("western-cape" → "Western Cape") when it isn't one
     * of the known provinces, so a stale deep link never breaks UI.
     */
    fun nameFromSlug(slug: String): String {
        val match = bySlug(slug)
        if (match != null) {
            return match.name
        }
        return slug.split('-').joinToString(" ") { part ->
            part.replaceFirstChar { it.uppercaseChar() }
        }
    }
}
