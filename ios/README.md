# Radar pour iPhone

App native qui ajoute **Radar au menu Partager** de l'iPhone. Un geste envoie le lien, sans catégorie : il arrive « à classer » dans Radar, où n'importe quel membre le classe (story `forge/story/022-f-app-iphone-partage/`).

- `Radar/` : l'app, un seul écran pour coller et tester la clé personnelle.
- `RadarShare/` : l'entrée du menu Partager (Share Extension). Elle extrait sur l'iPhone le premier lien http(s) du partage (URL, ou lien dans un texte), l'affiche trois secondes avec « Annuler », puis l'envoie seul à `POST /api/extension/shared-links` : le texte partagé ne quitte jamais l'appareil.
- `Shared/` : la configuration, le trousseau partagé et le client de l'API, communs aux deux cibles.
- `Config/` : les fichiers xcconfig, Info.plist et entitlements. Le build **Debug** vise `https://radar.wip`, le build **Release** `https://radar.mustiere.fr`.

La clé est celle de l'extension navigateur (page « Extension navigateur » de Radar). Elle n'est affichée qu'une fois : copiez-la à la fois dans l'extension et dans l'app, ou régénérez-la et recollez-la des deux côtés.

## Installer sur son iPhone (compte Apple gratuit)

1. Brancher l'iPhone au Mac et l'autoriser. Sur l'iPhone, activer **Réglages › Confidentialité et sécurité › Mode développeur**.
2. Ouvrir `ios/Radar.xcodeproj` dans Xcode. Vérifier que l'équipe « Personal Team » est sélectionnée dans *Signing & Capabilities*, pour les deux cibles (`Config/Base.xcconfig`, `DEVELOPMENT_TEAM`).
3. Choisir le schéma **Radar**, la configuration **Release** (*Product › Scheme › Edit Scheme › Run › Build Configuration*) et l'iPhone comme destination, puis lancer (⌘R).
4. Au premier lancement, sur l'iPhone : **Réglages › Général › VPN et gestion de l'appareil**, faire confiance au certificat de développeur.
5. Ouvrir l'app Radar, coller la clé, puis toucher **Enregistrer et tester**.
6. Dans Safari, toucher Partager, puis Radar. Si Radar n'apparaît pas, faire défiler la rangée d'apps et l'ajouter avec **Plus › Modifier**.

**Tous les 7 jours**, le profil d'un compte gratuit expire : l'app et son entrée du menu Partager cessent de fonctionner. Il faut reprendre l'étape 3 (relancer depuis Xcode avec l'iPhone branché). La clé reste dans le trousseau.

## Essayer dans le Simulateur (vers `radar.wip`)

1. Lancer Radar en local (`make serve`).
2. Faire confiance à l'autorité de certification de Symfony CLI dans le Simulateur démarré :
   ```bash
   xcrun simctl keychain booted add-root-cert "$HOME/Library/Application Support/symfony-cli/certs/rootCA.pem"
   ```
3. Construire et lancer le schéma **Radar** en **Debug** sur un Simulateur.
4. Générer une clé sur `https://radar.wip/extension`, puis la coller dans l'app.

Le Simulateur résout `radar.wip` par le proxy de Symfony CLI quand le proxy système du Mac est configuré (`symfony proxy:start`). Sinon, définissez temporairement `RADAR_URL` dans `Config/Debug.xcconfig` sur l'adresse du serveur local (`https://127.0.0.1:<port>`), sans la commiter.

## Recette

| Cas | Attendu |
|---|---|
| Clé valide, puis « Enregistrer et tester » | « Clé valide : Radar est prêt dans le menu Partager. » |
| Clé révoquée dans Radar | Le test, puis le partage, demandent d'ouvrir l'app pour coller une nouvelle clé |
| Partage d'une page Safari | L'adresse s'affiche trois secondes avec « Annuler », puis « Envoyé à Radar », la feuille se ferme, et le lien apparaît « À classer » dans le fil |
| « Annuler » pendant les trois secondes | La feuille se ferme, rien n'est envoyé |
| Partage d'un texte qui contient un lien (YouTube, X) | Le premier lien du texte est envoyé |
| Partage d'un texte sans lien | « Aucun lien trouvé dans le partage. » |
| Lien déjà dans Radar | « Déjà dans Radar. » |
| Pas de réseau | « Radar est injoignable : vérifiez la connexion, puis repartagez. » |
| « Oublier la clé » dans l'app | La clé disparaît de l'iPhone ; un partage demande d'ouvrir l'app pour en coller une |
