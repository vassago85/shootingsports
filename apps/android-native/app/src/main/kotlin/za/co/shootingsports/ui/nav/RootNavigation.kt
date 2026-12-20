package za.co.shootingsports.ui.nav

import androidx.compose.foundation.layout.WindowInsets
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
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import androidx.navigation.navDeepLink
import androidx.navigation.navigation
import za.co.shootingsports.R
import za.co.shootingsports.ui.calendar.CalendarScreen
import za.co.shootingsports.ui.club.ClubDetailScreen
import za.co.shootingsports.ui.find.FindScreen
import za.co.shootingsports.ui.home.HomeScreen
import za.co.shootingsports.ui.login.LoginScreen
import za.co.shootingsports.ui.match.MatchDetailScreen
import za.co.shootingsports.ui.me.AttendanceLogScreen
import za.co.shootingsports.ui.me.EnquiriesScreen
import za.co.shootingsports.ui.me.ManagedEntriesScreen
import za.co.shootingsports.ui.me.MeScreen
import za.co.shootingsports.ui.range.RangeDetailScreen
import za.co.shootingsports.ui.supplier.SupplierDetailScreen
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime
import za.co.shootingsports.ui.theme.OnForestMuted

/**
 * Root scaffold: forest bottom navigation + per-tab nested
 * [NavHost]. Each tab keeps its own back stack so that opening a
 * match from Home → Match detail → back lands on Home, and switching
 * away and back preserves scroll/filter state via Navigation's
 * `saveState`.
 *
 * App Link deep links are declared on the tab destinations that own
 * those URLs:
 *   • https://shootingsports.co.za/matches/<slug>    → match detail (home stack)
 *   • https://shootingsports.co.za/calendar?…        → calendar tab
 *   • https://shootingsports.co.za/clubs|ranges      → find tab
 * The Android manifest enables `autoVerify` for these patterns.
 *
 * Login is a full-screen destination (not a tab), reached from the Me
 * tab's signed-out CTA and from the Match Detail's "Sign in to save
 * matches" ghost button.
 */

private const val HOME_TAB = "home_tab"
private const val CALENDAR_TAB = "calendar_tab"
private const val FIND_TAB = "find_tab"
private const val ME_TAB = "me_tab"

private const val HOME_ROOT = "home/root"
private const val CALENDAR_ROOT = "calendar/root"
private const val FIND_ROOT = "find/root"
private const val ME_ROOT = "me/root"

private const val LOGIN_ROUTE = "login"
private const val MATCH_DETAIL_ROUTE = "match/{slug}"
private const val CLUB_DETAIL_ROUTE = "club/{slug}"
private const val RANGE_DETAIL_ROUTE = "range/{slug}"
private const val SUPPLIER_DETAIL_ROUTE = "supplier/{slug}"

private data class Tab(
    val tabRoute: String,
    val startRoute: String,
    val labelRes: Int,
    val icon: ImageVector,
    val iconSelected: ImageVector
)

private val Tabs = listOf(
    Tab(HOME_TAB, HOME_ROOT, R.string.tab_home, Icons.Outlined.Home, Icons.Rounded.Home),
    Tab(CALENDAR_TAB, CALENDAR_ROOT, R.string.tab_calendar, Icons.Outlined.CalendarMonth, Icons.Rounded.CalendarMonth),
    Tab(FIND_TAB, FIND_ROOT, R.string.tab_find, Icons.Outlined.Search, Icons.Rounded.Search),
    Tab(ME_TAB, ME_ROOT, R.string.tab_me, Icons.Outlined.Person, Icons.Rounded.Person)
)

@Composable
fun RootNavigation() {
    val navController = rememberNavController()
    val currentBackStackEntry by navController.currentBackStackEntryAsState()
    val currentDestination = currentBackStackEntry?.destination
    val showBottomBar = Tabs.any { tab ->
        currentDestination?.hierarchy?.any { it.route == tab.tabRoute } == true
    }

    Scaffold(
        // Screens handle their own top inset — HeroBand paints Forest
        // behind the status bar via statusBarsPadding() on its inner
        // Column. Only the bottom inset (the NavigationBar's own
        // height) comes through innerPadding.
        contentWindowInsets = WindowInsets(0, 0, 0, 0),
        bottomBar = {
            if (showBottomBar) {
                NavigationBar(containerColor = Forest) {
                    Tabs.forEach { tab ->
                        val selected = currentDestination?.hierarchy
                            ?.any { it.route == tab.tabRoute } == true
                        NavigationBarItem(
                            selected = selected,
                            onClick = {
                                navController.navigate(tab.tabRoute) {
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
        }
    ) { innerPadding ->
        NavHost(
            navController = navController,
            startDestination = HOME_TAB,
            modifier = Modifier.padding(innerPadding)
        ) {
            homeGraph(navController)
            calendarGraph(navController)
            findGraph(navController)
            meGraph(navController)

            composable(LOGIN_ROUTE) {
                LoginScreen(onSignedIn = { navController.popBackStack() })
            }

            composable(
                MATCH_DETAIL_ROUTE,
                arguments = listOf(navArgument("slug") { type = NavType.StringType }),
                deepLinks = listOf(
                    navDeepLink { uriPattern = "https://shootingsports.co.za/matches/{slug}" },
                    navDeepLink { uriPattern = "http://shootingsports.co.za/matches/{slug}" }
                )
            ) { entry ->
                val slug = entry.arguments?.getString("slug").orEmpty()
                MatchDetailScreen(
                    slug = slug,
                    onBack = { navController.popBackStack() },
                    onSignIn = { navController.navigate(LOGIN_ROUTE) },
                    onOpenClub = { s -> navController.navigateClub(s) },
                    onOpenRange = { s -> navController.navigateRange(s) }
                )
            }

            composable(
                SUPPLIER_DETAIL_ROUTE,
                arguments = listOf(navArgument("slug") { type = NavType.StringType }),
                deepLinks = listOf(
                    // Public supplier page is singular /supplier/{slug};
                    // /suppliers/{category} is the category index and
                    // must not be claimed as a supplier detail link.
                    navDeepLink { uriPattern = "https://shootingsports.co.za/supplier/{slug}" },
                    navDeepLink { uriPattern = "http://shootingsports.co.za/supplier/{slug}" }
                )
            ) { entry ->
                SupplierDetailScreen(
                    slug = entry.arguments?.getString("slug").orEmpty(),
                    onBack = { navController.popBackStack() }
                )
            }

            composable(
                CLUB_DETAIL_ROUTE,
                arguments = listOf(navArgument("slug") { type = NavType.StringType }),
                deepLinks = listOf(
                    navDeepLink { uriPattern = "https://shootingsports.co.za/clubs/{slug}" },
                    navDeepLink { uriPattern = "http://shootingsports.co.za/clubs/{slug}" }
                )
            ) { entry ->
                ClubDetailScreen(
                    slug = entry.arguments?.getString("slug").orEmpty(),
                    onBack = { navController.popBackStack() }
                )
            }

            composable(
                RANGE_DETAIL_ROUTE,
                arguments = listOf(navArgument("slug") { type = NavType.StringType }),
                deepLinks = listOf(
                    navDeepLink { uriPattern = "https://shootingsports.co.za/ranges/{slug}" },
                    navDeepLink { uriPattern = "http://shootingsports.co.za/ranges/{slug}" }
                )
            ) { entry ->
                RangeDetailScreen(
                    slug = entry.arguments?.getString("slug").orEmpty(),
                    onBack = { navController.popBackStack() },
                    onOpenMatch = { s -> navController.navigateMatch(s) }
                )
            }
        }
    }
}

private fun androidx.navigation.NavGraphBuilder.homeGraph(nav: NavHostController) {
    navigation(startDestination = HOME_ROOT, route = HOME_TAB) {
        composable(HOME_ROOT) {
            HomeScreen(
                onOpenMatch = { slug -> nav.navigateMatch(slug) },
                onOpenCalendar = { province, date -> nav.navigateCalendar(province, date) },
                onSignIn = { nav.navigate(LOGIN_ROUTE) },
                onOpenFind = { nav.navigate(FIND_TAB) }
            )
        }
    }
}

private fun androidx.navigation.NavGraphBuilder.calendarGraph(nav: NavHostController) {
    navigation(
        startDestination = "calendar/list?province={province}&date={date}&venue={venue}&venueName={venueName}",
        route = CALENDAR_TAB
    ) {
        composable(
            route = "calendar/list?province={province}&date={date}&venue={venue}&venueName={venueName}",
            arguments = listOf(
                navArgument("province") { type = NavType.StringType; nullable = true; defaultValue = null },
                navArgument("date") { type = NavType.StringType; nullable = true; defaultValue = null },
                navArgument("venue") { type = NavType.StringType; nullable = true; defaultValue = null },
                navArgument("venueName") { type = NavType.StringType; nullable = true; defaultValue = null }
            ),
            deepLinks = listOf(
                navDeepLink { uriPattern = "https://shootingsports.co.za/calendar?province={province}" },
                navDeepLink { uriPattern = "https://shootingsports.co.za/calendar" }
            )
        ) { entry ->
            CalendarScreen(
                onOpenMatch = { slug -> nav.navigateMatch(slug) },
                initialProvince = entry.arguments?.getString("province"),
                initialDate = entry.arguments?.getString("date"),
                initialVenue = entry.arguments?.getString("venue"),
                initialVenueName = entry.arguments?.getString("venueName")
            )
        }
    }
}

private fun androidx.navigation.NavGraphBuilder.findGraph(nav: NavHostController) {
    navigation(startDestination = FIND_ROOT, route = FIND_TAB) {
        composable(
            FIND_ROOT,
            deepLinks = listOf(
                navDeepLink { uriPattern = "https://shootingsports.co.za/clubs" },
                navDeepLink { uriPattern = "https://shootingsports.co.za/ranges" }
            )
        ) {
            FindScreen(
                onOpenCalendarForVenue = { slug, name, province ->
                    nav.navigateCalendar(province = province, date = null, venue = slug, venueName = name)
                },
                onOpenClub = { slug -> nav.navigateClub(slug) },
                onOpenRange = { slug -> nav.navigateRange(slug) },
                onOpenSupplier = { slug -> nav.navigateSupplier(slug) }
            )
        }
    }
}

private fun androidx.navigation.NavGraphBuilder.meGraph(nav: NavHostController) {
    navigation(startDestination = ME_ROOT, route = ME_TAB) {
        composable(ME_ROOT) {
            MeScreen(
                onSignIn = { nav.navigate(LOGIN_ROUTE) },
                onOpenMatch = { slug -> nav.navigateMatch(slug) },
                onOpenEntries = { eventId -> nav.navigate("me/entries/$eventId") },
                onOpenEnquiries = { nav.navigate("me/enquiries") },
                onOpenLog = { nav.navigate("me/log") }
            )
        }
        composable(
            route = "me/entries/{eventId}",
            arguments = listOf(navArgument("eventId") { type = NavType.IntType })
        ) { entry ->
            ManagedEntriesScreen(
                eventId = entry.arguments?.getInt("eventId") ?: 0,
                onBack = { nav.popBackStack() }
            )
        }
        composable("me/enquiries") {
            EnquiriesScreen(onBack = { nav.popBackStack() })
        }
        composable("me/log") {
            AttendanceLogScreen(
                onBack = { nav.popBackStack() },
                onOpenMatch = { slug -> nav.navigateMatch(slug) }
            )
        }
    }
}

private fun NavHostController.navigateMatch(slug: String) {
    navigate("match/$slug") { launchSingleTop = true }
}

private fun NavHostController.navigateSupplier(slug: String) {
    navigate("supplier/$slug") { launchSingleTop = true }
}

private fun NavHostController.navigateClub(slug: String) {
    navigate("club/$slug") { launchSingleTop = true }
}

private fun NavHostController.navigateRange(slug: String) {
    navigate("range/$slug") { launchSingleTop = true }
}

private fun NavHostController.navigateCalendar(
    province: String?,
    date: String?,
    venue: String? = null,
    venueName: String? = null
) {
    val query = buildString {
        append("?province=").append(province.orEmpty())
        append("&date=").append(date.orEmpty())
        append("&venue=").append(venue.orEmpty())
        append("&venueName=").append(venueName.orEmpty())
    }
    navigate("calendar/list$query") {
        popUpTo(graph.findStartDestination().id) { saveState = true }
        launchSingleTop = true
        restoreState = true
    }
}
