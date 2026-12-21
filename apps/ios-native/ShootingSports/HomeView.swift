import SwiftUI

struct HomeView: View {
    @State private var events: [EventCard] = []
    @State private var feed: MeFeedData?
    @State private var feedMeta: MeFeedMeta?
    @State private var loading = true
    @State private var error: String?
    @State private var homeProvince = HomeProvinceStore.load()
    @State private var expandedSections: Set<String> = []
    private let eventCap = 10
    @EnvironmentObject private var navigation: AppNavigation
    @EnvironmentObject private var session: Session
    @EnvironmentObject private var interest: InterestStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                if session.user == nil {
                    interestLanding(showSignIn: true)
                } else if signedInFeedIsEmpty {
                    interestLanding(showSignIn: false)
                } else {
                    signedInHome
                }
            }
        }
        .screenBackground()
        .navigationBarHidden(true)
        .refreshable { await load() }
        .task(id: "\(session.user?.id ?? 0)-\(interest.slug ?? "")-\(homeProvince ?? "")") { await load() }
    }

    /// Home for a signed-in user with no saved matches, no follows and
    /// no personalised sections yet looks like the signed-out landing
    /// so they land on the interest picker, not a stripped-down copy of
    /// the calendar. The sign-in prompt is hidden in that case.
    private var signedInFeedIsEmpty: Bool {
        guard session.user != nil else { return false }
        guard let feed else { return false }
        return feed.saved.isEmpty
            && feed.thisWeekend.isEmpty
            && feed.nearYou.isEmpty
            && feed.next30Days.isEmpty
    }

    @ViewBuilder
    private func interestLanding(showSignIn: Bool) -> some View {
        VStack(alignment: .leading, spacing: 16) {
            HeroBand(
                eyebrow: "The SA register",
                title: "South Africa's shooting calendar",
                subtitle: "Matches, clubs and ranges from trap to PRS, in one place.",
                imageName: "HeroHome",
                photoOpacity: 0.72
            )

            if showSignIn {
                PrimaryButton(title: "Sign in") {
                    session.showLogin = true
                }
                .padding(.horizontal, 20)
            }

            Text("WHAT ARE YOU INTERESTED IN?")
                .font(Brand.display(22))
                .foregroundStyle(Brand.ink)
                .padding(.horizontal, 20)

            ForEach(Interest.allCases) { item in
                Button {
                    if interest.selected == item {
                        interest.clear()
                    } else {
                        interest.choose(item)
                    }
                } label: {
                    ZStack(alignment: .bottomLeading) {
                        Image(item.imageName)
                            .resizable()
                            .scaledToFill()
                            .frame(maxWidth: .infinity)
                            .frame(height: 132)
                            .clipped()
                        LinearGradient(
                            colors: [.clear, Brand.forest.opacity(0.88)],
                            startPoint: .top,
                            endPoint: .bottom
                        )
                        HStack {
                            Text(item.label.uppercased())
                                .font(Brand.display(28))
                                .foregroundStyle(.white)
                            Spacer()
                            if interest.selected == item {
                                Text("SHOWING")
                                    .font(Brand.mono(11, semibold: true))
                                    .foregroundStyle(Brand.lime)
                            }
                        }
                        .padding(16)
                    }
                    .clipShape(RoundedRectangle(cornerRadius: 14))
                    .overlay(
                        RoundedRectangle(cornerRadius: 14)
                            .stroke(interest.selected == item ? Brand.lime : .clear, lineWidth: 3)
                    )
                }
                .buttonStyle(.plain)
                .accessibilityLabel(item.label)
                .padding(.horizontal, 20)
            }

            provinceChips

            eventsBlock(title: "Events happening near you")

            GhostButton(title: "Browse the full calendar") {
                navigation.tab = .calendar
            }
            .padding(.horizontal, 20)
            .padding(.bottom, 24)
        }
    }

    private var signedInHome: some View {
        VStack(alignment: .leading, spacing: 16) {
            HeroBand(
                eyebrow: "Your matches",
                title: session.user?.name ?? "Home",
                subtitle: "Saved matches, clubs and sports you follow, and events near you.",
                imageName: "HeroHome",
                photoOpacity: 0.55
            )

            if loading && feed == nil {
                ProgressView().frame(maxWidth: .infinity).padding(32)
            } else if error != nil && feed == nil {
                ErrorRow(message: "Couldn't load your matches. Pull to refresh.")
                    .padding(.horizontal, 20)
            } else if let feed {
                if feedMeta?.needsProvince == true {
                    ErrorRow(message: "Set your home province on the website so sport follows can show matches near you.")
                        .padding(.horizontal, 20)
                }
                savedCarousel(feed.saved)
                eventSectionWithHero("This weekend", feed.thisWeekend)
                eventSectionWithHero("Events happening near you", feed.nearYou)
                eventSectionWithHero("Next 30 days", feed.next30Days)
            }

            GhostButton(title: "Browse the full calendar") {
                navigation.tab = .calendar
            }
            .padding(.horizontal, 20)
            .padding(.bottom, 24)
        }
    }

    /// Full-width horizontal carousel for saved matches. Each tile is
    /// a MatchHeroCard, which gives saves the biggest visual weight on
    /// Home (DICE / Racemappr pattern).
    @ViewBuilder
    private func savedCarousel(_ events: [EventCard]) -> some View {
        if !events.isEmpty {
            VStack(alignment: .leading, spacing: 10) {
                Text("SAVED")
                    .font(Brand.display(20))
                    .foregroundStyle(Brand.ink)
                    .padding(.horizontal, 20)
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 12) {
                        ForEach(events) { event in
                            NavigationLink(value: AppRoute.match(event.slug)) {
                                MatchHeroCard(event: event)
                                    .frame(width: UIScreen.main.bounds.width - 60)
                            }
                            .buttonStyle(.plain)
                        }
                    }
                    .padding(.horizontal, 20)
                }
            }
        }
    }

    /// Variant of eventSection where the first card renders as a
    /// MatchHeroCard poster and the rest stay as compact MatchRows.
    /// Gives each personalised section one "hero moment".
    @ViewBuilder
    private func eventSectionWithHero(_ title: String, _ rows: [EventCard]) -> some View {
        if !rows.isEmpty {
            VStack(alignment: .leading, spacing: 10) {
                Text(title.uppercased())
                    .font(Brand.display(20))
                    .foregroundStyle(Brand.ink)
                let visible = visibleEvents(title, rows)
                ForEach(Array(visible.enumerated()), id: \.element.id) { index, event in
                    NavigationLink(value: AppRoute.match(event.slug)) {
                        if index == 0 {
                            MatchHeroCard(event: event)
                        } else {
                            MatchRow(event: event)
                        }
                    }
                    .buttonStyle(.plain)
                }
                if rows.count > eventCap && !expandedSections.contains(title) {
                    GhostButton(title: "See more") {
                        expandedSections.insert(title)
                    }
                }
            }
            .padding(.horizontal, 20)
        }
    }

    private var provinceChips: some View {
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
    }

    @ViewBuilder
    private func eventsBlock(title: String) -> some View {
        if loading && events.isEmpty {
            ProgressView().frame(maxWidth: .infinity).padding(32)
        } else if error != nil && events.isEmpty {
            ErrorRow(message: "Couldn't load matches. Pull to refresh, or open the full calendar.")
                .padding(.horizontal, 20)
        } else if events.isEmpty {
            EmptyState(message: "No upcoming matches yet. Pull to refresh.")
        } else {
            if error != nil {
                ErrorRow(message: "Couldn't refresh. Showing matches from before.")
                    .padding(.horizontal, 20)
            }
            eventSection(title, events)
        }
    }

    @ViewBuilder
    private func eventSection(_ title: String, _ rows: [EventCard]) -> some View {
        if !rows.isEmpty {
            VStack(alignment: .leading, spacing: 10) {
                Text(title.uppercased())
                    .font(Brand.display(20))
                    .foregroundStyle(Brand.ink)
                ForEach(visibleEvents(title, rows)) { event in
                    NavigationLink(value: AppRoute.match(event.slug)) {
                        MatchRow(event: event)
                    }
                    .buttonStyle(.plain)
                }
                if rows.count > eventCap && !expandedSections.contains(title) {
                    GhostButton(title: "See more") {
                        expandedSections.insert(title)
                    }
                }
            }
            .padding(.horizontal, 20)
        }
    }

    private func visibleEvents(_ title: String, _ rows: [EventCard]) -> [EventCard] {
        if expandedSections.contains(title) || rows.count <= eventCap {
            return rows
        }
        return Array(rows.prefix(eventCap))
    }

    private func setProvince(_ slug: String?) {
        homeProvince = slug
        HomeProvinceStore.save(slug)
        expandedSections.removeAll()
        Task { await load() }
    }

    private func load() async {
        error = nil
        if session.user != nil {
            if feed == nil { loading = true }
            do {
                let response = try await ShootingSportsAPI.feed()
                feed = response.data
                feedMeta = response.meta
                let personalEmpty = response.data.saved.isEmpty
                    && response.data.thisWeekend.isEmpty
                    && response.data.nearYou.isEmpty
                    && response.data.next30Days.isEmpty
                if personalEmpty {
                    try await loadPublicEvents()
                }
            } catch {
                self.error = error.localizedDescription
            }
            loading = false
            return
        }

        feed = nil
        if events.isEmpty { loading = true }
        do {
            try await loadPublicEvents()
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }

    private func loadPublicEvents() async throws {
        var query = EventQuery()
        query.province = homeProvince
        query.family = interest.selected?.queryFamily
        query.discipline = interest.selected?.queryDiscipline
        let response = try await ShootingSportsAPI.events(limit: 60, filters: query)
        events = response.data
    }
}
