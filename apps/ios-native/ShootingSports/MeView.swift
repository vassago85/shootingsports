import SwiftUI

struct MeView: View {
    @EnvironmentObject private var session: Session
    @State private var profile: MeProfile?
    @State private var cards: [CapabilityCard] = []
    @State private var saved: [EventCard] = []
    @State private var managed: [EventCard] = []
    @State private var loading = false
    @State private var error: String?
    @State private var browserURL: URL?
    @State private var statusEvent: EventCard?
    @State private var pendingCancel: EventCard?
    @State private var alertsEnabled = false
    @State private var savingAlerts = false

    var body: some View {
        Group {
            if !session.isSignedIn {
                VStack(spacing: 16) {
                    HeroBand(eyebrow: "My home", title: "Me", imageName: "HeroHome")
                    EmptyState(message: "Sign in to see your home, save matches, and manage your clubs or business.")
                    PrimaryButton(title: "Sign in") { session.showLogin = true }
                        .padding(.horizontal, 20)
                    Spacer()
                }
            } else if loading && profile == nil {
                ProgressView().frame(maxWidth: .infinity, maxHeight: .infinity)
            } else {
                ScrollView {
                    VStack(alignment: .leading, spacing: 16) {
                        HeroBand(eyebrow: "My home", title: profile?.name ?? session.user?.name ?? "Me", subtitle: planLabel, imageName: "HeroHome")
                        if let error {
                            ErrorRow(message: "Couldn't load your home. Try again.")
                            Text(error).font(Brand.body(13)).foregroundStyle(Brand.muted)
                        }
                        if cards.contains(where: { $0.kind == "club" }) {
                            Text("YOUR MATCHES").font(Brand.display(20)).foregroundStyle(Brand.ink)
                            Text("Matches for the clubs you run. Change the status here. Dates, venues, and new matches stay on the desk.")
                                .font(Brand.body(14))
                                .foregroundStyle(Brand.muted)
                            if managed.isEmpty {
                                EmptyState(message: "No upcoming matches for the clubs you manage.")
                            } else {
                                ForEach(managed) { event in
                                    VStack(alignment: .leading, spacing: 8) {
                                        NavigationLink(value: AppRoute.match(event.slug)) { MatchRow(event: event) }
                                            .buttonStyle(.plain)
                                        Text(ManagedMatchStatus.label(for: event.status))
                                            .font(Brand.mono(12, semibold: true))
                                            .foregroundStyle(Brand.muted)
                                        GhostButton(title: "Change status") {
                                            statusEvent = event
                                        }
                                        if profile?.clubEntriesAvailable == true {
                                            NavigationLink(value: AppRoute.managedEntries(event.id, event.title)) {
                                                Text("Entries")
                                                    .font(Brand.body(15, weight: .semibold))
                                                    .frame(maxWidth: .infinity, minHeight: 44)
                                                    .foregroundStyle(Brand.link)
                                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(Brand.link, lineWidth: 1))
                                            }
                                            .buttonStyle(.plain)
                                        }
                                    }
                                }
                            }
                            signupAlerts
                        }
                        if profile?.hasDeskAccess == true {
                            NavigationLink(value: AppRoute.enquiries) {
                                Text("Enquiries")
                                    .font(Brand.body(15, weight: .semibold))
                                    .frame(maxWidth: .infinity, minHeight: 44)
                                    .foregroundStyle(Brand.link)
                                    .overlay(RoundedRectangle(cornerRadius: 10).stroke(Brand.link, lineWidth: 1))
                            }
                            .buttonStyle(.plain)
                        }
                        if !cards.isEmpty {
                            Text("MANAGE").font(Brand.display(20)).foregroundStyle(Brand.ink)
                            ForEach(cards) { card in
                                VStack(alignment: .leading, spacing: 8) {
                                    Text(card.kind.uppercased()).font(Brand.mono(12, semibold: true)).foregroundStyle(Brand.link)
                                    Text(card.title).font(Brand.body(16, weight: .semibold)).foregroundStyle(Brand.ink)
                                    Text(card.summary).font(Brand.body(14)).foregroundStyle(Brand.muted)
                                    GhostButton(title: card.primaryAction.label) {
                                        browserURL = URL(string: card.primaryAction.url)
                                    }
                                }
                                .padding(14)
                                .background(Brand.card)
                                .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
                            }
                        }
                        Text("SAVED MATCHES").font(Brand.display(20)).foregroundStyle(Brand.ink)
                        if saved.isEmpty {
                            EmptyState(message: "Nothing saved yet. Open the calendar and save a match.")
                        } else {
                            ForEach(saved) { event in
                                VStack(alignment: .leading, spacing: 8) {
                                    NavigationLink(value: AppRoute.match(event.slug)) { MatchRow(event: event) }
                                        .buttonStyle(.plain)
                                    GhostButton(title: "Remove from saved") {
                                        Task { await removeSaved(event.id) }
                                    }
                                }
                            }
                        }
                        NavigationLink(value: AppRoute.attendanceLog) {
                            Text("Attendance log")
                                .font(Brand.body(15, weight: .semibold))
                                .frame(maxWidth: .infinity, minHeight: 44)
                                .foregroundStyle(Brand.link)
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(Brand.link, lineWidth: 1))
                        }
                        .buttonStyle(.plain)
                        if profile?.plan == "free" || (profile?.isPro == false && profile?.onTrial == false) {
                            VStack(alignment: .leading, spacing: 8) {
                                Text("PRO").font(Brand.mono(12, semibold: true)).foregroundStyle(Brand.lime)
                                Text("Go Pro").font(Brand.display(24)).foregroundStyle(.white)
                                Text("Pro lifts the Free plan limits.").font(Brand.body(15)).foregroundStyle(Brand.control)
                                PrimaryButton(title: "Upgrade on the website") {
                                    browserURL = URL(string: "https://shootingsports.co.za/pro")
                                }
                            }
                            .padding(16)
                            .background(Brand.forest)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                        }
                        GhostButton(title: "Log out") {
                            Task { await session.signOut() }
                        }
                    }
                    .padding(20)
                }
                .refreshable { await load() }
            }
        }
        .screenBackground()
        .navigationBarHidden(true)
        .task(id: session.user?.id) { await load() }
        .sheet(item: Binding(get: { browserURL.map(IdentifiedURL.init) }, set: { browserURL = $0?.url })) { item in
            SafariView(url: item.url)
        }
        .confirmationDialog("Change status", isPresented: Binding(
            get: { statusEvent != nil },
            set: { if !$0 { statusEvent = nil } }
        ), titleVisibility: .visible) {
            ForEach(ManagedMatchStatus.allCases) { status in
                Button(status.label) {
                    guard let event = statusEvent else { return }
                    statusEvent = nil
                    if status == .cancelled {
                        pendingCancel = event
                    } else {
                        Task { await setStatus(event, status) }
                    }
                }
            }
            Button("Keep current status", role: .cancel) { statusEvent = nil }
        }
        .confirmationDialog("Cancel this match?", isPresented: Binding(
            get: { pendingCancel != nil },
            set: { if !$0 { pendingCancel = nil } }
        ), titleVisibility: .visible) {
            Button("Cancel match", role: .destructive) {
                guard let event = pendingCancel else { return }
                pendingCancel = nil
                Task { await setStatus(event, .cancelled) }
            }
            Button("Keep match", role: .cancel) { pendingCancel = nil }
        }
    }

    @ViewBuilder
    private var signupAlerts: some View {
        if profile?.directorEntryAlertsAvailable == true {
            Toggle(isOn: Binding(
                get: { alertsEnabled },
                set: { enabled in
                    alertsEnabled = enabled
                    Task { await saveAlerts(enabled) }
                }
            )) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Signup alerts")
                        .font(Brand.body(16, weight: .semibold))
                        .foregroundStyle(Brand.ink)
                    Text("Email me when someone enters, withdraws, or sends a team entry.")
                        .font(Brand.body(13))
                        .foregroundStyle(Brand.muted)
                }
            }
            .tint(Brand.link)
            .disabled(savingAlerts)
        } else if cards.contains(where: { $0.kind == "club" }) {
            Text("Signup alerts and the entries list are part of the club subscription.")
                .font(Brand.body(14))
                .foregroundStyle(Brand.muted)
        }
    }

    private var planLabel: String? {
        guard let profile else { return nil }
        if profile.onTrial { return "Trial · \(profile.trialDaysRemaining) days left" }
        if profile.isPro { return "Pro" }
        return "Free"
    }

    private func load() async {
        guard session.isSignedIn else { return }
        loading = true
        error = nil
        do {
            async let me = ShootingSportsAPI.me()
            async let capabilities = ShootingSportsAPI.capabilities()
            async let savedEvents = ShootingSportsAPI.savedEvents()
            profile = try await me
            alertsEnabled = profile?.directorEntryAlertsEnabled ?? false
            cards = try await capabilities
            saved = try await savedEvents
            if cards.contains(where: { $0.kind == "club" }) {
                managed = (try? await ShootingSportsAPI.managedEvents()) ?? []
            } else {
                managed = []
            }
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }

    private func setStatus(_ event: EventCard, _ status: ManagedMatchStatus) async {
        do {
            let updated = try await ShootingSportsAPI.updateManagedEventStatus(eventId: event.id, status: status.rawValue)
            managed = managed.map { current in
                guard current.id == event.id else { return current }
                return EventCard(
                    id: current.id,
                    slug: current.slug,
                    title: current.title,
                    startsAt: current.startsAt,
                    endsAt: current.endsAt,
                    locationLabel: current.locationLabel,
                    url: current.url,
                    noviceFriendly: current.noviceFriendly,
                    venue: current.venue,
                    host: current.host,
                    disciplines: current.disciplines,
                    bannerUrl: current.bannerUrl,
                    status: updated.status
                )
            }
        } catch {
            self.error = error.localizedDescription
        }
    }

    private func saveAlerts(_ enabled: Bool) async {
        savingAlerts = true
        do {
            profile = try await ShootingSportsAPI.updateDirectorEntryAlerts(enabled: enabled)
            alertsEnabled = profile?.directorEntryAlertsEnabled ?? enabled
        } catch {
            alertsEnabled = !enabled
            self.error = error.localizedDescription
        }
        savingAlerts = false
    }

    private func removeSaved(_ id: Int) async {
        do {
            try await ShootingSportsAPI.unsave(eventId: id)
            saved.removeAll { $0.id == id }
        } catch {
            self.error = error.localizedDescription
        }
    }
}
