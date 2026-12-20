import SwiftUI

@main
struct ShootingSportsApp: App {
    @StateObject private var session = Session()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(session)
                .tint(Brand.link)
        }
    }
}
