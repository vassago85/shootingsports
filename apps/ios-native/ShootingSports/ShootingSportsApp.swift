import SwiftUI
import UIKit

final class OrientationLock: NSObject, UIApplicationDelegate {
    func application(_ application: UIApplication, supportedInterfaceOrientationsFor window: UIWindow?) -> UIInterfaceOrientationMask {
        .portrait
    }
}

@main
struct ShootingSportsApp: App {
    @UIApplicationDelegateAdaptor(OrientationLock.self) private var orientationLock
    @StateObject private var session = Session()
    @StateObject private var interest = InterestStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(session)
                .environmentObject(interest)
                .tint(Brand.link)
                .preferredColorScheme(.light)
        }
    }
}
