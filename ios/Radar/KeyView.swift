import SwiftUI

struct KeyView: View {
    @State private var key = KeyStore.read() ?? ""
    @State private var status: ShareOutcome?
    @State private var checking = false

    var body: some View {
        NavigationStack {
            Form {
                Section {
                    SecureField("Clé personnelle", text: $key)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                        .accessibilityIdentifier("key-field")
                } header: {
                    Text("Clé de Radar")
                } footer: {
                    Text("Générez-la dans Radar, menu « Extension navigateur ». C'est la même clé que l'extension : collez-la ici une fois, puis partagez vos liens depuis le menu Partager de n'importe quelle app.")
                }

                Section {
                    Button(checking ? "Vérification…" : "Enregistrer et tester") {
                        Task { await saveAndCheck() }
                    }
                    .disabled(checking || key.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty)
                    .accessibilityIdentifier("key-save")
                }

                if KeyStore.read() != nil {
                    Section {
                        Button("Oublier la clé", role: .destructive) {
                            KeyStore.delete()
                            key = ""
                            status = nil
                        }
                        .accessibilityIdentifier("key-forget")
                    } footer: {
                        Text("Retire la clé de cet iPhone. Pour la rendre inutilisable partout, révoquez-la dans Radar.")
                    }
                }

                if let status {
                    Section {
                        switch status {
                        case .sent:
                            Label("Clé valide : Radar est prêt dans le menu Partager.", systemImage: "checkmark.circle.fill")
                                .foregroundStyle(.green)
                        case .failed(let message):
                            Label(message, systemImage: "xmark.octagon.fill")
                                .foregroundStyle(.red)
                        }
                    }
                    .accessibilityIdentifier("key-status")
                }
            }
            .navigationTitle("Radar")
            .task {
                if !key.isEmpty, status == nil {
                    await check()
                }
            }
        }
    }

    private func saveAndCheck() async {
        key = key.trimmingCharacters(in: .whitespacesAndNewlines)
        guard KeyStore.save(key) else {
            status = .failed("Impossible d'enregistrer la clé sur cet iPhone.")
            return
        }
        await check()
    }

    private func check() async {
        checking = true
        let outcome = await RadarClient(key: key).checkKey()
        status = outcome
        checking = false
    }
}
