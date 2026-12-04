import Foundation

enum ShareOutcome: Equatable {
    case sent
    case failed(String)
}

/// Doublon et adresse refusée sont jugés par Radar : l'app relaie ses messages.
struct RadarClient {
    let key: String

    func checkKey() async -> ShareOutcome {
        var request = URLRequest(url: RadarConfig.baseURL.appending(path: "api/extension/version"))
        request.setValue("application/ld+json", forHTTPHeaderField: "Accept")
        return await send(request)
    }

    /// L'adresse seule, extraite sur l'iPhone : le texte partagé (note, message) ne quitte jamais l'appareil.
    func share(url: String) async -> ShareOutcome {
        var request = URLRequest(url: RadarConfig.baseURL.appending(path: "api/extension/shared-links"))
        request.httpMethod = "POST"
        request.setValue("application/ld+json", forHTTPHeaderField: "Content-Type")
        request.setValue("application/ld+json", forHTTPHeaderField: "Accept")
        let body: [String: Any] = ["url": url]
        request.httpBody = try? JSONSerialization.data(withJSONObject: body)
        return await send(request)
    }

    private func send(_ request: URLRequest) async -> ShareOutcome {
        var request = request
        request.timeoutInterval = 15
        request.setValue("Bearer \(key)", forHTTPHeaderField: "Authorization")

        let data: Data
        let response: URLResponse
        do {
            (data, response) = try await URLSession.shared.data(for: request)
        } catch {
            return .failed("Radar est injoignable : vérifiez la connexion, puis repartagez.")
        }

        let status = (response as? HTTPURLResponse)?.statusCode ?? 0
        switch status {
        case 200..<300:
            return .sent
        case 401, 403:
            return .failed("Votre clé n'est plus valide : ouvrez l'app Radar pour en coller une nouvelle.")
        case 409:
            return .failed("Déjà dans Radar.")
        default:
            return .failed(Self.detail(in: data) ?? "Radar a refusé ce partage (erreur \(status)).")
        }
    }

    private static func detail(in data: Data) -> String? {
        guard let body = try? JSONSerialization.jsonObject(with: data) as? [String: Any] else {
            return nil
        }
        if let violations = body["violations"] as? [[String: Any]], let message = violations.first?["message"] as? String {
            return message
        }
        return body["detail"] as? String
    }
}
