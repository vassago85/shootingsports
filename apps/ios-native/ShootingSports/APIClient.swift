import Foundation

enum APIError: Error, LocalizedError, Equatable {
    case network
    case unauthorized
    case http(Int, String)
    case decoding

    var errorDescription: String? {
        switch self {
        case .network:
            return "Can't reach the server. Check your connection, then try again."
        case .unauthorized:
            return "Sign in to continue."
        case .http(_, let message):
            return message
        case .decoding:
            return "Couldn't read the server response."
        }
    }
}

enum LoginFailure: Equatable {
    case invalid
    case network
}

func classifyLoginError(_ error: Error) -> LoginFailure {
    if let api = error as? APIError, api == .network {
        return .network
    }
    return .invalid
}

final class APIClient {
    static let shared = APIClient()

    var baseURL: URL
    var tokenProvider: () -> String?
    var onUnauthorized: (() -> Void)?

    private let session: URLSession
    private let decoder: JSONDecoder

    init(baseURL: URL = APIClient.defaultBaseURL, session: URLSession = .shared) {
        self.baseURL = baseURL
        self.session = session
        self.tokenProvider = { nil }
        self.decoder = JSONDecoder()
    }

    static var defaultBaseURL: URL {
        #if DEBUG
        if let override = ProcessInfo.processInfo.environment["SHOOTINGSPORTS_API_URL"],
           let url = URL(string: override) {
            return url
        }
        #endif
        return URL(string: "https://shootingsports.co.za")!
    }

    func get<T: Decodable>(_ path: String, query: [String: String] = [:]) async throws -> T {
        try await send(path: path, method: "GET", query: query, body: Optional<Data>.none)
    }

    func post<T: Decodable, B: Encodable>(_ path: String, body: B) async throws -> T {
        try await send(path: path, method: "POST", query: [:], body: body)
    }

    func postEmpty(_ path: String, body: some Encodable) async throws {
        let _: EmptyResponse = try await send(path: path, method: "POST", query: [:], body: body, allowEmpty: true)
    }

    func delete(_ path: String) async throws {
        let _: EmptyResponse = try await send(path: path, method: "DELETE", query: [:], body: Optional<Data>.none, allowEmpty: true)
    }

    func patch<T: Decodable, B: Encodable>(_ path: String, body: B) async throws -> T {
        try await send(path: path, method: "PATCH", query: [:], body: body)
    }

    private func send<T: Decodable, B: Encodable>(
        path: String,
        method: String,
        query: [String: String],
        body: B?,
        allowEmpty: Bool = false
    ) async throws -> T {
        let base = baseURL.absoluteString.hasSuffix("/") ? baseURL.absoluteString : baseURL.absoluteString + "/"
        let relative = path.hasPrefix("/") ? String(path.dropFirst()) : path
        guard var components = URLComponents(string: base + relative) else { throw APIError.decoding }
        if !query.isEmpty {
            components.queryItems = query.map { URLQueryItem(name: $0.key, value: $0.value) }
        }
        guard let url = components.url else { throw APIError.decoding }

        var request = URLRequest(url: url)
        request.httpMethod = method
        request.setValue("application/json", forHTTPHeaderField: "Accept")
        if let token = tokenProvider() {
            request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        if let body {
            request.setValue("application/json", forHTTPHeaderField: "Content-Type")
            request.httpBody = try JSONEncoder().encode(body)
        }

        let data: Data
        let response: URLResponse
        do {
            (data, response) = try await session.data(for: request)
        } catch {
            throw APIError.network
        }

        guard let http = response as? HTTPURLResponse else { throw APIError.network }
        if http.statusCode == 401 {
            onUnauthorized?()
            throw APIError.unauthorized
        }
        if !(200..<300).contains(http.statusCode) {
            throw APIError.http(http.statusCode, message(from: data, status: http.statusCode))
        }
        if allowEmpty && (data.isEmpty || http.statusCode == 204) {
            return EmptyResponse() as! T
        }
        do {
            return try decoder.decode(T.self, from: data)
        } catch {
            if allowEmpty { return EmptyResponse() as! T }
            throw APIError.decoding
        }
    }

    private func message(from data: Data, status: Int) -> String {
        if let body = try? decoder.decode(LaravelErrorBody.self, from: data) {
            if let first = body.errors?.values.first?.first, !first.isEmpty {
                return first
            }
            if let message = body.message, !message.isEmpty {
                return message
            }
        }
        if status == 422 || status == 401 {
            return "That email and password don't match. Check them and try again."
        }
        return "Couldn't load that. Try again."
    }
}

private struct EmptyResponse: Decodable {
    init() {}
    init(from decoder: Decoder) throws {}
}

struct LoginBody: Encodable {
    let email: String
    let password: String
    let deviceName: String

    enum CodingKeys: String, CodingKey {
        case email, password
        case deviceName = "device_name"
    }
}

struct SaveEventBody: Encodable {
    let eventId: Int
    enum CodingKeys: String, CodingKey { case eventId = "event_id" }
}

enum ShootingSportsAPI {
    static func events(limit: Int? = nil, filters: EventQuery = EventQuery()) async throws -> EventsEnvelope {
        var query = filters.queryItems()
        if let limit { query["limit"] = String(limit) }
        return try await APIClient.shared.get("/api/v1/events", query: query)
    }

    static func event(slug: String) async throws -> EventDetail {
        let envelope: DataEnvelope<EventDetail> = try await APIClient.shared.get("/api/v1/events/\(slug)")
        return envelope.data
    }

    static func map() async throws -> MapPayload {
        try await APIClient.shared.get("/api/v1/map")
    }

    static func organisations(province: String?) async throws -> [Organisation] {
        var query: [String: String] = [:]
        if let province { query["province"] = province }
        let envelope: DataEnvelope<[Organisation]> = try await APIClient.shared.get("/api/v1/organisations", query: query)
        return envelope.data
    }

    static func organisation(slug: String) async throws -> OrganisationDetail {
        let envelope: DataEnvelope<OrganisationDetail> = try await APIClient.shared.get("/api/v1/organisations/\(slug)")
        return envelope.data
    }

    static func venues(province: String?) async throws -> [Venue] {
        var query: [String: String] = [:]
        if let province { query["province"] = province }
        let envelope: DataEnvelope<[Venue]> = try await APIClient.shared.get("/api/v1/venues", query: query)
        return envelope.data
    }

    static func venue(slug: String) async throws -> VenueDetail {
        let envelope: DataEnvelope<VenueDetail> = try await APIClient.shared.get("/api/v1/venues/\(slug)")
        return envelope.data
    }

    static func providers(province: String?, category: String?) async throws -> [Provider] {
        var query: [String: String] = [:]
        if let province { query["province"] = province }
        if let category { query["category"] = category }
        let envelope: DataEnvelope<[Provider]> = try await APIClient.shared.get("/api/v1/providers", query: query)
        return envelope.data
    }

    static func provider(slug: String) async throws -> ProviderDetail {
        let envelope: DataEnvelope<ProviderDetail> = try await APIClient.shared.get("/api/v1/providers/\(slug)")
        return envelope.data
    }

    static func disciplines() async throws -> [Discipline] {
        let envelope: DataEnvelope<[Discipline]> = try await APIClient.shared.get("/api/v1/disciplines")
        return envelope.data
    }

    static func login(email: String, password: String) async throws -> LoginResponse {
        try await APIClient.shared.post("/api/v1/auth/login", body: LoginBody(email: email, password: password, deviceName: "iPhone"))
    }

    static func logout() async throws {
        try await APIClient.shared.postEmpty("/api/v1/auth/logout", body: [String: String]())
    }

    static func me() async throws -> MeProfile {
        let envelope: DataEnvelope<MeProfile> = try await APIClient.shared.get("/api/v1/me")
        return envelope.data
    }

    static func feed() async throws -> MeFeedEnvelope {
        try await APIClient.shared.get("/api/v1/me/feed")
    }

    static func capabilities() async throws -> [CapabilityCard] {
        let envelope: DataEnvelope<[CapabilityCard]> = try await APIClient.shared.get("/api/v1/me/capabilities")
        return envelope.data
    }

    static func savedEvents() async throws -> [EventCard] {
        let envelope: DataEnvelope<[EventCard]> = try await APIClient.shared.get("/api/v1/me/saved-events")
        return envelope.data
    }

    static func save(eventId: Int) async throws {
        try await APIClient.shared.postEmpty("/api/v1/me/saved-events", body: SaveEventBody(eventId: eventId))
    }

    static func unsave(eventId: Int) async throws {
        try await APIClient.shared.delete("/api/v1/me/saved-events/\(eventId)")
    }

    static func managedEvents() async throws -> [EventCard] {
        let envelope: DataEnvelope<[EventCard]> = try await APIClient.shared.get("/api/v1/me/events")
        return envelope.data
    }

    static func updateManagedEventStatus(eventId: Int, status: String) async throws -> ManagedEventStatus {
        try await APIClient.shared.patch("/api/v1/me/events/\(eventId)/status", body: ManagedEventStatusBody(status: status))
    }

    static func updateDirectorEntryAlerts(enabled: Bool) async throws -> MeProfile {
        let envelope: DataEnvelope<MeProfile> = try await APIClient.shared.patch(
            "/api/v1/me",
            body: DirectorEntryAlertsBody(directorEntryAlertsEnabled: enabled)
        )
        return envelope.data
    }

    static func managedEntries(eventId: Int) async throws -> ManagedEntriesPayload {
        let envelope: DataEnvelope<ManagedEntriesPayload> = try await APIClient.shared.get("/api/v1/me/events/\(eventId)/entries")
        return envelope.data
    }

    static func confirmAttendance(eventId: Int, entryId: Int) async throws -> AttendanceConfirmation {
        try await APIClient.shared.post("/api/v1/me/events/\(eventId)/entries/\(entryId)/attendance", body: [String: String]())
    }

    static func managedEnquiries() async throws -> [ManagedEnquiry] {
        let envelope: DataEnvelope<[ManagedEnquiry]> = try await APIClient.shared.get("/api/v1/me/enquiries")
        return envelope.data
    }

    static func markEnquiryRead(id: Int) async throws {
        try await APIClient.shared.postEmpty("/api/v1/me/enquiries/\(id)/read", body: [String: String]())
    }

    static func attendanceLog(year: Int? = nil) async throws -> MeLogResponse {
        var query: [String: String] = [:]
        if let year { query["year"] = String(year) }
        return try await APIClient.shared.get("/api/v1/me/log", query: query)
    }
}

struct DirectorEntryAlertsBody: Encodable {
    let directorEntryAlertsEnabled: Bool

    enum CodingKeys: String, CodingKey {
        case directorEntryAlertsEnabled = "director_entry_alerts_enabled"
    }
}

struct ManagedEventStatusBody: Encodable {
    let status: String
}

struct ManagedEventStatus: Decodable {
    let eventId: Int
    let status: String
    let statusLabel: String

    enum CodingKeys: String, CodingKey {
        case status
        case eventId = "event_id"
        case statusLabel = "status_label"
    }
}

enum ManagedMatchStatus: String, CaseIterable, Identifiable {
    case planned
    case confirmed
    case entriesOpen = "entries_open"
    case full
    case postponed
    case cancelled

    var id: String { rawValue }

    var label: String {
        switch self {
        case .planned: return "Planned"
        case .confirmed: return "Confirmed"
        case .entriesOpen: return "Entries open"
        case .full: return "Full"
        case .postponed: return "Postponed"
        case .cancelled: return "Cancelled"
        }
    }

    static func label(for raw: String?) -> String {
        guard let raw, let status = ManagedMatchStatus(rawValue: raw) else {
            return raw?.replacingOccurrences(of: "_", with: " ").capitalized ?? "Status"
        }
        return status.label
    }
}

struct EventQuery: Equatable {
    var family: String?
    var discipline: String?
    var province: String?
    var venue: String?
    var novice = false
    var weekend = false
    var from: String?
    var to: String?

    func queryItems() -> [String: String] {
        var query: [String: String] = [:]
        if let family { query["family"] = family }
        if let discipline { query["discipline"] = discipline }
        if let province { query["province"] = province }
        if let venue { query["venue"] = venue }
        if novice { query["novice"] = "1" }
        if weekend { query["weekend"] = "1" }
        if let from { query["from"] = from }
        if let to { query["to"] = to }
        return query
    }
}
