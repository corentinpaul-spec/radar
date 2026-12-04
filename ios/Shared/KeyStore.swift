import Foundation
import Security

/// Clé personnelle de Radar, écrite par l'app et relue par l'entrée du menu Partager (groupe de trousseau commun).
enum KeyStore {
    private static let account = "radar-extension-key"

    private static var query: [String: Any] {
        [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrAccount as String: account,
            kSecAttrAccessGroup as String: RadarConfig.keychainGroup,
        ]
    }

    /// Lisible téléphone déverrouillé seulement, jamais copiée vers un autre appareil par une sauvegarde.
    private static let accessibility = kSecAttrAccessibleWhenUnlockedThisDeviceOnly as String

    static func read() -> String? {
        var search = query
        search[kSecReturnData as String] = true
        search[kSecReturnAttributes as String] = true
        search[kSecMatchLimit as String] = kSecMatchLimitOne

        var item: CFTypeRef?
        guard SecItemCopyMatching(search as CFDictionary, &item) == errSecSuccess,
              let attributes = item as? [String: Any],
              let data = attributes[kSecValueData as String] as? Data else {
            return nil
        }
        // Clé enregistrée par une version précédente (AfterFirstUnlock) : passée à la protection actuelle.
        if attributes[kSecAttrAccessible as String] as? String != accessibility {
            SecItemUpdate(query as CFDictionary, [kSecAttrAccessible as String: accessibility] as CFDictionary)
        }
        return String(data: data, encoding: .utf8)
    }

    @discardableResult
    static func save(_ key: String) -> Bool {
        SecItemDelete(query as CFDictionary)
        var item = query
        item[kSecValueData as String] = Data(key.utf8)
        item[kSecAttrAccessible as String] = accessibility
        return SecItemAdd(item as CFDictionary, nil) == errSecSuccess
    }

    static func delete() {
        SecItemDelete(query as CFDictionary)
    }
}
