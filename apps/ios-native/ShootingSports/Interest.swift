import Foundation

enum Interest: String, CaseIterable, Identifiable {
    case handgun
    case boltActionRifle = "bolt-action-rifle"
    case shotgun
    case airRifle = "air-rifle"

    var id: String { rawValue }

    var label: String {
        switch self {
        case .handgun: return "Handgun"
        case .boltActionRifle: return "Bolt-action rifle"
        case .shotgun: return "Shotgun"
        case .airRifle: return "Air rifle"
        }
    }

    var imageName: String {
        switch self {
        case .handgun: return "InterestHandgun"
        case .boltActionRifle: return "InterestBoltAction"
        case .shotgun: return "InterestShotgun"
        case .airRifle: return "InterestAirRifle"
        }
    }

    /// Passed as `family` on GET /api/v1/events. The API treats these
    /// division slugs as the same filter the website calendar uses.
    var queryFamily: String { rawValue }

    var disciplineFamily: String {
        switch self {
        case .handgun: return "handgun"
        case .boltActionRifle: return "rifle"
        case .shotgun: return "shotgun"
        case .airRifle: return "airgun"
        }
    }
}

@MainActor
final class InterestStore: ObservableObject {
    @Published var slug: String?
    @Published var isChoosing = false

    private static let key = "guestInterestSlug"

    init() {
        slug = UserDefaults.standard.string(forKey: Self.key)
    }

    var selected: Interest? {
        guard let slug else { return nil }
        return Interest(rawValue: slug)
    }

    func choose(_ interest: Interest) {
        slug = interest.rawValue
        UserDefaults.standard.set(interest.rawValue, forKey: Self.key)
        isChoosing = false
    }

    func askAgain() {
        isChoosing = true
    }
}
