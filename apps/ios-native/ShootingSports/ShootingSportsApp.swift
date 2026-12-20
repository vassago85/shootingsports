import SwiftUI

@main
struct ShootingSportsApp: App {
    @StateObject private var session = Session()
    @StateObject private var interest = InterestStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(session)
                .environmentObject(interest)
                .tint(Brand.link)
        }
    }
}
