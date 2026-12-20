import MapKit
import SwiftUI

enum FindMode: String, CaseIterable, Identifiable {
    case events = "Events"
    case clubs = "Clubs"
    case ranges = "Ranges"
    case shops = "Shops"
    var id: String { rawValue }
}

struct FindView: View {
    @EnvironmentObject private var navigation: AppNavigation
    @State private var mode: FindMode = .events
    @State private var province: String?
    @State private var category: String?
    @State private var pins: [MapPin] = []
    @State private var totalMatches = 0
    @State private var clubs: [Organisation] = []
    @State private var ranges: [Venue] = []
    @State private var shops: [Provider] = []
    @State private var loading = false
    @State private var error: String?
    @State private var camera = MapCameraPosition.region(
        MKCoordinateRegion(
            center: CLLocationCoordinate2D(latitude: -29, longitude: 25),
            span: MKCoordinateSpan(latitudeDelta: 16, longitudeDelta: 16)
        )
    )

    var body: some View {
        VStack(spacing: 0) {
            HeroBand(eyebrow: "Discover", title: "Find", imageName: "HeroSearch")
            ScrollView(.horizontal, showsIndicators: false) {
                HStack {
                    ForEach(FindMode.allCases) { item in
                        FilterChip(title: item.rawValue, selected: mode == item) { mode = item }
                    }
                }
                .padding(.horizontal, 20)
                .padding(.vertical, 10)
            }

            if mode != .events {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack {
                        FilterChip(title: "Any province", selected: province == nil) { province = nil }
                        ForEach(Provinces.all) { item in
                            FilterChip(title: item.name, selected: province == item.slug) { province = item.slug }
                        }
                    }
                    .padding(.horizontal, 20)
                }
            }

            if mode == .shops {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack {
                        FilterChip(title: "Any category", selected: category == nil) { category = nil }
                        ForEach(ProviderCategories.all, id: \.slug) { item in
                            FilterChip(title: item.label, selected: category == item.slug) { category = item.slug }
                        }
                    }
                    .padding(.horizontal, 20)
                    .padding(.bottom, 8)
                }
            }

            content
        }
        .screenBackground()
        .navigationBarHidden(true)
        .task(id: "\(mode.rawValue)-\(province ?? "")-\(category ?? "")") { await load() }
    }

    @ViewBuilder
    private var content: some View {
        if loading {
            ProgressView().frame(maxWidth: .infinity, maxHeight: .infinity)
        } else if let error {
            ErrorRow(message: error).padding(20)
            Spacer()
        } else if mode == .events {
            Map(position: $camera) {
                ForEach(pins) { pin in
                    Annotation(pin.name, coordinate: CLLocationCoordinate2D(latitude: pin.lat, longitude: pin.lng)) {
                        Button {
                            navigation.calendarHandoff = CalendarHandoff(province: pin.provinceSlug, venue: pin.slug, venueName: pin.name)
                            navigation.tab = .calendar
                        } label: {
                            Text("\(pin.count)")
                                .font(Brand.mono(12, semibold: true))
                                .padding(8)
                                .background(Brand.forest)
                                .foregroundStyle(Brand.lime)
                                .clipShape(Circle())
                        }
                        .accessibilityLabel("\(pin.name), \(pin.count) upcoming")
                    }
                }
            }
            Text("\(totalMatches) upcoming \(totalMatches == 1 ? "match" : "matches") at \(pins.count) pinned \(pins.count == 1 ? "range" : "ranges")")
                .font(Brand.mono(12))
                .foregroundStyle(.white)
                .frame(maxWidth: .infinity)
                .padding(10)
                .background(Brand.forest)
        } else {
            list
        }
    }

    private var list: some View {
        ScrollView {
            LazyVStack(spacing: 10) {
                if listIsEmpty {
                    EmptyState(message: "Nothing listed for this filter yet.")
                }
                switch mode {
                case .clubs:
                    ForEach(clubs) { club in
                        NavigationLink(value: AppRoute.club(club.slug)) {
                            placeRow(club.name, [club.town, club.province].compactMap { $0 }.joined(separator: " · "), logo: club.logoUrl)
                        }
                        .buttonStyle(.plain)
                    }
                case .ranges:
                    ForEach(ranges) { range in
                        NavigationLink(value: AppRoute.range(range.slug)) {
                            placeRow(range.name, [range.town, range.province].compactMap { $0 }.joined(separator: " · "), logo: range.logoUrl)
                        }
                        .buttonStyle(.plain)
                    }
                case .shops:
                    ForEach(shops) { shop in
                        NavigationLink(value: AppRoute.supplier(shop.slug)) {
                            placeRow(shop.name, [shop.categoryLabel, shop.town, shop.province].compactMap { $0 }.joined(separator: " · "), logo: shop.logoUrl)
                        }
                        .buttonStyle(.plain)
                    }
                case .events:
                    EmptyView()
                }
            }
            .padding(20)
        }
        .refreshable { await load() }
    }

    private var listIsEmpty: Bool {
        switch mode {
        case .clubs: return clubs.isEmpty
        case .ranges: return ranges.isEmpty
        case .shops: return shops.isEmpty
        case .events: return false
        }
    }

    private func placeRow(_ title: String, _ subtitle: String, logo: String?) -> some View {
        HStack(spacing: 12) {
            LogoThumb(url: logo, name: title)
            VStack(alignment: .leading, spacing: 4) {
                Text(title).font(Brand.body(16, weight: .semibold)).foregroundStyle(Brand.ink)
                if !subtitle.isEmpty {
                    Text(subtitle).font(Brand.body(14)).foregroundStyle(Brand.muted)
                }
            }
            Spacer(minLength: 0)
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(14)
        .background(Brand.card)
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
    }

    private func load() async {
        loading = true
        error = nil
        do {
            switch mode {
            case .events:
                let payload = try await ShootingSportsAPI.map()
                pins = payload.pins
                totalMatches = payload.totalMatches
            case .clubs:
                clubs = try await ShootingSportsAPI.organisations(province: province)
            case .ranges:
                ranges = try await ShootingSportsAPI.venues(province: province)
            case .shops:
                shops = try await ShootingSportsAPI.providers(province: province, category: category)
            }
        } catch {
            self.error = "Couldn't load \(mode.rawValue.lowercased()). Pull to retry."
        }
        loading = false
    }
}
