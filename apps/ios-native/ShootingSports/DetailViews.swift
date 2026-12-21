import SwiftUI
import UIKit

struct MatchDetailView: View {
    let slug: String
    @EnvironmentObject private var session: Session
    @State private var detail: EventDetail?
    @State private var saved = false
    @State private var error: String?
    @State private var browserURL: URL?
    @State private var shareText: String?
    @State private var showCalendarPaywall = false

    var body: some View {
        ScrollView {
            if let detail {
                VStack(alignment: .leading, spacing: 14) {
                    HeroBand(
                        eyebrow: detail.disciplines.first?.displayName ?? "Match",
                        title: detail.title,
                        subtitle: detail.locationLabel,
                        imageURL: detail.photoURL
                    )
                    detailLine("Date", formattedDate(detail.startsAt))
                    detailLine("Range", detail.venue?.name ?? detail.locationLabel)
                    if let province = detail.venue?.province, !province.isEmpty {
                        detailLine("Province", province)
                    }
                    if let host = detail.host?.name, !host.isEmpty {
                        detailLine("Host", host)
                    }
                    if let description = detail.description, !description.isEmpty {
                        Text(description).font(Brand.body(15)).foregroundStyle(Brand.ink).padding(.horizontal, 20)
                    }
                    if session.isSignedIn {
                        PrimaryButton(title: saved ? "Saved" : "Save match") {
                            Task { await toggleSave(detail.id) }
                        }
                        .padding(.horizontal, 20)
                    } else {
                        GhostButton(title: "Sign in to save matches") {
                            session.pendingSaveEventId = detail.id
                            session.showLogin = true
                        }
                        .padding(.horizontal, 20)
                    }
                    if let venue = detail.venue, let lat = venue.lat, let lng = venue.lng {
                        DirectionsButton(venueName: venue.name, latitude: lat, longitude: lng)
                            .padding(.horizontal, 20)
                    }
                    if let entry = detail.entryUrl, !entry.isEmpty {
                        GhostButton(title: "Enter on the website") {
                            browserURL = URL(string: entry)
                        }
                        .padding(.horizontal, 20)
                    }
                    GhostButton(title: "Open on the website") {
                        browserURL = URL(string: detail.url)
                    }
                    .padding(.horizontal, 20)
                    if session.isSignedIn {
                        GhostButton(title: "Save to my calendar") {
                            saveToCalendar(detail: detail)
                        }
                        .padding(.horizontal, 20)
                    }
                    GhostButton(title: "Invite a friend") {
                        shareText = inviteMessage(for: detail)
                    }
                    .padding(.horizontal, 20)
                    .padding(.bottom, 24)
                }
            } else if let error {
                ErrorRow(message: error).padding(20)
            } else {
                ProgressView().padding(40)
            }
        }
        .screenBackground()
        .navigationTitle("Match")
        .navigationBarTitleDisplayMode(.inline)
        .task { await load() }
        .sheet(item: Binding(get: { browserURL.map(IdentifiedURL.init) }, set: { browserURL = $0?.url })) {
            SafariView(url: $0.url)
        }
        .sheet(item: Binding(
            get: { shareText.map(SharePayload.init) },
            set: { shareText = $0?.text }
        )) { payload in
            ShareSheet(items: [payload.text])
        }
        .alert("Save to calendar is a Pro feature", isPresented: $showCalendarPaywall) {
            Button("See Pro") { browserURL = URL(string: "https://shootingsports.co.za/pro") }
            Button("Not now", role: .cancel) {}
        } message: {
            Text("Pro shooters can push any match straight to their phone calendar, with reminders and travel time.")
        }
    }

    private func inviteMessage(for detail: EventDetail) -> String {
        let date = formattedDate(detail.startsAt)
        let venue = detail.venue?.name ?? detail.locationLabel
        return "Come shoot \(detail.title) with me on \(date) at \(venue).\n\n\(detail.url)"
    }

    private func saveToCalendar(detail: EventDetail) {
        guard session.isPremium else {
            showCalendarPaywall = true
            return
        }
        let host = APIClient.shared.baseURL.host ?? "shootingsports.co.za"
        guard let url = URL(string: "webcal://\(host)/events/\(detail.slug)/calendar.ics") else { return }
        UIApplication.shared.open(url)
    }

    private func formattedDate(_ value: String?) -> String {
        guard let date = EventBucketing.parse(value) else { return "Date to be confirmed" }
        let formatter = DateFormatter()
        formatter.timeZone = EventBucketing.johannesburg
        formatter.dateFormat = "EEEE d MMMM yyyy"
        return formatter.string(from: date)
    }

    private func detailLine(_ label: String, _ value: String) -> some View {
        VStack(alignment: .leading, spacing: 2) {
            Text(label.uppercased()).font(Brand.mono(12, semibold: true)).foregroundStyle(Brand.muted)
            Text(value).font(Brand.body(16)).foregroundStyle(Brand.ink)
        }
        .padding(.horizontal, 20)
    }

    private func load() async {
        do {
            detail = try await ShootingSportsAPI.event(slug: slug)
            if session.isSignedIn, let id = detail?.id {
                let savedEvents = try await ShootingSportsAPI.savedEvents()
                saved = savedEvents.contains { $0.id == id }
            }
        } catch {
            self.error = "Couldn't load this match."
        }
    }

    private func toggleSave(_ id: Int) async {
        if !session.isSignedIn {
            session.pendingSaveEventId = id
            session.showLogin = true
            return
        }
        do {
            if saved {
                try await ShootingSportsAPI.unsave(eventId: id)
                saved = false
            } else {
                try await ShootingSportsAPI.save(eventId: id)
                saved = true
            }
        } catch {
            self.error = error.localizedDescription
        }
    }
}

struct ClubDetailView: View {
    let slug: String
    @State private var detail: OrganisationDetail?
    @State private var error: String?
    @State private var browserURL: URL?

    var body: some View {
        detailBody(
            title: detail?.name,
            lines: [detail?.typeLabel, detail?.town, detail?.province, detail?.description].compactMap { $0 },
            error: error,
            link: detail?.websiteUrl ?? detail?.url
        )
        .navigationTitle("Club")
        .navigationBarTitleDisplayMode(.inline)
        .task {
            do { detail = try await ShootingSportsAPI.organisation(slug: slug) }
            catch { self.error = "Couldn't load this club." }
        }
        .sheet(item: Binding(get: { browserURL.map(IdentifiedURL.init) }, set: { browserURL = $0?.url })) {
            SafariView(url: $0.url)
        }
    }

    private func detailBody(title: String?, lines: [String], error: String?, link: String?) -> some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 12) {
                if let title {
                    HeroBand(eyebrow: "Club", title: title, imageName: "HeroClubs")
                    LogoThumb(url: detail?.logoUrl, name: title)
                        .padding(.horizontal, 20)
                    ForEach(lines, id: \.self) { line in
                        Text(line).font(Brand.body(15)).foregroundStyle(Brand.ink).padding(.horizontal, 20)
                    }
                    if let phone = detail?.phone, let url = URL(string: "tel:\(phone.filter { !$0.isWhitespace })") {
                        GhostButton(title: "Call") { UIApplication.shared.open(url) }
                            .padding(.horizontal, 20)
                    }
                    if let email = detail?.email, let url = URL(string: "mailto:\(email)") {
                        GhostButton(title: "Email") { UIApplication.shared.open(url) }
                            .padding(.horizontal, 20)
                    }
                    if let link {
                        GhostButton(title: "Open website") { browserURL = URL(string: link) }
                            .padding(.horizontal, 20)
                    }
                } else if let error {
                    ErrorRow(message: error).padding(20)
                } else {
                    ProgressView().padding(40)
                }
            }
        }
        .screenBackground()
    }
}

struct RangeDetailView: View {
    let slug: String
    @State private var detail: VenueDetail?
    @State private var error: String?
    @State private var browserURL: URL?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 12) {
                if let detail {
                    HeroBand(eyebrow: "Range", title: detail.name, subtitle: [detail.town, detail.province].compactMap { $0 }.joined(separator: " · "), imageName: "HeroRanges", imageURL: detail.logoUrl)
                    if let summary = detail.description ?? detail.summary {
                        Text(summary).font(Brand.body(15)).foregroundStyle(Brand.ink).padding(.horizontal, 20)
                    }
                    if let address = detail.address { Text(address).font(Brand.body(15)).foregroundStyle(Brand.ink).padding(.horizontal, 20) }
                    if let lat = detail.lat, let lng = detail.lng {
                        DirectionsButton(venueName: detail.name, latitude: lat, longitude: lng)
                            .padding(.horizontal, 20)
                    }
                    if detail.upcomingEvents.isEmpty {
                        EmptyState(message: "No upcoming matches at \(detail.name) yet.")
                    } else {
                        ForEach(detail.upcomingEvents) { event in
                            NavigationLink(value: AppRoute.match(event.slug)) {
                                MatchRow(event: event)
                            }
                            .buttonStyle(.plain)
                            .padding(.horizontal, 20)
                        }
                    }
                    GhostButton(title: "Open range page") { browserURL = URL(string: detail.url) }
                        .padding(.horizontal, 20)
                        .padding(.bottom, 24)
                } else if let error {
                    ErrorRow(message: error).padding(20)
                } else {
                    ProgressView().padding(40)
                }
            }
        }
        .screenBackground()
        .navigationTitle("Range")
        .navigationBarTitleDisplayMode(.inline)
        .task {
            do { detail = try await ShootingSportsAPI.venue(slug: slug) }
            catch { self.error = "Couldn't load this range." }
        }
        .sheet(item: Binding(get: { browserURL.map(IdentifiedURL.init) }, set: { browserURL = $0?.url })) {
            SafariView(url: $0.url)
        }
    }
}

struct SupplierDetailView: View {
    let slug: String
    @State private var detail: ProviderDetail?
    @State private var error: String?
    @State private var browserURL: URL?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 12) {
                if let detail {
                    HeroBand(eyebrow: detail.categoryLabel ?? "Supplier", title: detail.name, subtitle: [detail.town, detail.province].compactMap { $0 }.joined(separator: " · "), imageName: "HeroIndustry", imageURL: detail.logoUrl)
                    if let description = detail.description ?? detail.tagline {
                        Text(description).font(Brand.body(15)).foregroundStyle(Brand.ink).padding(.horizontal, 20)
                    }
                    if let phone = detail.phone, let url = URL(string: "tel:\(phone.filter { !$0.isWhitespace })") {
                        GhostButton(title: "Call") { UIApplication.shared.open(url) }
                            .padding(.horizontal, 20)
                    }
                    if let email = detail.email, let url = URL(string: "mailto:\(email)") {
                        GhostButton(title: "Email") { UIApplication.shared.open(url) }
                            .padding(.horizontal, 20)
                    }
                    if let lat = detail.lat, let lng = detail.lng {
                        DirectionsButton(venueName: detail.name, latitude: lat, longitude: lng)
                            .padding(.horizontal, 20)
                    }
                    GhostButton(title: "Open supplier page") { browserURL = URL(string: detail.websiteUrl ?? detail.url) }
                        .padding(.horizontal, 20)
                        .padding(.bottom, 24)
                } else if let error {
                    ErrorRow(message: error).padding(20)
                } else {
                    ProgressView().padding(40)
                }
            }
        }
        .screenBackground()
        .navigationTitle("Supplier")
        .navigationBarTitleDisplayMode(.inline)
        .task {
            do { detail = try await ShootingSportsAPI.provider(slug: slug) }
            catch { self.error = "Couldn't load this supplier." }
        }
        .sheet(item: Binding(get: { browserURL.map(IdentifiedURL.init) }, set: { browserURL = $0?.url })) {
            SafariView(url: $0.url)
        }
    }
}
