import SwiftUI

struct MeView: View {
    @EnvironmentObject private var session: Session
    @State private var profile: MeProfile?
    @State private var cards: [CapabilityCard] = []
    @State private var saved: [EventCard] = []
    @State private var loading = false
    @State private var error: String?
    @State private var browserURL: URL?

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
            cards = try await capabilities
            saved = try await savedEvents
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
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
