import SwiftUI
import UIKit

enum AppRoute: Hashable {
    case match(String)
    case club(String)
    case range(String)
    case supplier(String)
}

struct CalendarHandoff: Equatable {
    var province: String?
    var venue: String?
    var venueName: String?
}

@MainActor
final class AppNavigation: ObservableObject {
    @Published var tab: Tab = .home
    @Published var homePath = NavigationPath()
    @Published var calendarPath = NavigationPath()
    @Published var findPath = NavigationPath()
    @Published var calendarHandoff = CalendarHandoff()

    enum Tab: Hashable {
        case home, calendar, find, me
    }
}

struct RootView: View {
    @EnvironmentObject private var session: Session
    @EnvironmentObject private var interest: InterestStore
    @StateObject private var navigation = AppNavigation()

    private var showInterestPicker: Bool {
        session.user == nil && !session.showLogin && (interest.slug == nil || interest.isChoosing)
    }

    var body: some View {
        TabView(selection: $navigation.tab) {
            NavigationStack(path: $navigation.homePath) {
                HomeView()
                    .navigationDestination(for: AppRoute.self, destination: destination)
            }
            .tabItem { Label("Home", systemImage: "house") }
            .tag(AppNavigation.Tab.home)

            NavigationStack(path: $navigation.calendarPath) {
                CalendarView()
                    .navigationDestination(for: AppRoute.self, destination: destination)
            }
            .tabItem { Label("Calendar", systemImage: "calendar") }
            .tag(AppNavigation.Tab.calendar)

            NavigationStack(path: $navigation.findPath) {
                FindView()
                    .navigationDestination(for: AppRoute.self, destination: destination)
            }
            .tabItem { Label("Find", systemImage: "magnifyingglass") }
            .tag(AppNavigation.Tab.find)

            NavigationStack {
                MeView()
                    .navigationDestination(for: AppRoute.self, destination: destination)
            }
            .tabItem { Label("Me", systemImage: "person") }
            .tag(AppNavigation.Tab.me)
        }
        .environmentObject(navigation)
        .tint(Brand.lime)
        .onAppear(perform: styleTabBar)
        .fullScreenCover(isPresented: Binding(
            get: { showInterestPicker },
            set: { presented in
                if !presented { interest.isChoosing = false }
            }
        )) {
            InterestView()
                .environmentObject(session)
                .environmentObject(interest)
        }
        .fullScreenCover(isPresented: $session.showLogin) {
            LoginView()
                .environmentObject(session)
        }
        .onOpenURL(perform: open)
    }

    @ViewBuilder
    private func destination(_ route: AppRoute) -> some View {
        switch route {
        case .match(let slug):
            MatchDetailView(slug: slug)
        case .club(let slug):
            ClubDetailView(slug: slug)
        case .range(let slug):
            RangeDetailView(slug: slug)
        case .supplier(let slug):
            SupplierDetailView(slug: slug)
        }
    }

    private func open(_ url: URL) {
        let parts = url.path.split(separator: "/").map(String.init)
        guard let first = parts.first else { return }
        switch first {
        case "matches", "events":
            navigation.tab = .home
            if parts.count > 1 {
                navigation.homePath.append(AppRoute.match(parts[1]))
            }
        case "calendar":
            navigation.tab = .calendar
        case "clubs":
            navigation.tab = .find
            if parts.count > 1 {
                navigation.findPath.append(AppRoute.club(parts[1]))
            }
        case "ranges":
            navigation.tab = .find
            if parts.count > 1 {
                navigation.findPath.append(AppRoute.range(parts[1]))
            }
        case "supplier":
            navigation.tab = .find
            if parts.count > 1 {
                navigation.findPath.append(AppRoute.supplier(parts[1]))
            }
        default:
            break
        }
    }

    private func styleTabBar() {
        let appearance = UITabBarAppearance()
        appearance.configureWithOpaqueBackground()
        appearance.backgroundColor = UIColor(red: 14 / 255, green: 51 / 255, blue: 40 / 255, alpha: 1)
        let lime = UIColor(red: 197 / 255, green: 224 / 255, blue: 122 / 255, alpha: 1)
        let muted = UIColor.white.withAlphaComponent(0.72)
        appearance.stackedLayoutAppearance.selected.iconColor = lime
        appearance.stackedLayoutAppearance.selected.titleTextAttributes = [.foregroundColor: lime]
        appearance.stackedLayoutAppearance.normal.iconColor = muted
        appearance.stackedLayoutAppearance.normal.titleTextAttributes = [.foregroundColor: muted]
        UITabBar.appearance().standardAppearance = appearance
        UITabBar.appearance().scrollEdgeAppearance = appearance
    }
}
