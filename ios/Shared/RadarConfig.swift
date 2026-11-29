import Foundation

enum RadarConfig {
    static var baseURL: URL {
        guard let value = Bundle.main.object(forInfoDictionaryKey: "RadarURL") as? String, let url = URL(string: value) else {
            fatalError("RadarURL absent de Info.plist : vérifier Config/*.xcconfig.")
        }
        return url
    }

    static var keychainGroup: String {
        guard let value = Bundle.main.object(forInfoDictionaryKey: "RadarKeychainGroup") as? String else {
            fatalError("RadarKeychainGroup absent de Info.plist.")
        }
        return value
    }
}
