package com.shootingsports.android.ui.nav

import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material.icons.rounded.CalendarMonth
import androidx.compose.material.icons.rounded.Home
import androidx.compose.material.icons.rounded.Person
import androidx.compose.material.icons.rounded.Search
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.navigation.NavDestination.Companion.hierarchy
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController

import com.shootingsports.android.R
import com.shootingsports.android.ui.calendar.CalendarPlaceholder
import com.shootingsports.android.ui.find.FindPlaceholder
import com.shootingsports.android.ui.home.HomePlaceholder
import com.shootingsports.android.ui.me.MePlaceholder
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.OnForestMuted

/**
 * Root scaffold: forest bottom navigation + per-tab `NavHost` entry.
 *
 * BUILD_SPEC §3.1 pins the four tabs (Home, Calendar, Find, Me), the
 * forest bar colour, and the lime active tint. Each tab's inner
 * screens — and the login modal, match detail, etc. — nest below their
 * tab destination in a follow-up step so back behaviour stays scoped
 * to the current tab, matching iOS.
 */

private data class Tab(
    val route: String,
    val labelRes: Int,
    val icon: ImageVector,
    val iconSelected: ImageVector
)

private val Tabs = listOf(
    Tab("home", R.string.tab_home, Icons.Outlined.Home, Icons.Rounded.Home),
    Tab("calendar", R.string.tab_calendar, Icons.Outlined.CalendarMonth, Icons.Rounded.CalendarMonth),
    Tab("find", R.string.tab_find, Icons.Outlined.Search, Icons.Rounded.Search),
    Tab("me", R.string.tab_me, Icons.Outlined.Person, Icons.Rounded.Person)
)

@Composable
fun RootScaffold() {
    val navController = rememberNavController()
    val currentBackStackEntry by navController.currentBackStackEntryAsState()
    val currentDestination = currentBackStackEntry?.destination

    Scaffold(
        bottomBar = {
            NavigationBar(containerColor = Forest) {
                Tabs.forEach { tab ->
                    val selected =
                        currentDestination?.hierarchy?.any { it.route == tab.route } == true
                    NavigationBarItem(
                        selected = selected,
                        onClick = {
                            navController.navigate(tab.route) {
                                popUpTo(navController.graph.findStartDestination().id) {
                                    saveState = true
                                }
                                launchSingleTop = true
                                restoreState = true
                            }
                        },
                        icon = {
                            Icon(
                                imageVector = if (selected) tab.iconSelected else tab.icon,
                                contentDescription = null
                            )
                        },
                        label = { Text(stringResource(tab.labelRes)) },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = Lime,
                            selectedTextColor = Lime,
                            unselectedIconColor = OnForestMuted,
                            unselectedTextColor = OnForestMuted,
                            indicatorColor = Forest
                        )
                    )
                }
            }
        }
    ) { innerPadding ->
        NavHost(
            navController = navController,
            startDestination = "home",
            modifier = Modifier.padding(innerPadding)
        ) {
            composable("home") { HomePlaceholder() }
            composable("calendar") { CalendarPlaceholder() }
            composable("find") { FindPlaceholder() }
            composable("me") { MePlaceholder() }
        }
    }
}
