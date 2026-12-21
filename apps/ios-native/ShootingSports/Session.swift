import Foundation
import Security

enum KeychainStore {
    private static let service = "za.co.shootingsports.session"

    static func save(token: String, user: StoredUser) {
        save(account: "token", value: token)
        if let data = try? JSONEncoder().encode(user), let json = String(data: data, encoding: .utf8) {
            save(account: "user", value: json)
        }
    }

    static func token() -> String? { read(account: "token") }

    static func user() -> StoredUser? {
        guard let json = read(account: "user"), let data = json.data(using: .utf8) else { return nil }
        return try? JSONDecoder().decode(StoredUser.self, from: data)
    }

    static func clear() {
        delete(account: "token")
        delete(account: "user")
    }

    private static func save(account: String, value: String) {
        delete(account: account)
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecValueData as String: Data(value.utf8),
        ]
        SecItemAdd(query as CFDictionary, nil)
    }

    private static func read(account: String) -> String? {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne,
        ]
        var item: CFTypeRef?
        let status = SecItemCopyMatching(query as CFDictionary, &item)
        guard status == errSecSuccess, let data = item as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }

    private static func delete(account: String) {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
        ]
        SecItemDelete(query as CFDictionary)
    }
}

@MainActor
final class Session: ObservableObject {
    @Published var user: StoredUser?
    @Published var profile: MeProfile?
    @Published var showLogin = false
    @Published var pendingSaveEventId: Int?

    var isSignedIn: Bool { KeychainStore.token() != nil }

    /// "Premium" for in-app paid features: a paying Pro user or a
    /// shooter on their free Pro trial. Save-to-phone-calendar and
    /// other paid shooter tools gate on this.
    var isPremium: Bool {
        guard let profile else { return false }
        return profile.isPro || profile.onTrial
    }

    init() {
        user = KeychainStore.user()
        APIClient.shared.tokenProvider = { KeychainStore.token() }
        APIClient.shared.onUnauthorized = { [weak self] in
            Task { @MainActor in
                self?.clearLocalSession()
            }
        }
        if isSignedIn {
            Task { await refreshProfile() }
        }
    }

    func signIn(email: String, password: String) async throws {
        let response = try await ShootingSportsAPI.login(email: email, password: password)
        let stored = response.user.resolved()
        KeychainStore.save(token: response.token, user: stored)
        user = stored
        showLogin = false
        Task { await refreshProfile() }
    }

    func signOut() async {
        try? await ShootingSportsAPI.logout()
        clearLocalSession()
    }

    func clearLocalSession() {
        KeychainStore.clear()
        user = nil
        profile = nil
    }

    func refreshProfile() async {
        guard isSignedIn else { return }
        if let fresh = try? await ShootingSportsAPI.me() {
            profile = fresh
        }
    }
}
