import Foundation

enum Interest: String, CaseIterable, Identifiable {
    case handgun
    case boltActionRifle = "bolt-action-rifle"
    case selfLoadingRifle = "self-loading-rifle"
    case shotgun
    case airRifle = "air-rifle"
    case multigun

    var id: String { rawValue }

    var label: String {
        switch self {
        case .handgun: return "Handgun"
        case .boltActionRifle: return "Bolt-action rifle"
        case .selfLoadingRifle: return "Self-loading rifle"
        case .shotgun: return "Shotgun"
        case .airRifle: return "Air rifle"
        case .multigun: return "Multigun"
        }
    }

    var imageName: String {
        switch self {
        case .handgun: return "InterestHandgun"
        case .boltActionRifle: return "InterestBoltAction"
        case .selfLoadingRifle: return "InterestSelfLoading"
        case .shotgun: return "InterestShotgun"
        case .airRifle: return "InterestAirRifle"
        case .multigun: return "InterestMultigun"
        }
    }

    /// Division slug for GET /api/v1/events?family=. Multigun is a
    /// discipline, so that choice uses `queryDiscipline` instead.
    var queryFamily: String? {
        switch self {
        case .multigun: return nil
        case .handgun, .boltActionRifle, .selfLoadingRifle, .shotgun, .airRifle:
            return rawValue
        }
    }

    var queryDiscipline: String? {
        switch self {
        case .multigun: return "multigun"
        case .handgun, .boltActionRifle, .selfLoadingRifle, .shotgun, .airRifle:
            return nil
        }
    }

    var disciplineFamily: String {
        switch self {
        case .handgun: return "handgun"
        case .boltActionRifle, .selfLoadingRifle: return "rifle"
        case .shotgun: return "shotgun"
        case .airRifle: return "airgun"
        case .multigun: return "multi"
        }
    }
}

@MainActor
final class InterestStore: ObservableObject {
    @Published var slug: String?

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
    }

    func clear() {
        slug = nil
        UserDefaults.standard.removeObject(forKey: Self.key)
    }
}
