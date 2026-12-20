import SwiftUI

/// Shooter attendance log — the mobile mirror of the web `/me/log`
/// page. Pulls from `GET /api/v1/me/log`, with a year chip strip and
/// rows that tap through to match detail when the linked event is
/// still on the site. Exports (CSV, SAPS activity record) stay on
/// the website for this version.
struct AttendanceLogView: View {
    @State private var payload: MeLogResponse?
    @State private var selectedYear: Int?
    @State private var loading = false
    @State private var error: String?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                Text("ATTENDANCE LOG")
                    .font(Brand.display(26))
                    .foregroundStyle(Brand.ink)
                Text("Every match you've attended. Taps open the match page when it's still on the site. Exports and the SAPS activity record stay on the website.")
                    .font(Brand.body(14))
                    .foregroundStyle(Brand.muted)

                if loading && payload == nil {
                    ProgressView().frame(maxWidth: .infinity)
                }
                if let error {
                    ErrorRow(message: error)
                }

                if let payload {
                    if !payload.meta.years.isEmpty {
                        yearChipStrip(payload.meta.years)
                    }

                    if payload.data.isEmpty {
                        EmptyState(message: emptyMessage(for: payload))
                    } else {
                        ForEach(payload.data) { entry in
                            AttendanceLogRow(entry: entry)
                        }
                    }
                }
            }
            .padding(20)
        }
        .screenBackground()
        .navigationTitle("Attendance log")
        .navigationBarTitleDisplayMode(.inline)
        .task { await load(year: nil) }
        .refreshable { await load(year: selectedYear) }
    }

    @ViewBuilder
    private func yearChipStrip(_ years: [Int]) -> some View {
        ScrollView(.horizontal, showsIndicators: false) {
            HStack(spacing: 8) {
                ForEach(years, id: \.self) { year in
                    FilterChip(title: String(year), selected: selectedYear == year) {
                        guard selectedYear != year else { return }
                        selectedYear = year
                        Task { await load(year: year) }
                    }
                }
            }
            .padding(.vertical, 2)
        }
    }

    private func emptyMessage(for payload: MeLogResponse) -> String {
        if let selectedYear, selectedYear != payload.meta.currentYear {
            return "No logged matches in \(selectedYear)."
        }
        return "No logged matches yet. Attend a match and it shows up here."
    }

    private func load(year: Int?) async {
        loading = true
        error = nil
        do {
            let response = try await ShootingSportsAPI.attendanceLog(year: year)
            payload = response
            // First load: default to the newest logged year, or the
            // current year for brand-new accounts with no history.
            if selectedYear == nil {
                selectedYear = response.meta.years.first ?? response.meta.currentYear
            }
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }
}

private struct AttendanceLogRow: View {
    let entry: AttendedEvent

    var body: some View {
        let subtitle = [entry.disciplineName, entry.hostName, entry.venueName]
            .compactMap { $0 }
            .filter { !$0.isEmpty }
            .joined(separator: " · ")
        let resultLine = resultLine(for: entry)
        let tappable = entry.eventSlug != nil

        let content = VStack(alignment: .leading, spacing: 4) {
            HStack {
                Text(formattedDate(entry.eventDate))
                    .font(Brand.mono(12, semibold: true))
                    .foregroundStyle(Brand.muted)
                Spacer()
                if entry.directorConfirmed {
                    Text("CONFIRMED")
                        .font(Brand.mono(10, semibold: true))
                        .foregroundStyle(Brand.link)
                        .padding(.horizontal, 8)
                        .padding(.vertical, 3)
                        .background(Brand.lime.opacity(0.18))
                        .clipShape(Capsule())
                        .overlay(Capsule().stroke(Brand.chipBorder, lineWidth: 1))
                }
            }
            Text(entry.eventName ?? "Match")
                .font(Brand.body(16, weight: .semibold))
                .foregroundStyle(Brand.ink)
            if !subtitle.isEmpty {
                Text(subtitle)
                    .font(Brand.body(14))
                    .foregroundStyle(Brand.muted)
            }
            if let resultLine {
                Text(resultLine)
                    .font(Brand.mono(12))
                    .foregroundStyle(Brand.muted)
            }
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Brand.card)
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
        .clipShape(RoundedRectangle(cornerRadius: 14))

        if tappable, let slug = entry.eventSlug {
            NavigationLink(value: AppRoute.match(slug)) { content }
                .buttonStyle(.plain)
        } else {
            content
        }
    }

    private func resultLine(for entry: AttendedEvent) -> String? {
        var parts: [String] = []
        if let division = entry.division, !division.isEmpty { parts.append(division) }
        if let classification = entry.classification, !classification.isEmpty { parts.append(classification) }
        if let placing = entry.placing {
            if let fieldSize = entry.fieldSize, fieldSize > 0 {
                parts.append("Placed \(placing) of \(fieldSize)")
            } else {
                parts.append("Placed \(placing)")
            }
        }
        if let score = entry.score, !score.isEmpty { parts.append("Score \(score)") }
        return parts.isEmpty ? nil : parts.joined(separator: " · ")
    }

    private func formattedDate(_ raw: String?) -> String {
        guard let raw, !raw.isEmpty else { return "—" }
        let inFormatter = DateFormatter()
        inFormatter.dateFormat = "yyyy-MM-dd"
        inFormatter.locale = Locale(identifier: "en_US_POSIX")
        guard let date = inFormatter.date(from: raw) else { return raw }
        let out = DateFormatter()
        out.dateFormat = "dd MMM yyyy"
        out.locale = Locale(identifier: "en_GB")
        return out.string(from: date)
    }
}
