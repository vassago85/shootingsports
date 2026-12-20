import SwiftUI

struct LoginView: View {
    @EnvironmentObject private var session: Session
    @Environment(\.dismiss) private var dismiss
    @State private var email = ""
    @State private var password = ""
    @State private var submitting = false
    @State private var error: String?
    @State private var browserURL: URL?

    private var canSubmit: Bool {
        !email.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty && !password.isEmpty && !submitting
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 16) {
                    HeroBand(
                        eyebrow: "Welcome",
                        title: "Sign in",
                        subtitle: "Signed-in shooters save matches, follow sports, and manage their clubs or business.",
                        imageName: "HeroHome"
                    )

                    if let error {
                        ErrorRow(message: error).padding(.horizontal, 20)
                    }

                    VStack(alignment: .leading, spacing: 8) {
                        Text("Email").font(Brand.body(14, weight: .medium)).foregroundStyle(Brand.ink)
                        TextField("Email", text: $email, prompt: Text("Email").foregroundStyle(Brand.muted))
                            .textContentType(.username)
                            .keyboardType(.emailAddress)
                            .textInputAutocapitalization(.never)
                            .modifier(BrandField())

                        Text("Password").font(Brand.body(14, weight: .medium)).foregroundStyle(Brand.ink)
                        SecureField("Password", text: $password, prompt: Text("Password").foregroundStyle(Brand.muted))
                            .textContentType(.password)
                            .modifier(BrandField(invalid: error != nil))
                    }
                    .padding(.horizontal, 20)
                    .disabled(submitting)

                    PrimaryButton(title: submitting ? "Signing in" : "Sign in", busy: submitting) {
                        Task { await submit() }
                    }
                    .disabled(!canSubmit)
                    .padding(.horizontal, 20)
                    .accessibilityLabel(submitting ? "Signing in" : "Sign in")

                    Button("Forgot password?") {
                        browserURL = URL(string: "https://shootingsports.co.za/forgot-password")
                    }
                    .font(Brand.body(15, weight: .medium))
                    .foregroundStyle(Brand.link)
                    .padding(.horizontal, 20)

                    Button("New here? Register on the website") {
                        browserURL = URL(string: "https://shootingsports.co.za/register")
                    }
                    .font(Brand.body(15))
                    .foregroundStyle(Brand.muted)
                    .padding(.horizontal, 20)
                }
            }
            .screenBackground()
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
            }
            .sheet(item: Binding(
                get: { browserURL.map(IdentifiedURL.init) },
                set: { browserURL = $0?.url }
            )) { item in
                SafariView(url: item.url)
            }
        }
    }

    private func submit() async {
        submitting = true
        error = nil
        do {
            try await session.signIn(email: email.trimmingCharacters(in: .whitespacesAndNewlines), password: password)
            if let eventId = session.pendingSaveEventId {
                try? await ShootingSportsAPI.save(eventId: eventId)
                session.pendingSaveEventId = nil
            }
        } catch {
            switch classifyLoginError(error) {
            case .network:
                self.error = "Can't reach the server. Check your connection, then tap Sign in to try again."
            case .invalid:
                password = ""
                self.error = "That email and password don't match. Check them and try again."
            }
        }
        submitting = false
    }
}

struct IdentifiedURL: Identifiable {
    let url: URL
    var id: String { url.absoluteString }
}
