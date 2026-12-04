import SwiftUI
import UIKit
import UniformTypeIdentifiers

/// Entrée « Radar » du menu Partager : un geste, aucun choix, le lien part « à classer ». L'adresse est extraite ici :
/// seul un lien http(s) part à Radar, jamais le texte partagé. Elle s'affiche trois secondes avec « Annuler » avant l'envoi.
final class ShareViewController: UIViewController {
    private let model = ShareModel()

    override func viewDidLoad() {
        super.viewDidLoad()
        view.backgroundColor = .clear
        model.onCancel = { [weak self] in self?.extensionContext?.completeRequest(returningItems: nil) }

        let host = UIHostingController(rootView: ShareStatusView(model: model))
        host.view.backgroundColor = .clear
        addChild(host)
        host.view.frame = view.bounds
        host.view.autoresizingMask = [.flexibleWidth, .flexibleHeight]
        view.addSubview(host.view)
        host.didMove(toParent: self)

        Task { await share() }
    }

    private func share() async {
        guard let key = KeyStore.read() else {
            await finish(.failed("Ouvrez l'app Radar pour coller votre clé, puis repartagez."))
            return
        }

        guard let url = await sharedURL() else {
            await finish(.failed("Aucun lien trouvé dans le partage."))
            return
        }

        // Un mauvais toucher sur un lien privé se rattrape : rien ne part avant la fin du délai.
        model.pendingURL = url
        try? await Task.sleep(for: .seconds(3))
        guard !model.cancelled else {
            return
        }
        model.pendingURL = nil

        await finish(await RadarClient(key: key).share(url: url))
    }

    private func finish(_ outcome: ShareOutcome) async {
        model.outcome = outcome
        try? await Task.sleep(for: outcome == .sent ? .seconds(1) : .seconds(3))
        extensionContext?.completeRequest(returningItems: nil)
    }

    /// Premier lien web du partage : l'URL partagée, sinon le premier lien http(s) du texte (note, sélection, message).
    private func sharedURL() async -> String? {
        let items = extensionContext?.inputItems as? [NSExtensionItem] ?? []
        let providers = items.flatMap { $0.attachments ?? [] }

        for provider in providers where provider.hasItemConformingToTypeIdentifier(UTType.url.identifier) {
            if let url = try? await provider.loadItem(forTypeIdentifier: UTType.url.identifier) as? URL,
               let address = Self.webAddress(url) {
                return address
            }
        }

        var texts: [String] = []
        for provider in providers where provider.hasItemConformingToTypeIdentifier(UTType.plainText.identifier) {
            if let text = try? await provider.loadItem(forTypeIdentifier: UTType.plainText.identifier) as? String {
                texts.append(text)
            }
        }
        texts += items.compactMap { $0.attributedContentText?.string }

        return texts.lazy.compactMap(Self.firstWebAddress).first
    }

    private static func webAddress(_ url: URL) -> String? {
        guard let scheme = url.scheme?.lowercased(), ["http", "https"].contains(scheme), url.host() != nil else {
            return nil
        }
        return url.absoluteString
    }

    private static func firstWebAddress(in text: String) -> String? {
        guard let detector = try? NSDataDetector(types: NSTextCheckingResult.CheckingType.link.rawValue) else {
            return nil
        }
        let links = detector.matches(in: text, range: NSRange(text.startIndex..., in: text)).compactMap(\.url)
        return links.lazy.compactMap(webAddress).first
    }
}

@MainActor
final class ShareModel: ObservableObject {
    @Published var pendingURL: String?
    @Published var outcome: ShareOutcome?
    private(set) var cancelled = false
    var onCancel: () -> Void = {}

    func cancel() {
        cancelled = true
        onCancel()
    }
}

struct ShareStatusView: View {
    @ObservedObject var model: ShareModel

    var body: some View {
        VStack(spacing: 12) {
            switch model.outcome {
            case nil:
                if let url = model.pendingURL {
                    Text("Envoi à Radar dans un instant").font(.headline)
                    Text(url)
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                        .lineLimit(2)
                        .truncationMode(.middle)
                        .accessibilityIdentifier("share-url")
                    Button("Annuler", role: .cancel) { model.cancel() }
                        .buttonStyle(.bordered)
                        .accessibilityIdentifier("share-cancel")
                } else {
                    ProgressView()
                    Text("Envoi à Radar…")
                }
            case .sent:
                Image(systemName: "checkmark.circle.fill").font(.largeTitle).foregroundStyle(.green)
                Text("Envoyé à Radar").font(.headline)
            case .failed(let message):
                Image(systemName: "xmark.octagon.fill").font(.largeTitle).foregroundStyle(.red)
                Text(message).multilineTextAlignment(.center)
            }
        }
        .padding(24)
        .frame(maxWidth: 320)
        .background(.regularMaterial, in: RoundedRectangle(cornerRadius: 20))
        .frame(maxWidth: .infinity, maxHeight: .infinity)
        .accessibilityIdentifier("share-status")
    }
}
