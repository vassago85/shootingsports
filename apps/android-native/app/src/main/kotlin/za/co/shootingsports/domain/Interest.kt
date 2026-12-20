package za.co.shootingsports.domain

import androidx.annotation.DrawableRes
import za.co.shootingsports.R

enum class Interest(
    val slug: String,
    val label: String,
    @DrawableRes val imageRes: Int,
    val queryFamily: String?,
    val queryDiscipline: String?
) {
    HANDGUN("handgun", "Handgun", R.drawable.interest_handgun, "handgun", null),
    BOLT_ACTION("bolt-action-rifle", "Bolt-action rifle", R.drawable.interest_bolt_action, "bolt-action-rifle", null),
    SELF_LOADING("self-loading-rifle", "Self-loading rifle", R.drawable.interest_self_loading, "self-loading-rifle", null),
    SHOTGUN("shotgun", "Shotgun", R.drawable.interest_shotgun, "shotgun", null),
    AIR_RIFLE("air-rifle", "Air rifle", R.drawable.interest_air_rifle, "air-rifle", null),
    MULTIGUN("multigun", "Multigun", R.drawable.interest_multigun, null, "multigun");

    companion object {
        fun fromSlug(slug: String?): Interest? = entries.firstOrNull { it.slug == slug }
    }
}
