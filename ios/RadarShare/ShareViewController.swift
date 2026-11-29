import SwiftUI
import UIKit
import UniformTypeIdentifiers

/// Entrée « Radar » du menu Partager : un geste, aucun choix, le lien part « à classer ».
final class ShareViewController: UIViewController {
    private let model = ShareModel()

    override func viewDidLoad() {
        super.viewDidLoad()
        view.backgroundColor = .clear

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

        let (url, text) = await sharedContent()
        guard url != nil || text != nil else {
            await finish(.failed("Aucun lien trouvé dans le partage."))
            return
        }

        await finish(await RadarClient(key: key).share(url: url, text: text))
    }

    private func finish(_ outcome: ShareOutcome) async {
        model.outcome = outcome
        try? await Task.sleep(for: outcome == .sent ? .seconds(1) : .seconds(3))
        extensionContext?.completeRequest(returningItems: nil)
    }

    private func sharedContent() async -> (url: String?, text: String?) {
        let items = extensionContext?.inputItems as? [NSExtensionItem] ?? []
        let providers = items.flatMap { $0.attachments ?? [] }

        for provider in providers where provider.hasItemConformingToTypeIdentifier(UTType.url.identifier) {
            if let url = try? await provider.loadItem(forTypeIdentifier: UTType.url.identifier) as? URL, !url.isFileURL {
                return (url.absoluteString, nil)
            }
        }

        for provider in providers where provider.hasItemConformingToTypeIdentifier(UTType.plainText.identifier) {
            if let text = try? await provider.loadItem(forTypeIdentifier: UTType.plainText.identifier) as? String {
                return (nil, text)
            }
        }

        let text = items.compactMap { $0.attributedContentText?.string }.first
        return (nil, text)
    }
}

@MainActor
final class ShareModel: ObservableObject {
    @Published var outcome: ShareOutcome?
}

struct ShareStatusView: View {
    @ObservedObject var model: ShareModel

    var body: some View {
        VStack(spacing: 12) {
            switch model.outcome {
            case nil:
                ProgressView()
                Text("Envoi à Radar…")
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
