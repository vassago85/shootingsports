import XCTest
@testable import ShootingSports

final class NativeAppTests: XCTestCase {
    func testEventListDecodesUnknownFields() throws {
        let json = """
        {
          "data": [
            {
              "id": 9,
              "slug": "club-match",
              "title": "Club match",
              "starts_at": "2026-12-23T00:00:00+00:00",
              "ends_at": null,
              "location_label": "Glencairn · WC",
              "url": "https://shootingsports.co.za/events/club-match",
              "novice_friendly": false,
              "banner_url": null,
              "unexpected_field": "ignored",
              "venue": {
                "slug": "false-bay",
                "name": "False Bay",
                "town": "Glencairn",
                "province": "Western Cape",
                "province_slug": "western-cape",
                "lat": -34.15,
                "lng": 18.43,
                "address": "Quarry"
              },
              "host": {
                "name": "False Bay Sports Shooting Club",
                "organisation": {
                  "slug": "false-bay-sports-shooting-club",
                  "name": "False Bay Sports Shooting Club",
                  "short_name": "FBSSC",
                  "logo_url": null
                }
              },
              "disciplines": [
                {
                  "slug": "trap",
                  "name": "Trap",
                  "display_name": "Trap",
                  "family": "shotgun",
                  "photo_url": "https://example.test/trap.jpg"
                }
              ]
            }
          ],
          "meta": { "count": 1, "suggestion": null, "extra": true }
        }
        """.data(using: .utf8)!

        let envelope = try JSONDecoder().decode(EventsEnvelope.self, from: json)
        XCTAssertEqual(envelope.data.count, 1)
        XCTAssertEqual(envelope.data[0].slug, "club-match")
        XCTAssertEqual(envelope.data[0].hostLabel, "FBSSC")
        XCTAssertEqual(envelope.data[0].disciplineLabel, "Trap")
        XCTAssertEqual(envelope.data[0].photoURL, "https://example.test/trap.jpg")
        XCTAssertEqual(envelope.meta?.count, 1)
    }

    func testManagedMatchStatusLabels() {
        XCTAssertEqual(ManagedMatchStatus.label(for: "entries_open"), "Entries open")
        XCTAssertEqual(ManagedMatchStatus.label(for: "cancelled"), "Cancelled")
        XCTAssertEqual(ManagedMatchStatus.allCases.map(\.rawValue), [
            "planned", "confirmed", "entries_open", "full", "postponed", "cancelled",
        ])
    }

    func testHomeBucketingSeparatesWeekendAndNextThirtyDays() {
        var calendar = Calendar(identifier: .gregorian)
        calendar.timeZone = EventBucketing.johannesburg
        let wednesday = calendar.date(from: DateComponents(timeZone: EventBucketing.johannesburg, year: 2026, month: 12, day: 16, hour: 9))!

        let weekend = EventCard(id: 1, slug: "weekend", title: "Weekend", startsAt: "2026-12-19T08:00:00+02:00")
        let nextWeek = EventCard(id: 2, slug: "next", title: "Next week", startsAt: "2026-12-22T08:00:00+02:00")
        let later = EventCard(id: 3, slug: "later", title: "Later", startsAt: "2027-02-01T08:00:00+02:00")

        let buckets = EventBucketing.bucket([weekend, nextWeek, later], now: wednesday)
        XCTAssertEqual(buckets.weekend.map(\.id), [1])
        XCTAssertEqual(buckets.next30.map(\.id), [2])
        XCTAssertEqual(buckets.all.map(\.id), [1, 2, 3])
    }

    func testMondayWeekendRangeLooksForward() {
        var calendar = Calendar(identifier: .gregorian)
        calendar.timeZone = EventBucketing.johannesburg
        let monday = calendar.date(from: DateComponents(timeZone: EventBucketing.johannesburg, year: 2026, month: 12, day: 21))!
        let range = EventBucketing.weekendRange(containing: calendar.startOfDay(for: monday), calendar: calendar)
        XCTAssertEqual(calendar.component(.day, from: range.start), 25)
        XCTAssertEqual(calendar.component(.day, from: range.end), 28)
    }

    func testCalendarFilterQueryValues() {
        var query = EventQuery()
        query.family = "shotgun"
        query.discipline = "trap"
        query.province = "western-cape"
        query.venue = "false-bay-sports-shooting-range"
        query.novice = true
        query.weekend = true
        query.from = "2026-12-20"
        query.to = "2027-01-19"

        XCTAssertEqual(query.queryItems(), [
            "family": "shotgun",
            "discipline": "trap",
            "province": "western-cape",
            "venue": "false-bay-sports-shooting-range",
            "novice": "1",
            "weekend": "1",
            "from": "2026-12-20",
            "to": "2027-01-19",
        ])

        XCTAssertEqual(Interest.handgun.queryFamily, "handgun")
        XCTAssertEqual(Interest.boltActionRifle.queryFamily, "bolt-action-rifle")
        XCTAssertEqual(Interest.selfLoadingRifle.queryFamily, "self-loading-rifle")
        XCTAssertEqual(Interest.shotgun.queryFamily, "shotgun")
        XCTAssertEqual(Interest.airRifle.queryFamily, "air-rifle")
        XCTAssertEqual(Interest.multigun.queryDiscipline, "multigun")
        XCTAssertNil(Interest.multigun.queryFamily)
        XCTAssertEqual(Interest.allCases.map(\.label), [
            "Handgun",
            "Bolt-action rifle",
            "Self-loading rifle",
            "Shotgun",
            "Air rifle",
            "Multigun",
        ])

        let bounds = calendarDateBounds(.thisWeekend)
        XCTAssertTrue(bounds.weekend)
        XCTAssertNil(bounds.from)
        XCTAssertNil(calendarDateBounds(.any).from)
        XCTAssertNotNil(calendarDateBounds(.next30).from)
    }

    func testLoginErrorMapping() {
        XCTAssertEqual(classifyLoginError(APIError.network), .network)
        XCTAssertEqual(classifyLoginError(APIError.http(422, "These credentials do not match our records.")), .invalid)
        XCTAssertEqual(classifyLoginError(APIError.unauthorized), .invalid)
    }

    func testUnauthorizedResponseClearsStoredToken() async throws {
        KeychainStore.save(token: "stale-token", user: StoredUser(id: 1, name: "Shooter", email: "shooter@example.com"))
        XCTAssertEqual(KeychainStore.token(), "stale-token")

        let configuration = URLSessionConfiguration.ephemeral
        configuration.protocolClasses = [UnauthorizedProtocol.self]
        let client = APIClient(baseURL: URL(string: "https://shootingsports.test")!, session: URLSession(configuration: configuration))
        client.tokenProvider = { KeychainStore.token() }
        client.onUnauthorized = { KeychainStore.clear() }

        do {
            let _: EventsEnvelope = try await client.get("/api/v1/events")
            XCTFail("Expected the 401 response to throw")
        } catch APIError.unauthorized {
            XCTAssertNil(KeychainStore.token())
            XCTAssertNil(KeychainStore.user())
        }

        KeychainStore.clear()
    }
}

private final class UnauthorizedProtocol: URLProtocol {
    override class func canInit(with request: URLRequest) -> Bool { true }
    override class func canonicalRequest(for request: URLRequest) -> URLRequest { request }

    override func startLoading() {
        let response = HTTPURLResponse(
            url: request.url!,
            statusCode: 401,
            httpVersion: nil,
            headerFields: ["Content-Type": "application/json"]
        )!
        client?.urlProtocol(self, didReceive: response, cacheStoragePolicy: .notAllowed)
        client?.urlProtocol(self, didLoad: Data("{\"message\":\"Unauthenticated.\"}".utf8))
        client?.urlProtocolDidFinishLoading(self)
    }

    override func stopLoading() {}
}
