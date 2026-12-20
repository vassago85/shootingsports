import SwiftUI

struct HomeView: View {
    @State private var events: [EventCard] = []
    @State private var buckets = EventBuckets(weekend: [], next30: [], all: [])
    @State private var loading = true
    @State private var error: String?
    @State private var homeProvince = HomeProvinceStore.load()
    @EnvironmentObject private var navigation: AppNavigation
    @EnvironmentObject private var session: Session
    @EnvironmentObject private var interest: InterestStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                HeroBand(eyebrow: "National calendar", title: "Upcoming matches", imageName: "HeroHome")

                if session.user == nil, let selected = interest.selected {
                    HStack {
                        FilterChip(title: selected.label, selected: true) {
                            interest.askAgain()
                        }
                        Spacer()
                    }
                    .padding(.horizontal, 20)
                }

                ScrollView(.horizontal, showsIndicators: false) {
                    HStack {
                        FilterChip(title: "All provinces", selected: homeProvince == nil) {
                            setProvince(nil)
                        }
                        ForEach(Provinces.all) { province in
                            FilterChip(title: province.name, selected: homeProvince == province.slug) {
                                setProvince(province.slug)
                            }
                        }
                    }
                    .padding(.horizontal, 20)
                }

                if loading && events.isEmpty {
                    ProgressView().frame(maxWidth: .infinity).padding(32)
                } else if error != nil && events.isEmpty {
                    ErrorRow(message: "Couldn't load matches. Pull to refresh, or open the full calendar.")
                        .padding(.horizontal, 20)
                    GhostButton(title: "Browse the full calendar") {
                        navigation.tab = .calendar
                    }
                    .padding(.horizontal, 20)
                } else if events.isEmpty {
                    EmptyState(message: "No upcoming matches yet. Pull to refresh.")
                } else {
                    if error != nil {
                        ErrorRow(message: "Couldn't refresh. Showing matches from before.")
                            .padding(.horizontal, 20)
                    }
                    section("This weekend", buckets.weekend)
                    section("Next 30 days", buckets.next30)
                    section("All upcoming", buckets.all)
                }

                GhostButton(title: "Browse the full calendar") {
                    navigation.tab = .calendar
                }
                .padding(.horizontal, 20)
                .padding(.bottom, 24)
            }
        }
        .screenBackground()
        .navigationBarHidden(true)
        .refreshable { await load() }
        .task(id: "\(session.user?.id ?? 0)-\(interest.slug ?? "")") { await load() }
    }

    @ViewBuilder
    private func section(_ title: String, _ rows: [EventCard]) -> some View {
        if !rows.isEmpty {
            VStack(alignment: .leading, spacing: 10) {
                Text(title.uppercased())
                    .font(Brand.display(20))
                    .foregroundStyle(Brand.ink)
                ForEach(rows) { event in
                    NavigationLink(value: AppRoute.match(event.slug)) {
                        MatchRow(event: event)
                    }
                    .buttonStyle(.plain)
                }
            }
            .padding(.horizontal, 20)
        }
    }

    private func setProvince(_ slug: String?) {
        homeProvince = slug
        HomeProvinceStore.save(slug)
        Task { await load() }
    }

    private func load() async {
        if events.isEmpty { loading = true }
        error = nil
        do {
            var query = EventQuery()
            query.province = homeProvince
            if session.user == nil {
                query.family = interest.selected?.queryFamily
            }
            let response = try await ShootingSportsAPI.events(limit: 60, filters: query)
            events = response.data
            buckets = EventBucketing.bucket(response.data)
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }
}
