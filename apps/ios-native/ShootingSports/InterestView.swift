import SwiftUI

struct InterestView: View {
    @EnvironmentObject private var interest: InterestStore
    @EnvironmentObject private var session: Session

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                HeroBand(
                    eyebrow: "Welcome",
                    title: "What are you interested in?",
                    subtitle: "Pick a sport and the app will show those matches.",
                    imageName: "HeroHome"
                )

                ForEach(Interest.allCases) { item in
                    Button {
                        interest.choose(item)
                    } label: {
                        ZStack(alignment: .bottomLeading) {
                            Image(item.imageName)
                                .resizable()
                                .scaledToFill()
                                .frame(maxWidth: .infinity)
                                .frame(height: 132)
                                .clipped()
                            LinearGradient(
                                colors: [.clear, Brand.forest.opacity(0.88)],
                                startPoint: .top,
                                endPoint: .bottom
                            )
                            Text(item.label.uppercased())
                                .font(Brand.display(28))
                                .foregroundStyle(.white)
                                .padding(16)
                        }
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel(item.label)
                    .padding(.horizontal, 20)
                }

                GhostButton(title: "Sign in") {
                    session.showLogin = true
                }
                .padding(.horizontal, 20)
                .padding(.bottom, 28)
            }
        }
        .screenBackground()
    }
}
