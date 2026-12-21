import SwiftUI

enum Brand {
    static let forest = Color(red: 14 / 255, green: 51 / 255, blue: 40 / 255)
    static let lime = Color(red: 197 / 255, green: 224 / 255, blue: 122 / 255)
    static let ink = Color(red: 16 / 255, green: 37 / 255, blue: 31 / 255)
    static let page = Color(red: 247 / 255, green: 248 / 255, blue: 245 / 255)
    static let card = Color.white
    static let rule = Color(red: 220 / 255, green: 227 / 255, blue: 222 / 255)
    static let chipBorder = Color(red: 214 / 255, green: 218 / 255, blue: 216 / 255)
    static let control = Color(red: 198 / 255, green: 204 / 255, blue: 201 / 255)
    static let muted = Color(red: 82 / 255, green: 101 / 255, blue: 94 / 255)
    static let link = Color(red: 36 / 255, green: 93 / 255, blue: 63 / 255)
    static let tint = Color(red: 231 / 255, green: 239 / 255, blue: 232 / 255)
    static let error = Color(red: 179 / 255, green: 38 / 255, blue: 30 / 255)
    static let errorBg = Color(red: 251 / 255, green: 234 / 255, blue: 234 / 255)
    static let errorBorder = Color(red: 235 / 255, green: 193 / 255, blue: 190 / 255)
    static let nightBg = Color(red: 11 / 255, green: 31 / 255, blue: 25 / 255)
    static let nightSurface = Color(red: 19 / 255, green: 48 / 255, blue: 42 / 255)

    static func display(_ size: CGFloat) -> Font {
        .custom("SairaCondensed-Bold", size: size)
    }

    static func body(_ size: CGFloat, weight: Font.Weight = .regular) -> Font {
        switch weight {
        case .semibold:
            return .custom("IBMPlexSans-SemiBold", size: size)
        case .medium:
            return .custom("IBMPlexSans-Medium", size: size)
        default:
            return .custom("IBMPlexSans-Regular", size: size)
        }
    }

    static func mono(_ size: CGFloat, semibold: Bool = false) -> Font {
        .custom(semibold ? "IBMPlexMono-SemiBold" : "IBMPlexMono-Regular", size: size)
    }

    /// One accent colour per discipline family so pins, chips and row
    /// badges carry the sport at a glance (Muuvlink pattern). The
    /// strings match `DisciplineFamily` on the backend
    /// (handgun/rifle/shotgun/airgun/multi).
    static func sport(_ family: String?) -> Color {
        switch family?.lowercased() {
        case "handgun": return Color(red: 217 / 255, green: 119 / 255, blue: 6 / 255)
        case "rifle": return Color(red: 37 / 255, green: 99 / 255, blue: 235 / 255)
        case "shotgun": return Color(red: 185 / 255, green: 28 / 255, blue: 28 / 255)
        case "airgun": return Color(red: 13 / 255, green: 148 / 255, blue: 136 / 255)
        case "multi": return Color(red: 124 / 255, green: 58 / 255, blue: 237 / 255)
        default: return Brand.forest
        }
    }

    static func sportTint(_ family: String?) -> Color {
        sport(family).opacity(0.14)
    }
}

struct ScreenBackground: ViewModifier {
    func body(content: Content) -> some View {
        content
            .foregroundStyle(Brand.ink)
            .background(Brand.page)
    }
}

struct BrandField: ViewModifier {
    var invalid = false

    func body(content: Content) -> some View {
        content
            .foregroundStyle(Brand.ink)
            .tint(Brand.link)
            .padding(12)
            .background(Brand.card)
            .overlay(RoundedRectangle(cornerRadius: 10).stroke(invalid ? Brand.error : Brand.control, lineWidth: 1))
    }
}

extension View {
    func screenBackground() -> some View {
        modifier(ScreenBackground())
    }
}
