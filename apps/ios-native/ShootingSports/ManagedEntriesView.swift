import SwiftUI

struct ManagedEntriesView: View {
    let eventId: Int
    let title: String

    @State private var payload: ManagedEntriesPayload?
    @State private var loading = false
    @State private var error: String?
    @State private var confirmingId: Int?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                Text(title)
                    .font(Brand.display(26))
                    .foregroundStyle(Brand.ink)
                Text("Shooters and teams who signed up on this site. ID numbers stay on the desk.")
                    .font(Brand.body(14))
                    .foregroundStyle(Brand.muted)

                if loading && payload == nil {
                    ProgressView().frame(maxWidth: .infinity)
                }
                if let error {
                    ErrorRow(message: error)
                }

                if let payload {
                    Text("ENTRIES")
                        .font(Brand.display(20))
                        .foregroundStyle(Brand.ink)
                    if payload.entries.isEmpty {
                        EmptyState(message: "No shooters have entered this match on the site yet.")
                    } else {
                        ForEach(payload.entries) { entry in
                            VStack(alignment: .leading, spacing: 6) {
                                Text(entry.shooterName ?? "Shooter")
                                    .font(Brand.body(16, weight: .semibold))
                                    .foregroundStyle(Brand.ink)
                                if let email = entry.shooterEmail {
                                    Text(email).font(Brand.body(14)).foregroundStyle(Brand.muted)
                                }
                                Text([entry.division, entry.statusLabel, entry.paymentLabel].compactMap { $0 }.joined(separator: " · "))
                                    .font(Brand.body(13))
                                    .foregroundStyle(Brand.muted)
                                if entry.attendanceConfirmed {
                                    Text("Attended")
                                        .font(Brand.mono(12, semibold: true))
                                        .foregroundStyle(Brand.link)
                                } else {
                                    GhostButton(title: confirmingId == entry.id ? "Saving…" : "Confirm attended") {
                                        Task { await confirm(entry.id) }
                                    }
                                    .disabled(confirmingId != nil)
                                }
                            }
                            .padding(14)
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .background(Brand.card)
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
                        }
                    }

                    Text("TEAM ENTRIES")
                        .font(Brand.display(20))
                        .foregroundStyle(Brand.ink)
                    if payload.teamEntries.isEmpty {
                        EmptyState(message: "No team entries for this match.")
                    } else {
                        ForEach(payload.teamEntries) { team in
                            VStack(alignment: .leading, spacing: 6) {
                                Text(team.teamName)
                                    .font(Brand.body(16, weight: .semibold))
                                    .foregroundStyle(Brand.ink)
                                Text("\(team.memberCount) shooters")
                                    .font(Brand.body(14))
                                    .foregroundStyle(Brand.muted)
                                if let captain = team.captainName {
                                    Text(captain).font(Brand.body(14)).foregroundStyle(Brand.ink)
                                }
                                if let email = team.captainEmail {
                                    Text(email).font(Brand.body(14)).foregroundStyle(Brand.muted)
                                }
                                if let phone = team.captainPhone {
                                    Text(phone).font(Brand.body(14)).foregroundStyle(Brand.muted)
                                }
                                if team.hasProofOfPayment {
                                    Text("Proof of payment is on the desk.")
                                        .font(Brand.body(13))
                                        .foregroundStyle(Brand.muted)
                                }
                            }
                            .padding(14)
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .background(Brand.card)
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
                        }
                    }
                }
            }
            .padding(20)
        }
        .screenBackground()
        .navigationTitle("Entries")
        .navigationBarTitleDisplayMode(.inline)
        .task { await load() }
        .refreshable { await load() }
    }

    private func load() async {
        loading = true
        error = nil
        do {
            payload = try await ShootingSportsAPI.managedEntries(eventId: eventId)
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }

    private func confirm(_ entryId: Int) async {
        confirmingId = entryId
        do {
            _ = try await ShootingSportsAPI.confirmAttendance(eventId: eventId, entryId: entryId)
            await load()
        } catch {
            self.error = error.localizedDescription
        }
        confirmingId = nil
    }
}

struct EnquiriesView: View {
    @State private var enquiries: [ManagedEnquiry] = []
    @State private var loading = false
    @State private var error: String?

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                Text("ENQUIRIES")
                    .font(Brand.display(26))
                    .foregroundStyle(Brand.ink)
                Text("Messages about the clubs, ranges, and shops you manage.")
                    .font(Brand.body(14))
                    .foregroundStyle(Brand.muted)

                if loading && enquiries.isEmpty {
                    ProgressView().frame(maxWidth: .infinity)
                }
                if let error {
                    ErrorRow(message: error)
                }
                if !loading && enquiries.isEmpty && error == nil {
                    EmptyState(message: "No enquiries yet.")
                }
                ForEach(enquiries) { enquiry in
                    VStack(alignment: .leading, spacing: 6) {
                        Text(enquiry.subject ?? "Enquiry")
                            .font(Brand.body(16, weight: .semibold))
                            .foregroundStyle(Brand.ink)
                        Text([enquiry.fromName, enquiry.fromEmail].compactMap { $0 }.joined(separator: " · "))
                            .font(Brand.body(14))
                            .foregroundStyle(Brand.muted)
                        if let preview = enquiry.preview {
                            Text(preview).font(Brand.body(14)).foregroundStyle(Brand.ink)
                        }
                        if enquiry.readAt == nil {
                            GhostButton(title: "Mark read") {
                                Task { await markRead(enquiry.id) }
                            }
                        } else {
                            Text("Read")
                                .font(Brand.mono(12, semibold: true))
                                .foregroundStyle(Brand.muted)
                        }
                    }
                    .padding(14)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(Brand.card)
                    .overlay(RoundedRectangle(cornerRadius: 14).stroke(Brand.rule, lineWidth: 1))
                }
            }
            .padding(20)
        }
        .screenBackground()
        .navigationTitle("Enquiries")
        .navigationBarTitleDisplayMode(.inline)
        .task { await load() }
        .refreshable { await load() }
    }

    private func load() async {
        loading = true
        error = nil
        do {
            enquiries = try await ShootingSportsAPI.managedEnquiries()
        } catch {
            self.error = error.localizedDescription
        }
        loading = false
    }

    private func markRead(_ id: Int) async {
        do {
            try await ShootingSportsAPI.markEnquiryRead(id: id)
            await load()
        } catch {
            self.error = error.localizedDescription
        }
    }
}
