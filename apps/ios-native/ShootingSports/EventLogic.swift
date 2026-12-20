import Foundation

enum FeatureFlags {
    static let homePersonalisedFeed = false
}

struct EventBuckets: Equatable {
    let weekend: [EventCard]
    let next30: [EventCard]
    let all: [EventCard]
}

enum EventBucketing {
    static let johannesburg = TimeZone(identifier: "Africa/Johannesburg")!

    static func bucket(_ events: [EventCard], now: Date = Date()) -> EventBuckets {
        var calendar = Calendar(identifier: .gregorian)
        calendar.timeZone = johannesburg
        let today = calendar.startOfDay(for: now)
        let weekend = weekendRange(containing: today, calendar: calendar)
        let in30 = calendar.date(byAdding: .day, value: 30, to: today) ?? today

        var weekendEvents: [EventCard] = []
        var next30: [EventCard] = []
        var weekendIds = Set<Int>()

        for event in events {
            if overlaps(event, start: weekend.start, end: weekend.end) {
                if weekendEvents.count < 6 { weekendEvents.append(event) }
                weekendIds.insert(event.id)
                continue
            }
            if overlaps(event, start: today, end: in30), !weekendIds.contains(event.id), next30.count < 6 {
                next30.append(event)
            }
        }

        return EventBuckets(weekend: weekendEvents, next30: next30, all: Array(events.prefix(6)))
    }

    static func weekendRange(containing day: Date, calendar: Calendar) -> (start: Date, end: Date) {
        let weekday = calendar.component(.weekday, from: day)
        // Matches Android thisWeekendRange: Sunday is today only;
        // Friday and Saturday run through Sunday; Monday to Thursday
        // look forward to the coming Friday through Sunday.
        switch weekday {
        case 1:
            let end = calendar.date(byAdding: .day, value: 1, to: day) ?? day
            return (day, end)
        case 6, 7:
            let daysUntilSunday = weekday == 6 ? 2 : 1
            let sunday = calendar.date(byAdding: .day, value: daysUntilSunday, to: day) ?? day
            let end = calendar.date(byAdding: .day, value: 1, to: sunday) ?? sunday
            return (day, end)
        default:
            let daysUntilFriday = 6 - weekday
            let friday = calendar.date(byAdding: .day, value: daysUntilFriday, to: day) ?? day
            let sunday = calendar.date(byAdding: .day, value: 2, to: friday) ?? friday
            let end = calendar.date(byAdding: .day, value: 1, to: sunday) ?? sunday
            return (friday, end)
        }
    }

    static func overlaps(_ event: EventCard, start: Date, end: Date) -> Bool {
        guard let eventStart = parse(event.startsAt) else { return false }
        let eventEnd = parse(event.endsAt) ?? eventStart
        return eventStart < end && eventEnd >= start
    }

    static func parse(_ value: String?) -> Date? {
        guard let value else { return nil }
        let withFraction = ISO8601DateFormatter()
        withFraction.formatOptions = [.withInternetDateTime, .withFractionalSeconds]
        if let date = withFraction.date(from: value) { return date }
        let plain = ISO8601DateFormatter()
        plain.formatOptions = [.withInternetDateTime]
        return plain.date(from: value)
    }

    static func dayMonth(_ value: String?) -> (day: String, month: String) {
        guard let date = parse(value) else { return ("–", "") }
        var calendar = Calendar(identifier: .gregorian)
        calendar.timeZone = johannesburg
        let day = String(calendar.component(.day, from: date))
        let formatter = DateFormatter()
        formatter.timeZone = johannesburg
        formatter.dateFormat = "MMM"
        return (day, formatter.string(from: date).uppercased())
    }
}

enum DateRangeChoice: String, CaseIterable, Identifiable {
    case any
    case thisWeekend = "this-weekend"
    case next30 = "next-30"
    case next90 = "next-90"

    var id: String { rawValue }

    var label: String {
        switch self {
        case .any: return "Any date"
        case .thisWeekend: return "This weekend"
        case .next30: return "Next 30 days"
        case .next90: return "Next 90 days"
        }
    }
}

func calendarDateBounds(_ choice: DateRangeChoice, now: Date = Date()) -> (from: String?, to: String?, weekend: Bool) {
    var calendar = Calendar(identifier: .gregorian)
    calendar.timeZone = EventBucketing.johannesburg
    let formatter = DateFormatter()
    formatter.calendar = calendar
    formatter.timeZone = EventBucketing.johannesburg
    formatter.dateFormat = "yyyy-MM-dd"
    let today = calendar.startOfDay(for: now)

    switch choice {
    case .any:
        return (nil, nil, false)
    case .thisWeekend:
        return (nil, nil, true)
    case .next30:
        let end = calendar.date(byAdding: .day, value: 30, to: today) ?? today
        return (formatter.string(from: today), formatter.string(from: end), false)
    case .next90:
        let end = calendar.date(byAdding: .day, value: 90, to: today) ?? today
        return (formatter.string(from: today), formatter.string(from: end), false)
    }
}
