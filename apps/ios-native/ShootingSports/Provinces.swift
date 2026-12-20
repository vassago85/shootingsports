import Foundation

struct Province: Identifiable, Hashable {
    var id: String { slug }
    let slug: String
    let name: String
}

enum Provinces {
    static let all: [Province] = [
        Province(slug: "eastern-cape", name: "Eastern Cape"),
        Province(slug: "free-state", name: "Free State"),
        Province(slug: "gauteng", name: "Gauteng"),
        Province(slug: "kwazulu-natal", name: "KwaZulu-Natal"),
        Province(slug: "limpopo", name: "Limpopo"),
        Province(slug: "mpumalanga", name: "Mpumalanga"),
        Province(slug: "northern-cape", name: "Northern Cape"),
        Province(slug: "north-west", name: "North West"),
        Province(slug: "western-cape", name: "Western Cape"),
    ]

    static func name(for slug: String?) -> String? {
        guard let slug else { return nil }
        return all.first { $0.slug == slug }?.name ?? slug
    }
}

enum ProviderCategories {
    static let all: [(slug: String, label: String)] = [
        ("gunsmith", "Gunsmith"),
        ("dealer", "Dealer"),
        ("instructor", "Instructor"),
        ("reloading_components", "Reloading"),
        ("ammunition", "Ammunition"),
        ("optics", "Optics"),
        ("chassis_stocks", "Chassis & stocks"),
        ("ballistics_electronics", "Ballistics"),
        ("range_equipment", "Range equipment"),
        ("safes_storage", "Safes & storage"),
        ("transport", "Transport"),
        ("insurance", "Insurance"),
    ]
}

enum HomeProvinceStore {
    private static let key = "homeProvinceSlug"

    static func load() -> String? {
        UserDefaults.standard.string(forKey: key)
    }

    static func save(_ slug: String?) {
        if let slug {
            UserDefaults.standard.set(slug, forKey: key)
        } else {
            UserDefaults.standard.removeObject(forKey: key)
        }
    }
}
