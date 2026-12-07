package com.shootingsports.android.ui.util

import androidx.annotation.DrawableRes
import com.shootingsports.android.R

/**
 * Mapping between the Laravel App\Support\PageHeroes page keys and
 * the bundled hero JPEGs under res/drawable-nodpi/hero_*.jpg.
 *
 * The web site renders these over the forest HeroBand at 18% opacity;
 * the native app does the same by passing [heroResFor] into
 * [com.shootingsports.android.ui.components.HeroBand].
 */
enum class HeroPage(@DrawableRes val resId: Int) {
    Home(R.drawable.hero_home),
    Calendar(R.drawable.hero_sports),
    Sports(R.drawable.hero_sports),
    Clubs(R.drawable.hero_clubs),
    Ranges(R.drawable.hero_ranges),
    Industry(R.drawable.hero_industry),
    Search(R.drawable.hero_search)
}
