import SwiftUI
import UIKit

struct HeroBand: View {
    let eyebrow: String
    let title: String
    var subtitle: String? = nil
    var imageName: String? = nil
    var imageURL: String? = nil
    var photoOpacity: Double = 0.28

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(eyebrow.uppercased())
                .font(Brand.mono(12, semibold: true))
                .tracking(1.4)
                .foregroundStyle(Brand.lime)
            Text(title.uppercased())
                .font(Brand.display(36))
                .foregroundStyle(.white)
            if let subtitle {
                Text(subtitle)
                    .font(Brand.body(15))
                    .foregroundStyle(Brand.control)
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(.horizontal, 20)
        .padding(.top, 12)
        .padding(.bottom, 18)
        .background {
            ZStack {
                Brand.forest
                if let imageURL {
                    RemoteImage(url: imageURL)
                        .opacity(0.45)
                } else if let imageName {
                    Image(imageName)
                        .resizable()
                        .scaledToFill()
                        .opacity(photoOpacity)
                }
            }
        }
        .clipped()
    }
}

struct RemoteImage: View {
    let url: String?

    var body: some View {
        if let url, let parsed = URL(string: url) {
            AsyncImage(url: parsed) { phase in
                switch phase {
                case .success(let image):
                    image.resizable().scaledToFill()
                case .failure, .empty:
                    Color.clear
                @unknown default:
                    Color.clear
                }
            }
        }
    }
}

struct LogoThumb: View {
    let url: String?
    let name: String

    var body: some View {
        ZStack {
            Brand.tint
            if let url, !url.isEmpty {
                RemoteImage(url: url)
            } else {
                Text(String(name.prefix(2)).uppercased())
                    .font(Brand.display(16))
                    .foregroundStyle(Brand.link)
            }
        }
        .frame(width: 48, height: 48)
        .clipShape(RoundedRectangle(cornerRadius: 10))
    }
}

struct PrimaryButton: View {
    let title: String
    var busy = false
    let action: () -> Void

    var body: some View {
        Button(action: action) {
            HStack {
                if busy { ProgressView().tint(Brand.ink) }
                Text(title.uppercased())
                    .font(Brand.display(16))
            }
            .frame(maxWidth: .infinity, minHeight: 48)
            .foregroundStyle(Brand.ink)
            .background(Brand.lime)
            .clipShape(RoundedRectangle(cornerRadius: 10))
        }
        .disabled(busy)
    }
}

struct GhostButton: View {
    let title: String
    let action: () -> Void

    var body: some View {
        Button(action: action) {
            Text(title)
                .font(Brand.body(15, weight: .semibold))
                .frame(maxWidth: .infinity, minHeight: 44)
                .foregroundStyle(Brand.link)
                .overlay(RoundedRectangle(cornerRadius: 10).stroke(Brand.link, lineWidth: 1))
        }
    }
}

struct ErrorRow: View {
    let message: String

    var body: some View {
        Text(message)
            .font(Brand.body(15))
            .foregroundStyle(Brand.error)
            .padding(12)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(Brand.errorBg)
            .overlay(RoundedRectangle(cornerRadius: 10).stroke(Brand.errorBorder, lineWidth: 1))
            .accessibilityAddTraits(.isStaticText)
    }
}

struct EmptyState: View {
    let message: String

    var body: some View {
        Text(message)
            .font(Brand.body(15))
            .foregroundStyle(Brand.muted)
            .multilineTextAlignment(.center)
            .frame(maxWidth: .infinity)
            .padding(24)
    }
}

struct MatchRow: View {
    let event: EventCard

    var body: some View {
        let stamp = EventBucketing.dayMonth(event.startsAt)
        let family = event.disciplines.first?.family
        let sport = Brand.sport(family)
        HStack(alignment: .top, spacing: 12) {
            VStack(spacing: 2) {
                Text(stamp.day).font(Brand.display(22)).foregroundStyle(sport)
                Text(stamp.month).font(Brand.mono(11, semibold: true)).foregroundStyle(sport)
            }
            .frame(width: 52, height: 56)
            .background(Brand.sportTint(family))
            .clipShape(RoundedRectangle(cornerRadius: 8))

            VStack(alignment: .leading, spacing: 3) {
                Text(event.title).font(Brand.body(16, weight: .semibold)).foregroundStyle(Brand.ink)
                Text(event.locationLabel).font(Brand.body(14)).foregroundStyle(Brand.muted)
                Text([event.hostLabel, event.disciplineLabel].filter { !$0.isEmpty }.joined(separator: " · "))
                    .font(Brand.mono(12))
                    .foregroundStyle(Brand.muted)
            }
            Spacer(minLength: 0)
            if let photo = event.photoURL {
                RemoteImage(url: photo)
                    .frame(width: 56, height: 56)
                    .clipShape(RoundedRectangle(cornerRadius: 8))
            }
        }
        .padding(12)
        .background(Brand.card)
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
        .clipShape(RoundedRectangle(cornerRadius: 14))
    }
}

struct DirectionsButton: View {
    let venueName: String
    let latitude: Double
    let longitude: Double
    var style: Style = .ghost

    enum Style { case primary, ghost }

    @State private var showChoices = false

    var body: some View {
        Group {
            switch style {
            case .primary:
                PrimaryButton(title: "Directions to \(venueName)") { showChoices = true }
            case .ghost:
                GhostButton(title: "Directions to \(venueName)") { showChoices = true }
            }
        }
        .confirmationDialog("Open directions in", isPresented: $showChoices, titleVisibility: .visible) {
            Button("Apple Maps") { open(MapApp.apple.url(name: venueName, lat: latitude, lng: longitude)) }
            if MapApp.google.isInstalled {
                Button("Google Maps") { open(MapApp.google.url(name: venueName, lat: latitude, lng: longitude)) }
            }
            if MapApp.waze.isInstalled {
                Button("Waze") { open(MapApp.waze.url(name: venueName, lat: latitude, lng: longitude)) }
            }
            Button("Cancel", role: .cancel) {}
        }
    }

    private func open(_ url: URL?) {
        guard let url else { return }
        UIApplication.shared.open(url)
    }
}

enum MapApp {
    case apple, google, waze

    var isInstalled: Bool {
        guard let probe = probeURL else { return false }
        return UIApplication.shared.canOpenURL(probe)
    }

    private var probeURL: URL? {
        switch self {
        case .apple: return URL(string: "maps://")
        case .google: return URL(string: "comgooglemaps://")
        case .waze: return URL(string: "waze://")
        }
    }

    func url(name: String, lat: Double, lng: Double) -> URL? {
        let encoded = name.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? name
        switch self {
        case .apple:
            return URL(string: "https://maps.apple.com/?daddr=\(lat),\(lng)&q=\(encoded)")
        case .google:
            return URL(string: "comgooglemaps://?daddr=\(lat),\(lng)&directionsmode=driving")
        case .waze:
            return URL(string: "waze://?ll=\(lat),\(lng)&navigate=yes")
        }
    }
}

/// Full-height upsell sheet shown when a free shooter taps a
/// Pro-gated action. Replaces a plain alert with a benefit-led panel
/// (DICE / Fever style): hero eyebrow, three concrete benefits, one
/// primary action to see the pricing page.
struct ProUpsellSheet: View {
    let onSeePro: () -> Void
    let onDismiss: () -> Void

    var body: some View {
        VStack(alignment: .leading, spacing: 20) {
            VStack(alignment: .leading, spacing: 8) {
                Text("PRO SHOOTER")
                    .font(Brand.mono(12, semibold: true))
                    .tracking(1.6)
                    .foregroundStyle(Brand.lime)
                Text("Get more out of every match.")
                    .font(Brand.display(28))
                    .foregroundStyle(.white)
            }
            .frame(maxWidth: .infinity, alignment: .leading)
            .padding(20)
            .background(Brand.forest)
            .clipShape(RoundedRectangle(cornerRadius: 18))

            VStack(spacing: 14) {
                benefit(
                    icon: "calendar.badge.plus",
                    title: "Save matches to your phone",
                    body: "One tap sends a match to your iPhone calendar with reminders, so you never miss a sign-up."
                )
                benefit(
                    icon: "bell.badge",
                    title: "Follow clubs and sports",
                    body: "Get push alerts the moment matches you'd shoot are published or change."
                )
                benefit(
                    icon: "square.and.arrow.down",
                    title: "Unlimited saves and attendance log",
                    body: "Keep every match you've entered — results, clubs, totals — in one place."
                )
            }

            PrimaryButton(title: "See Pro") {
                onSeePro()
            }

            Button(action: onDismiss) {
                Text("Not now")
                    .font(Brand.body(14, weight: .semibold))
                    .foregroundStyle(Brand.muted)
                    .frame(maxWidth: .infinity, minHeight: 36)
            }
        }
        .padding(20)
        .screenBackground()
    }

    private func benefit(icon: String, title: String, body: String) -> some View {
        HStack(alignment: .top, spacing: 14) {
            Image(systemName: icon)
                .font(.system(size: 22, weight: .semibold))
                .foregroundStyle(Brand.link)
                .frame(width: 32, height: 32)
                .padding(10)
                .background(Brand.tint)
                .clipShape(RoundedRectangle(cornerRadius: 10))
            VStack(alignment: .leading, spacing: 4) {
                Text(title)
                    .font(Brand.body(16, weight: .semibold))
                    .foregroundStyle(Brand.ink)
                Text(body)
                    .font(Brand.body(14))
                    .foregroundStyle(Brand.muted)
                    .fixedSize(horizontal: false, vertical: true)
            }
            Spacer(minLength: 0)
        }
    }
}

/// Poster-size variant of MatchRow used for the first card in a
/// featured section (This weekend, Saved). Follows the DICE pattern:
/// full-width banner, title + date overlay, sport-coloured eyebrow.
struct MatchHeroCard: View {
    let event: EventCard

    var body: some View {
        let stamp = EventBucketing.dayMonth(event.startsAt)
        let family = event.disciplines.first?.family
        let sport = Brand.sport(family)
        ZStack(alignment: .bottomLeading) {
            ZStack {
                Brand.forest
                if let photo = event.photoURL {
                    RemoteImage(url: photo)
                        .opacity(0.72)
                }
                LinearGradient(
                    colors: [.clear, .black.opacity(0.65)],
                    startPoint: .top,
                    endPoint: .bottom
                )
            }
            VStack(alignment: .leading, spacing: 8) {
                HStack(spacing: 8) {
                    Text((event.disciplineLabel.isEmpty ? "Match" : event.disciplineLabel).uppercased())
                        .font(Brand.mono(11, semibold: true))
                        .foregroundStyle(.white)
                        .padding(.horizontal, 10)
                        .padding(.vertical, 5)
                        .background(sport)
                        .clipShape(Capsule())
                    Text("\(stamp.day) \(stamp.month)".uppercased())
                        .font(Brand.mono(11, semibold: true))
                        .foregroundStyle(.white.opacity(0.9))
                }
                Text(event.title)
                    .font(Brand.display(26))
                    .foregroundStyle(.white)
                    .lineLimit(2)
                Text(event.locationLabel)
                    .font(Brand.body(14, weight: .medium))
                    .foregroundStyle(.white.opacity(0.9))
            }
            .padding(16)
        }
        .frame(maxWidth: .infinity)
        .frame(height: 220)
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }
}

struct FilterChip: View {
    let title: String
    let selected: Bool
    let action: () -> Void

    var body: some View {
        Button(action: action) {
            Text(title)
                .font(Brand.body(14, weight: .medium))
                .padding(.horizontal, 14)
                .frame(minHeight: 44)
                .foregroundStyle(selected ? Brand.page : Brand.ink)
                .background(selected ? Brand.forest : Brand.card)
                .overlay(Capsule().stroke(selected ? Brand.forest : Brand.chipBorder, lineWidth: 1))
                .clipShape(Capsule())
        }
        .accessibilityAddTraits(selected ? .isSelected : [])
    }
}
