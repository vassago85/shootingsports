import SwiftUI

struct CalendarFilters: Equatable {
    var family = "all"
    var discipline: String?
    var province: String?
    var dateRange: DateRangeChoice = .any
    var novice = false
}

struct CalendarView: View {
    @EnvironmentObject private var navigation: AppNavigation
    @EnvironmentObject private var session: Session
    @EnvironmentObject private var interest: InterestStore
    @State private var filters = CalendarFilters()
    @State private var events: [EventCard] = []
    @State private var disciplines: [Discipline] = []
    @State private var loading = true
    @State private var error: String?
    @State private var sheetOpen = false

    var body: some View {
        VStack(spacing: 0) {
            HeroBand(eyebrow: "National calendar", title: "Calendar", imageName: "HeroSports")
            ScrollView(.horizontal, showsIndicators: false) {
                HStack {
                    FilterChip(title: filterChipTitle, selected: hasActiveFilters) {
                        sheetOpen = true
                    }
                    if let province = activeProvince {
                        FilterChip(title: Provinces.name(for: province) ?? province, selected: true) {
                            filters.province = nil
                            navigation.calendarHandoff.province = nil
                        }
                    }
                    if let venue = navigation.calendarHandoff.venueName {
                        FilterChip(title: venue, selected: true) {
                            navigation.calendarHandoff.venue = nil
                            navigation.calendarHandoff.venueName = nil
                        }
                    }
                }
                .padding(.horizontal, 20)
                .padding(.vertical, 10)
            }
            .background(Brand.card)

            if loading && events.isEmpty {
                ProgressView().frame(maxWidth: .infinity, maxHeight: .infinity)
            } else if error != nil && events.isEmpty {
                ErrorRow(message: "Couldn't load the calendar. Pull to refresh.")
                    .padding(20)
                Spacer()
            } else if events.isEmpty {
                EmptyState(message: hasActiveFilters
                    ? "No matches match your filters."
                    : "No upcoming matches yet. Pull to refresh.")
                if hasActiveFilters {
                    GhostButton(title: "Clear filters") {
                        filters = CalendarFilters()
                        navigation.calendarHandoff = CalendarHandoff()
                    }
                    .padding(.horizontal, 20)
                }
                Spacer()
            } else {
                ScrollView {
                    LazyVStack(alignment: .leading, spacing: 10) {
                        ForEach(grouped, id: \.month) { group in
                            Text(group.month.uppercased())
                                .font(Brand.mono(12, semibold: true))
                                .foregroundStyle(Brand.link)
                                .padding(.top, 8)
                            ForEach(group.events) { event in
                                NavigationLink(value: AppRoute.match(event.slug)) {
                                    MatchRow(event: event)
                                }
                                .buttonStyle(.plain)
                            }
                        }
                    }
                    .padding(20)
                }
                .refreshable { await load() }
            }
        }
        .screenBackground()
        .navigationBarHidden(true)
        .sheet(isPresented: $sheetOpen) { filterSheet }
        .task {
            applyGuestInterest()
            await loadDisciplines()
            await load()
        }
        .onChange(of: filters) { _, _ in Task { await load() } }
        .onChange(of: navigation.calendarHandoff) { _, _ in Task { await load() } }
        .onChange(of: interest.slug) { _, _ in
            applyGuestInterest()
            Task { await load() }
        }
    }

    private var grouped: [(month: String, events: [EventCard])] {
        var order: [String] = []
        var map: [String: [EventCard]] = [:]
        let formatter = DateFormatter()
        formatter.timeZone = EventBucketing.johannesburg
        formatter.dateFormat = "MMMM yyyy"
        for event in events {
            let key: String
            if let date = EventBucketing.parse(event.startsAt) {
                key = formatter.string(from: date)
            } else {
                key = "Date to be confirmed"
            }
            if map[key] == nil { order.append(key) }
            map[key, default: []].append(event)
        }
        return order.map { ($0, map[$0] ?? []) }
    }

    private var filterSheet: some View {
        NavigationStack {
            Form {
                Picker("Sport", selection: $filters.family) {
                    Text("All").tag("all")
                    Text("Handgun").tag("handgun")
                    Text("Bolt-action rifle").tag("bolt-action-rifle")
                    Text("Self-loading rifle").tag("self-loading-rifle")
                    Text("Rifle").tag("rifle")
                    Text("Multigun").tag("multigun")
                    Text("Shotgun").tag("shotgun")
                    Text("Air rifle").tag("air-rifle")
                    Text("Airgun").tag("airgun")
                    Text("Multi").tag("multi")
                }
                Picker("Discipline", selection: Binding(
                    get: { filters.discipline ?? "" },
                    set: { filters.discipline = $0.isEmpty ? nil : $0 }
                )) {
                    Text("Any discipline").tag("")
                    ForEach(disciplines.filter { disciplineMatches($0) }) { discipline in
                        Text(discipline.displayName).tag(discipline.slug)
                    }
                }
                Picker("Province", selection: Binding(
                    get: { filters.province ?? navigation.calendarHandoff.province ?? "" },
                    set: { value in
                        filters.province = value.isEmpty ? nil : value
                        navigation.calendarHandoff.province = nil
                    }
                )) {
                    Text("Any province").tag("")
                    ForEach(Provinces.all) { province in
                        Text(province.name).tag(province.slug)
                    }
                }
                Picker("Date", selection: $filters.dateRange) {
                    ForEach(DateRangeChoice.allCases) { choice in
                        Text(choice.label).tag(choice)
                    }
                }
                Toggle("Beginner-friendly only", isOn: $filters.novice)
            }
            .navigationTitle("Filters")
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Done") { sheetOpen = false }
                }
            }
        }
    }

    private var activeProvince: String? {
        filters.province ?? navigation.calendarHandoff.province
    }

    private var hasActiveFilters: Bool {
        filters != CalendarFilters() || navigation.calendarHandoff.province != nil || navigation.calendarHandoff.venue != nil
    }

    private var filterChipTitle: String {
        let count = [
            filters.family != "all",
            filters.discipline != nil,
            activeProvince != nil,
            filters.dateRange != .any,
            filters.novice,
            navigation.calendarHandoff.venue != nil,
        ].filter { $0 }.count
        return count == 0 ? "Filters" : "Filters · \(count)"
    }

    private func load() async {
        loading = events.isEmpty
        error = nil
        let bounds = calendarDateBounds(filters.dateRange)
        var query = EventQuery(
            family: filters.family == "all" ? nil : filters.family,
            discipline: filters.discipline,
            province: activeProvince,
            venue: navigation.calendarHandoff.venue,
            novice: filters.novice,
            weekend: bounds.weekend,
            from: bounds.from,
            to: bounds.to
        )
        if filters.family == "multigun" {
            query.family = nil
            query.discipline = filters.discipline ?? "multigun"
        }
        do {
            events = try await ShootingSportsAPI.events(filters: query).data
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }

    private func loadDisciplines() async {
        disciplines = (try? await ShootingSportsAPI.disciplines()) ?? []
    }

    private func applyGuestInterest() {
        guard session.user == nil, let selected = interest.selected else { return }
        if filters.family == "all" || Interest(rawValue: filters.family) != nil {
            filters.family = selected.rawValue
        }
    }

    private func disciplineMatches(_ discipline: Discipline) -> Bool {
        if filters.family == "all" { return true }
        if let interest = Interest(rawValue: filters.family) {
            return discipline.family == interest.disciplineFamily
        }
        return discipline.family == filters.family
    }
}
