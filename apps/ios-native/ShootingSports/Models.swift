import Foundation

struct DataEnvelope<T: Decodable>: Decodable {
    let data: T
}

struct EventsEnvelope: Decodable {
    let data: [EventCard]
    let meta: EventsMeta?
}

struct MeFeedEnvelope: Decodable {
    let data: MeFeedData
    let meta: MeFeedMeta
}

struct MeFeedData: Decodable {
    let saved: [EventCard]
    let thisWeekend: [EventCard]
    let nearYou: [EventCard]
    let next30Days: [EventCard]

    enum CodingKeys: String, CodingKey {
        case saved
        case thisWeekend = "this_weekend"
        case nearYou = "near_you"
        case next30Days = "next_30_days"
    }
}

struct MeFeedMeta: Decodable {
    let hasFollows: Bool
    let needsProvince: Bool
    let hasHomeVenue: Bool

    enum CodingKeys: String, CodingKey {
        case hasFollows = "has_follows"
        case needsProvince = "needs_province"
        case hasHomeVenue = "has_home_venue"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        hasFollows = try container.decodeIfPresent(Bool.self, forKey: .hasFollows) ?? false
        needsProvince = try container.decodeIfPresent(Bool.self, forKey: .needsProvince) ?? false
        hasHomeVenue = try container.decodeIfPresent(Bool.self, forKey: .hasHomeVenue) ?? false
    }
}

struct EventsMeta: Decodable {
    let count: Int?
    let suggestion: FilterSuggestion?
}

struct FilterSuggestion: Decodable {
    let filter: String
    let wouldShow: Int

    enum CodingKeys: String, CodingKey {
        case filter
        case wouldShow = "would_show"
    }
}

struct NamedRef: Decodable, Hashable {
    let slug: String
    let name: String
}

struct VenueSummary: Decodable, Hashable {
    let slug: String
    let name: String
    let town: String?
    let province: String?
    let provinceSlug: String?
    let lat: Double?
    let lng: Double?

    enum CodingKeys: String, CodingKey {
        case slug, name, town, province, lat, lng
        case provinceSlug = "province_slug"
    }
}

struct HostOrganisation: Decodable, Hashable {
    let slug: String
    let name: String
    let shortName: String?
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case slug, name
        case shortName = "short_name"
        case logoUrl = "logo_url"
    }
}

struct EventHost: Decodable, Hashable {
    let name: String
    let organisation: HostOrganisation?
}

struct EventDiscipline: Decodable, Hashable {
    let slug: String
    let name: String
    let displayName: String?
    let family: String?
    let photoUrl: String?

    enum CodingKeys: String, CodingKey {
        case slug, name, family
        case displayName = "display_name"
        case photoUrl = "photo_url"
    }
}

struct EventCard: Decodable, Identifiable, Hashable {
    let id: Int
    let slug: String
    let title: String
    let startsAt: String?
    let endsAt: String?
    let locationLabel: String
    let url: String
    let noviceFriendly: Bool?
    let venue: VenueSummary?
    let host: EventHost?
    let disciplines: [EventDiscipline]
    let bannerUrl: String?
    let status: String?

    enum CodingKeys: String, CodingKey {
        case id, slug, title, url, venue, host, disciplines, status
        case startsAt = "starts_at"
        case endsAt = "ends_at"
        case locationLabel = "location_label"
        case noviceFriendly = "novice_friendly"
        case bannerUrl = "banner_url"
    }

    init(
        id: Int,
        slug: String,
        title: String,
        startsAt: String?,
        endsAt: String? = nil,
        locationLabel: String = "",
        url: String = "",
        noviceFriendly: Bool? = nil,
        venue: VenueSummary? = nil,
        host: EventHost? = nil,
        disciplines: [EventDiscipline] = [],
        bannerUrl: String? = nil,
        status: String? = nil
    ) {
        self.id = id
        self.slug = slug
        self.title = title
        self.startsAt = startsAt
        self.endsAt = endsAt
        self.locationLabel = locationLabel
        self.url = url
        self.noviceFriendly = noviceFriendly
        self.venue = venue
        self.host = host
        self.disciplines = disciplines
        self.bannerUrl = bannerUrl
        self.status = status
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(Int.self, forKey: .id)
        slug = try container.decode(String.self, forKey: .slug)
        title = try container.decode(String.self, forKey: .title)
        startsAt = try container.decodeIfPresent(String.self, forKey: .startsAt)
        endsAt = try container.decodeIfPresent(String.self, forKey: .endsAt)
        locationLabel = try container.decodeIfPresent(String.self, forKey: .locationLabel) ?? ""
        url = try container.decodeIfPresent(String.self, forKey: .url) ?? ""
        noviceFriendly = try container.decodeIfPresent(Bool.self, forKey: .noviceFriendly)
        venue = try container.decodeIfPresent(VenueSummary.self, forKey: .venue)
        host = try container.decodeIfPresent(EventHost.self, forKey: .host)
        disciplines = try container.decodeIfPresent([EventDiscipline].self, forKey: .disciplines) ?? []
        bannerUrl = try container.decodeIfPresent(String.self, forKey: .bannerUrl)
        status = try container.decodeIfPresent(String.self, forKey: .status)
    }

    var photoURL: String? {
        if let bannerUrl, !bannerUrl.isEmpty { return bannerUrl }
        return disciplines.first?.photoUrl
    }

    var disciplineLabel: String {
        disciplines.first?.displayName ?? disciplines.first?.name ?? ""
    }

    var hostLabel: String {
        host?.organisation?.shortName ?? host?.name ?? ""
    }
}

struct EventDetail: Decodable {
    let id: Int
    let slug: String
    let title: String
    let startsAt: String?
    let endsAt: String?
    let locationLabel: String
    let url: String
    let description: String?
    let entryUrl: String?
    let venue: VenueSummary?
    let host: EventHost?
    let disciplines: [EventDiscipline]
    let bannerUrl: String?
    let level: String?
    let entryFeeCents: Int?
    let memberFeeCents: Int?
    let roundCount: Int?
    let stageCount: Int?
    let targetCount: Int?
    let noviceFriendly: Bool?

    enum CodingKeys: String, CodingKey {
        case id, slug, title, url, description, venue, host, disciplines, level
        case startsAt = "starts_at"
        case endsAt = "ends_at"
        case locationLabel = "location_label"
        case entryUrl = "entry_url"
        case bannerUrl = "banner_url"
        case entryFeeCents = "entry_fee_cents"
        case memberFeeCents = "member_fee_cents"
        case roundCount = "round_count"
        case stageCount = "stage_count"
        case targetCount = "target_count"
        case noviceFriendly = "novice_friendly"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(Int.self, forKey: .id)
        slug = try container.decode(String.self, forKey: .slug)
        title = try container.decode(String.self, forKey: .title)
        startsAt = try container.decodeIfPresent(String.self, forKey: .startsAt)
        endsAt = try container.decodeIfPresent(String.self, forKey: .endsAt)
        locationLabel = try container.decodeIfPresent(String.self, forKey: .locationLabel) ?? ""
        url = try container.decode(String.self, forKey: .url)
        description = try container.decodeIfPresent(String.self, forKey: .description)
        entryUrl = try container.decodeIfPresent(String.self, forKey: .entryUrl)
        venue = try container.decodeIfPresent(VenueSummary.self, forKey: .venue)
        host = try container.decodeIfPresent(EventHost.self, forKey: .host)
        disciplines = try container.decodeIfPresent([EventDiscipline].self, forKey: .disciplines) ?? []
        bannerUrl = try container.decodeIfPresent(String.self, forKey: .bannerUrl)
        level = try container.decodeIfPresent(String.self, forKey: .level)
        entryFeeCents = try container.decodeIfPresent(Int.self, forKey: .entryFeeCents)
        memberFeeCents = try container.decodeIfPresent(Int.self, forKey: .memberFeeCents)
        roundCount = try container.decodeIfPresent(Int.self, forKey: .roundCount)
        stageCount = try container.decodeIfPresent(Int.self, forKey: .stageCount)
        targetCount = try container.decodeIfPresent(Int.self, forKey: .targetCount)
        noviceFriendly = try container.decodeIfPresent(Bool.self, forKey: .noviceFriendly)
    }

    var photoURL: String? {
        if let bannerUrl, !bannerUrl.isEmpty { return bannerUrl }
        return disciplines.first?.photoUrl
    }
}

struct MapPayload: Decodable {
    let pins: [MapPin]
    let totalMatches: Int

    enum CodingKeys: String, CodingKey {
        case pins
        case totalMatches = "total_matches"
    }
}

struct MapPin: Decodable, Identifiable, Hashable {
    var id: String { slug }
    let slug: String
    let name: String
    let town: String?
    let province: String?
    let provinceSlug: String?
    let lat: Double
    let lng: Double
    let count: Int

    enum CodingKeys: String, CodingKey {
        case slug, name, town, province, lat, lng, count
        case provinceSlug = "province_slug"
    }
}

struct Organisation: Decodable, Identifiable, Hashable {
    let id: Int
    let slug: String
    let name: String
    let town: String?
    let province: String?
    let provinceSlug: String?
    let group: String?
    let visitorsWelcome: Bool?
    let disciplines: [NamedRef]
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case id, slug, name, town, province, group, disciplines
        case provinceSlug = "province_slug"
        case visitorsWelcome = "visitors_welcome"
        case logoUrl = "logo_url"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(Int.self, forKey: .id)
        slug = try container.decode(String.self, forKey: .slug)
        name = try container.decode(String.self, forKey: .name)
        town = try container.decodeIfPresent(String.self, forKey: .town)
        province = try container.decodeIfPresent(String.self, forKey: .province)
        provinceSlug = try container.decodeIfPresent(String.self, forKey: .provinceSlug)
        group = try container.decodeIfPresent(String.self, forKey: .group)
        visitorsWelcome = try container.decodeIfPresent(Bool.self, forKey: .visitorsWelcome)
        disciplines = try container.decodeIfPresent([NamedRef].self, forKey: .disciplines) ?? []
        logoUrl = try container.decodeIfPresent(String.self, forKey: .logoUrl)
    }
}

struct OrganisationDetail: Decodable {
    let slug: String
    let name: String
    let typeLabel: String?
    let town: String?
    let province: String?
    let description: String?
    let phone: String?
    let email: String?
    let websiteUrl: String?
    let facebookUrl: String?
    let instagramUrl: String?
    let url: String
    let disciplines: [NamedRef]
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case slug, name, town, province, description, phone, email, url, disciplines
        case typeLabel = "type_label"
        case websiteUrl = "website_url"
        case facebookUrl = "facebook_url"
        case instagramUrl = "instagram_url"
        case logoUrl = "logo_url"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        slug = try container.decode(String.self, forKey: .slug)
        name = try container.decode(String.self, forKey: .name)
        typeLabel = try container.decodeIfPresent(String.self, forKey: .typeLabel)
        town = try container.decodeIfPresent(String.self, forKey: .town)
        province = try container.decodeIfPresent(String.self, forKey: .province)
        description = try container.decodeIfPresent(String.self, forKey: .description)
        phone = try container.decodeIfPresent(String.self, forKey: .phone)
        email = try container.decodeIfPresent(String.self, forKey: .email)
        websiteUrl = try container.decodeIfPresent(String.self, forKey: .websiteUrl)
        facebookUrl = try container.decodeIfPresent(String.self, forKey: .facebookUrl)
        instagramUrl = try container.decodeIfPresent(String.self, forKey: .instagramUrl)
        url = try container.decodeIfPresent(String.self, forKey: .url) ?? ""
        disciplines = try container.decodeIfPresent([NamedRef].self, forKey: .disciplines) ?? []
        logoUrl = try container.decodeIfPresent(String.self, forKey: .logoUrl)
    }
}

struct Venue: Decodable, Identifiable, Hashable {
    let id: Int
    let slug: String
    let name: String
    let town: String?
    let province: String?
    let provinceSlug: String?
    let summary: String?
    let upcomingCount: Int
    let lat: Double?
    let lng: Double?
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case id, slug, name, town, province, summary, lat, lng
        case provinceSlug = "province_slug"
        case upcomingCount = "upcoming_count"
        case logoUrl = "logo_url"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(Int.self, forKey: .id)
        slug = try container.decode(String.self, forKey: .slug)
        name = try container.decode(String.self, forKey: .name)
        town = try container.decodeIfPresent(String.self, forKey: .town)
        province = try container.decodeIfPresent(String.self, forKey: .province)
        provinceSlug = try container.decodeIfPresent(String.self, forKey: .provinceSlug)
        summary = try container.decodeIfPresent(String.self, forKey: .summary)
        upcomingCount = try container.decodeIfPresent(Int.self, forKey: .upcomingCount) ?? 0
        lat = try container.decodeIfPresent(Double.self, forKey: .lat)
        lng = try container.decodeIfPresent(Double.self, forKey: .lng)
        logoUrl = try container.decodeIfPresent(String.self, forKey: .logoUrl)
    }
}

struct VenueDetail: Decodable {
    let slug: String
    let name: String
    let town: String?
    let province: String?
    let address: String?
    let summary: String?
    let description: String?
    let url: String
    let lat: Double?
    let lng: Double?
    let upcomingCount: Int?
    let upcomingEvents: [EventCard]
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case slug, name, town, province, address, summary, description, url, lat, lng
        case upcomingCount = "upcoming_count"
        case upcomingEvents = "upcoming_events"
        case logoUrl = "logo_url"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        slug = try container.decode(String.self, forKey: .slug)
        name = try container.decode(String.self, forKey: .name)
        town = try container.decodeIfPresent(String.self, forKey: .town)
        province = try container.decodeIfPresent(String.self, forKey: .province)
        address = try container.decodeIfPresent(String.self, forKey: .address)
        summary = try container.decodeIfPresent(String.self, forKey: .summary)
        description = try container.decodeIfPresent(String.self, forKey: .description)
        url = try container.decodeIfPresent(String.self, forKey: .url) ?? ""
        lat = try container.decodeIfPresent(Double.self, forKey: .lat)
        lng = try container.decodeIfPresent(Double.self, forKey: .lng)
        upcomingCount = try container.decodeIfPresent(Int.self, forKey: .upcomingCount)
        upcomingEvents = try container.decodeIfPresent([EventCard].self, forKey: .upcomingEvents) ?? []
        logoUrl = try container.decodeIfPresent(String.self, forKey: .logoUrl)
    }
}

struct Provider: Decodable, Identifiable, Hashable {
    let id: Int
    let slug: String
    let name: String
    let category: String?
    let categoryLabel: String?
    let town: String?
    let province: String?
    let tagline: String?
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case id, slug, name, category, town, province, tagline
        case categoryLabel = "category_label"
        case logoUrl = "logo_url"
    }
}

struct ProviderDetail: Decodable {
    let slug: String
    let name: String
    let categoryLabel: String?
    let town: String?
    let province: String?
    let tagline: String?
    let description: String?
    let phone: String?
    let email: String?
    let websiteUrl: String?
    let url: String
    let lat: Double?
    let lng: Double?
    let logoUrl: String?

    enum CodingKeys: String, CodingKey {
        case slug, name, town, province, tagline, description, phone, email, url, lat, lng
        case categoryLabel = "category_label"
        case websiteUrl = "website_url"
        case logoUrl = "logo_url"
    }
}

struct Discipline: Decodable, Identifiable, Hashable {
    let id: Int
    let slug: String
    let name: String
    let displayName: String
    let family: String?

    enum CodingKeys: String, CodingKey {
        case id, slug, name, family
        case displayName = "display_name"
    }
}

struct LoginResponse: Decodable {
    let token: String
    let user: LoginUser
}

struct LoginUser: Decodable {
    let data: StoredUser?
    let id: Int?
    let name: String?
    let email: String?

    func resolved() -> StoredUser {
        data ?? StoredUser(id: id ?? 0, name: name ?? "", email: email ?? "")
    }
}

struct StoredUser: Codable, Hashable {
    let id: Int
    let name: String
    let email: String
}

struct MeProfile: Decodable {
    let id: Int
    let name: String
    let email: String
    let plan: String?
    let isPro: Bool
    let onTrial: Bool
    let trialDaysRemaining: Int
    let hasDeskAccess: Bool
    let homeProvinceSlug: String?
    let clubEntriesAvailable: Bool
    let directorEntryAlertsAvailable: Bool
    let directorEntryAlertsEnabled: Bool

    enum CodingKeys: String, CodingKey {
        case id, name, email, plan
        case isPro = "is_pro"
        case onTrial = "on_trial"
        case trialDaysRemaining = "trial_days_remaining"
        case hasDeskAccess = "has_desk_access"
        case homeProvinceSlug = "home_province_slug"
        case clubEntriesAvailable = "club_entries_available"
        case directorEntryAlertsAvailable = "director_entry_alerts_available"
        case directorEntryAlertsEnabled = "director_entry_alerts_enabled"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(Int.self, forKey: .id)
        name = try container.decode(String.self, forKey: .name)
        email = try container.decode(String.self, forKey: .email)
        plan = try container.decodeIfPresent(String.self, forKey: .plan)
        isPro = try container.decodeIfPresent(Bool.self, forKey: .isPro) ?? false
        onTrial = try container.decodeIfPresent(Bool.self, forKey: .onTrial) ?? false
        trialDaysRemaining = try container.decodeIfPresent(Int.self, forKey: .trialDaysRemaining) ?? 0
        hasDeskAccess = try container.decodeIfPresent(Bool.self, forKey: .hasDeskAccess) ?? false
        homeProvinceSlug = try container.decodeIfPresent(String.self, forKey: .homeProvinceSlug)
        clubEntriesAvailable = try container.decodeIfPresent(Bool.self, forKey: .clubEntriesAvailable) ?? false
        directorEntryAlertsAvailable = try container.decodeIfPresent(Bool.self, forKey: .directorEntryAlertsAvailable) ?? false
        directorEntryAlertsEnabled = try container.decodeIfPresent(Bool.self, forKey: .directorEntryAlertsEnabled) ?? false
    }
}

struct ManagedEntriesPayload: Decodable {
    let eventId: Int
    let title: String
    let entries: [ManagedEntry]
    let teamEntries: [ManagedTeamEntry]

    enum CodingKeys: String, CodingKey {
        case title, entries
        case eventId = "event_id"
        case teamEntries = "team_entries"
    }
}

struct ManagedEntry: Decodable, Identifiable {
    let id: Int
    let shooterName: String?
    let shooterEmail: String?
    let division: String?
    let statusLabel: String?
    let paymentLabel: String?
    let attendanceConfirmed: Bool

    enum CodingKeys: String, CodingKey {
        case id, division
        case shooterName = "shooter_name"
        case shooterEmail = "shooter_email"
        case statusLabel = "status_label"
        case paymentLabel = "payment_label"
        case attendanceConfirmed = "attendance_confirmed"
    }
}

struct ManagedTeamEntry: Decodable, Identifiable {
    let id: Int
    let teamName: String
    let captainName: String?
    let captainEmail: String?
    let captainPhone: String?
    let memberCount: Int
    let hasProofOfPayment: Bool

    enum CodingKeys: String, CodingKey {
        case id
        case teamName = "team_name"
        case captainName = "captain_name"
        case captainEmail = "captain_email"
        case captainPhone = "captain_phone"
        case memberCount = "member_count"
        case hasProofOfPayment = "has_proof_of_payment"
    }
}

struct AttendanceConfirmation: Decodable {
    let id: Int
    let attendanceConfirmed: Bool

    enum CodingKeys: String, CodingKey {
        case id
        case attendanceConfirmed = "attendance_confirmed"
    }
}

struct ManagedEnquiry: Decodable, Identifiable {
    let id: Int
    let fromName: String?
    let fromEmail: String?
    let subject: String?
    let preview: String?
    let status: String?
    let readAt: String?

    enum CodingKeys: String, CodingKey {
        case id, subject, preview, status
        case fromName = "from_name"
        case fromEmail = "from_email"
        case readAt = "read_at"
    }
}

/// One row in the shooter attendance log — matches
/// `App\Http\Resources\Api\V1\AttendedEventResource`. All string
/// fields are nullable because the log keeps history even after the
/// linked event or discipline is gone.
struct AttendedEvent: Decodable, Identifiable {
    let id: Int
    let eventDate: String?
    let eventName: String?
    let eventSlug: String?
    let disciplineName: String?
    let hostName: String?
    let venueName: String?
    let division: String?
    let classification: String?
    let placing: Int?
    let fieldSize: Int?
    let score: String?
    let directorConfirmed: Bool

    enum CodingKeys: String, CodingKey {
        case id, division, classification, placing, score
        case eventDate = "event_date"
        case eventName = "event_name"
        case eventSlug = "event_slug"
        case disciplineName = "discipline_name"
        case hostName = "host_name"
        case venueName = "venue_name"
        case fieldSize = "field_size"
        case directorConfirmed = "director_confirmed"
    }

    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        id = try c.decode(Int.self, forKey: .id)
        eventDate = try c.decodeIfPresent(String.self, forKey: .eventDate)
        eventName = try c.decodeIfPresent(String.self, forKey: .eventName)
        eventSlug = try c.decodeIfPresent(String.self, forKey: .eventSlug)
        disciplineName = try c.decodeIfPresent(String.self, forKey: .disciplineName)
        hostName = try c.decodeIfPresent(String.self, forKey: .hostName)
        venueName = try c.decodeIfPresent(String.self, forKey: .venueName)
        division = try c.decodeIfPresent(String.self, forKey: .division)
        classification = try c.decodeIfPresent(String.self, forKey: .classification)
        placing = try c.decodeIfPresent(Int.self, forKey: .placing)
        fieldSize = try c.decodeIfPresent(Int.self, forKey: .fieldSize)
        score = try c.decodeIfPresent(String.self, forKey: .score)
        directorConfirmed = try c.decodeIfPresent(Bool.self, forKey: .directorConfirmed) ?? false
    }
}

struct MeLogMeta: Decodable {
    let years: [Int]
    let currentYear: Int
    let count: Int

    enum CodingKeys: String, CodingKey {
        case years, count
        case currentYear = "current_year"
    }

    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        years = try c.decodeIfPresent([Int].self, forKey: .years) ?? []
        currentYear = try c.decodeIfPresent(Int.self, forKey: .currentYear) ?? 0
        count = try c.decodeIfPresent(Int.self, forKey: .count) ?? 0
    }
}

struct MeLogResponse: Decodable {
    let data: [AttendedEvent]
    let meta: MeLogMeta
}

struct CapabilityCard: Decodable, Identifiable {
    var id: String { kind + title }
    let kind: String
    let title: String
    let summary: String
    let items: [CapabilityItem]
    let primaryAction: CapabilityAction

    enum CodingKeys: String, CodingKey {
        case kind, title, summary, items
        case primaryAction = "primary_action"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        kind = try container.decode(String.self, forKey: .kind)
        title = try container.decode(String.self, forKey: .title)
        summary = try container.decodeIfPresent(String.self, forKey: .summary) ?? ""
        items = try container.decodeIfPresent([CapabilityItem].self, forKey: .items) ?? []
        primaryAction = try container.decode(CapabilityAction.self, forKey: .primaryAction)
    }
}

struct CapabilityItem: Decodable, Hashable {
    let name: String
    let url: String
}

struct CapabilityAction: Decodable, Hashable {
    let label: String
    let url: String
}

struct LaravelErrorBody: Decodable {
    let message: String?
    let errors: [String: [String]]?
}
