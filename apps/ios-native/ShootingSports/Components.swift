import SwiftUI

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
        HStack(alignment: .top, spacing: 12) {
            VStack(spacing: 2) {
                Text(stamp.day).font(Brand.display(22)).foregroundStyle(Brand.ink)
                Text(stamp.month).font(Brand.mono(11, semibold: true)).foregroundStyle(Brand.link)
            }
            .frame(width: 52, height: 56)
            .background(Brand.tint)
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
