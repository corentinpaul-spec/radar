# Plan technique — Partager un lien vers Radar en un geste depuis le menu Partager de l'iPhone, grâce à une app native

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/022-f-app-iphone-partage/`
> **Amont** : `pitch.md`

## Approche retenue

La feature se découpe en deux blocs indépendants, reliés par un seul contrat HTTP.

**Côté Radar**, le monolithe ne change pas d'architecture.
- Une nouvelle opération d'API sous `/api/` reçoit l'`url` et le `text` bruts. Elle réutilise le pare-feu `api`, la clé d'extension et son limiteur d'échecs.
- Le serveur extrait le lien avec `SharedLinkExtractor` (story 021) et le crée par une nouvelle méthode de `LinkManager`, sans catégorie et avec le canal `ios`. Le test de doublon reste celui de `create()`, et `DuplicateLinkException` est déjà mappée en 409.
- L'état « à classer » n'est pas stocké. Un lien à classer est un lien sans catégorie. Les liens repris de l'historique et les articles de source en ont toujours, l'état ne peut donc concerner qu'un ajout iOS.
- L'annonce garde un seul point de contrôle : `LinkAnnouncer::announce()` ignore en plus les liens sans catégorie. Le handler d'aperçu n'annonce donc pas un lien à classer.
- Le classement (`LinkClassifier::classify()`) pose 1 à 3 catégories sur un lien qui n'en a aucune, par `LinkManager::complete()`. Celui-ci appelle `announce()` si c'est le premier classement et que l'aperçu est prêt. Sinon, c'est le handler d'aperçu qui annonce en fin de traitement, puisque le lien a alors des catégories. Compléter un doublon encore à classer depuis le formulaire ou l'extension compte aussi comme premier classement, et annonce.
- Un verrou par lien (`symfony/lock`, `LinkLocks`) sérialise le classement, le complément d'un doublon et la fin de l'aperçu. Chacun relit le lien sous le verrou avant de décider : un lien classé entre-temps est refusé (`LinkAlreadyClassifiedException`), et l'annonce part une seule fois. `announcedAt` seul ne suffisait pas entre deux requêtes concurrentes.
- Côté interface, la carte porte un badge et un bouton « Classer ». Le bouton ouvre la modale Turbo Frame partagée avec l'ajout, qui contient un formulaire Live réutilisant `CategoryPickerTrait`. Le fil gagne un filtre `a-classer` dans `LinkFilter`, et l'exploration par catégorie exclut déjà ces liens par jointure.

**Côté iOS**, un projet Xcode `ios/` contient deux cibles signées par la Personal Team du porteur :
- l'app Radar (SwiftUI), qui demande la clé au premier lancement, la vérifie par `GET /api/extension/version` et l'écrit dans un trousseau partagé ;
- une Share Extension, qui lit cette clé, envoie le premier élément URL ou texte reçu à l'opération dédiée, puis affiche « Envoyé à Radar » ou le message d'erreur avant de se refermer.

L'adresse de Radar dépend du build : `https://radar.wip` en Debug pour le Simulateur, `https://radar.mustiere.fr` en Release pour l'iPhone. Toute la logique métier (extraction, doublon, refus d'adresse) reste côté serveur, testée en PHPUnit. L'app ne fait que garder une clé et faire un appel HTTP.

### Mécanismes mobilisés

- **Ressource API Platform DTO + Processor** (`src/ApiResource/`, `src/State/`) : même forme que `ExtensionLink`. C'est le pare-feu `api` sans état, la clé `access_token` (`ExtensionKeyHandler`) et le limiteur `extension_api_failure`, sans rien à configurer. La ressource est séparée pour que `LinkSubmission` et l'opération de l'extension gardent leur `Assert\Count(min: 1)`.
- **`exception_to_status`** (`config/packages/api_platform.yaml`) : `DuplicateLinkException` donne déjà 409. Le Processor n'a pas de cas particulier à coder pour le doublon.
- **`symfony/lock`, store flock dans `var/data/lock`** (`config/packages/lock.yaml`) : en production, ce dossier est le volume `data` partagé par les conteneurs web et worker, qui doivent voir les verrous l'un de l'autre. `PESSIMISTIC_WRITE` est sans effet sous SQLite.
- **Garde dans `LinkAnnouncer::announce()`** : c'est le seul endroit par lequel passe l'annonce automatique (`FetchLinkPreviewHandler:34`). Une condition de plus suffit à différer l'annonce, sans nouveau message Messenger.
- **Condition DQL `l.categories IS EMPTY`** dans `LinkRepository::filtered()` : le filtre « à classer » passe par la même requête que les autres filtres et compte comme eux (`LinkFacetRepository::countMatching()`, réutilisé tel quel).
- **Live Component + `CategoryPickerTrait`** : on réutilise le sélecteur de l'ajout (choix, création à la frappe, limite de 3). Le classement est soumis en POST classique au contrôleur, comme `LinkForm`.
- **Modale Turbo Frame `link-modal-frame`** : c'est la frame de `link/new.html.twig`. Le bouton « Classer » charge `/liens/{id}/classer` dedans, et l'ouverture directe de l'URL donne une page autonome.
- **Enum `LinkChannel`** : un cas `Ios = 'ios'`. La colonne `channel` est un `varchar(20)` nullable, donc pas de migration.
- **iOS : Share Extension + trousseau partagé** (Keychain Sharing, groupe d'accès commun aux deux cibles) : c'est le seul moyen pour une entrée du menu Partager de lire une clé saisie dans l'app. Le groupe `$(AppIdentifierPrefix)fr.mustiere.radar.shared` fonctionne au Simulateur, et l'App Group de repli n'a pas été nécessaire. La signature sur l'iPhone avec la Personal Team reste à vérifier.
- **Règle d'activation de la Share Extension** (`NSExtensionActivationSupportsWebURLWithMaxCount` = 1, `NSExtensionActivationSupportsText`) : Safari partage une URL, YouTube et X partagent souvent du texte qui contient le lien. Le serveur extrait le lien dans les deux cas.
- **Fichiers `.xcconfig` Base, Debug et Release** : ils fixent l'adresse de Radar, lue depuis `Info.plist`. C'est le pendant de `extension/config.js`, sans réglage dans l'app.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Champ explicite d'état (`classifiedAt`) sur `Link` | Une migration avec reprise des données, et un état stocké à deux endroits qui peuvent diverger. Rien ne lit la date de classement (le fil reste daté sur `postedAt`). |
| Catégories facultatives sur `POST /api/extension/links` | La règle 1 à 3 deviendrait conditionnelle dans `LinkSubmission`, partagée avec le formulaire, et la bulle pourrait envoyer sans catégorie. |
| Message Messenger `AnnounceLink` envoyé au classement | Un message et un handler de plus pour un cas que la garde de l'annonceur et `announcedAt` couvrent déjà. |
| Classement en place sur la carte (composant Live par carte) | Un composant par carte à classer dans le fil, et un rendu nouveau. La modale réutilise l'existant. |
| Raccourci Apple | Écarté au pitch au profit d'une app native (interface sur mesure, choix du porteur). |
| Adresse de Radar saisissable dans l'app | Un réglage dont personne n'a besoin pour un prototype personnel. Le build suffit. |
| Tests XCTest | Une deuxième chaîne de tests hors `make phpunit`, pour quelques dizaines de lignes sans logique métier. La recette manuelle suffit. |
| Classement automatique par IA | Nouvelle feature, refusée à court terme par la vision (§Horizons). Elle sera cadrée dans une story suivante. |

## Modèle de données

Aucun impact modèle. L'état « à classer » se déduit de l'absence de catégorie : la relation `ManyToMany` `Link::$categories` accepte déjà zéro élément, et la contrainte 1 à 3 vit sur les DTO de soumission. Le nouveau cas `LinkChannel::Ios` tient dans la colonne `channel` existante (`varchar(20)`). `symfony console doctrine:schema:validate` doit rester vert, sans migration.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/ApiResource/SharedLink.php` | Ressource `POST /api/extension/shared-links` de l'app iOS (`url`, `text` facultatifs) : réponse 201 avec l'URL de la carte, 409 pour un doublon, 422 sans lien ou pour une adresse refusée. |
| `src/State/SharedLinkProcessor.php` | Extrait le lien (`SharedLinkExtractor`), valide l'adresse avec les contraintes de `LinkSubmission::$url` et appelle `LinkManager::collect()`. |
| `src/Form/Model/LinkClassification.php` | DTO du classement : `categories` avec `Assert\Count(min: 1, max: 3)` et les messages de `LinkSubmission`. |
| `src/Form/LinkClassificationType.php` | Formulaire de cases à cocher `categories`, attendu par `CategoryPickerTrait`. |
| `src/Twig/Components/LinkClassificationForm.php` | Live Component du classement (`CategoryPickerTrait`), sur le modèle de `LinkForm`. |
| `templates/components/LinkClassificationForm.html.twig` | Rendu du sélecteur et du bouton « Classer ». |
| `templates/link/classify.html.twig` | Frame `link-modal-frame` : titre « Classer », rappel du lien (titre, URL) et formulaire. |
| `src/Exception/LinkAlreadyClassifiedException.php` | Levée par `classify()` sur un lien qui a déjà des catégories (classement concurrent). |
| `src/Exception/LinkUnclassifiedException.php` | Levée par `LinkManager::reannounce()` sur un lien à classer. |
| `src/Service/LinkClassifier.php` | `classify()` et `complete()` : prennent le verrou du lien, le relisent, puis délèguent à `LinkManager::complete()`. |
| `src/Service/LinkLocks.php` | Verrou bloquant par lien (`link-{id}`). |
| `config/packages/lock.yaml` | Store flock `var/data/lock`. |
| `ios/Radar.xcodeproj` | Projet Xcode : cibles `Radar` (app) et `RadarShare` (Share Extension), Personal Team, identifiants de bundle `fr.mustiere.radar` et `fr.mustiere.radar.share`. |
| `ios/Config/Base.xcconfig`, `ios/Config/Debug.xcconfig`, `ios/Config/Release.xcconfig` | Équipe, iOS 18, Swift 6, groupe de trousseau ; `RADAR_URL` : `https://radar.wip` ou `https://radar.mustiere.fr`. |
| `ios/Config/Radar-Info.plist`, `ios/Config/RadarShare-Info.plist`, `ios/Config/*.entitlements` | Adresse et groupe lus par l'app, règle d'activation de l'extension, `keychain-access-groups` des deux cibles. |
| `ios/Shared/RadarConfig.swift` | Lecture de `RadarURL` et `RadarKeychainGroup` dans `Info.plist`. |
| `ios/Shared/KeyStore.swift` | Lecture et écriture de la clé dans le trousseau partagé. |
| `ios/Shared/RadarClient.swift` | Appels `GET /api/extension/version` (test de la clé) et POST de l'opération dédiée. Traduit les réponses 201, 401, 409, 422 et réseau en messages. |
| `ios/Radar/RadarApp.swift`, `ios/Radar/KeyView.swift` | Écran unique : coller la clé, la tester, état « clé valide / invalide ». |
| `ios/RadarShare/ShareViewController.swift` | Lit le premier élément URL ou texte, envoie, affiche le résultat (1 s après un succès, 3 s après une erreur) puis `completeRequest`. |
| `ios/README.md` | Installation avec un compte Apple gratuit (signature, réinstallation tous les 7 jours), autorité de certification Symfony dans le Simulateur, recette. |
| `tests/Api/SharedLinkTest.php` | Envoi d'une URL, d'un texte avec un lien, d'un texte sans lien (422), d'un doublon (409), d'une adresse refusée (422), sans clé ou avec une clé révoquée (401). Lien créé sans catégorie, canal `ios`, posteur propriétaire de la clé, non annoncé. |
| `tests/Service/LinkClassifierTest.php` | `classify()` : annonce si l'aperçu est prêt, n'annonce pas s'il est en attente, refuse un lien déjà classé, y compris classé par un autre membre entre-temps. Complément d'un doublon à classer, relance refusée. |
| `tests/Controller/LinkClassifyTest.php` | `GET` et `POST /liens/{id}/classer` : 200 sur un lien à classer, 404 ou redirection sur un lien classé, classement puis redirection avec message, classement concurrent signalé, anonyme redirigé vers la connexion. |
| `tests/E2E/ClassifyTest.php` | Badge « À classer », filtre, modale « Classer » avec catégorie existante et catégorie créée, disparition du badge. |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Enum/Type/LinkChannel.php` | Ajouter `case Ios = 'ios';`. |
| `src/Entity/Link.php` | `isUnclassified()` : aucune catégorie. |
| `src/Service/LinkManager.php` | Ajouter `collect(string $url, User $poster): Link` (création sans catégorie, canal `ios`, par `create()`). `complete()` annonce au premier classement. `reannounce()` refuse un lien à classer. |
| `src/MessageHandler/FetchLinkPreviewHandler.php` | Enregistre l'aperçu, relit le lien et décide de l'annonce sous le verrou du lien. |
| `src/State/ExtensionDuplicateProcessor.php`, `src/Twig/Components/LinkForm.php` | Complément d'un doublon par `LinkClassifier::complete()`. |
| `src/Service/LinkAnnouncer.php` | `announce()` ignore un lien sans catégorie. |
| `src/Repository/LinkRepository.php` | `filtered()` : `l.categories IS EMPTY` quand `LinkFilter::$unclassified`. |
| `src/Search/LinkFilter.php` | Ajouter le drapeau `unclassified`, gardé par les `without*()`, et un `onlyUnclassified()` pour le compteur. |
| `src/Twig/Components/LinkList.php` | LiveProp `?bool` `a-classer` dans l'URL (absente tant qu'elle est nulle). `isFiltered()` en tient compte, `getUnclassifiedCount()` compte avec les autres filtres actifs. |
| `src/Controller/PageController.php`, `templates/page/index.html.twig` | Paramètre `a-classer` transmis au fil. `LinkRepository` injecté par le constructeur. |
| `templates/components/LinkList.html.twig` | Pastille « À classer (n) », affichée seulement si n > 0 ou si le filtre est actif (`data-test="filter-unclassified"`). |
| `templates/link/_card.html.twig` | Sans catégorie : badge « À classer » (`data-test="link-unclassified"`) et bouton « Classer » (`data-test="link-classify"`) vers la modale, à la place des pastilles de catégorie. |
| `src/Controller/LinkController.php` | Action `classify` sur `GET|POST /liens/{id}/classer` (`app_link_classify`) : rend la frame, délègue à `LinkClassifier::classify()`, message « Lien classé. », redirige un lien déjà classé avec « Ce lien est déjà classé. », traite `LinkAlreadyClassifiedException` par « Ce lien vient d'être classé ». |
| `templates/admin_link/show.html.twig`, `src/Controller/AdminLinkController.php` | Sur un lien à classer, message « il sera annoncé à son premier classement » à la place de « Relancer l'annonce ». `LinkUnclassifiedException` traitée. |
| `composer.json`, `composer.lock`, `symfony.lock`, `config/reference.php` | `symfony/lock` `8.1.*`. |
| `tests/Service/Preview/PreviewTestKit.php`, `tests/Controller/AdminLinkWebTestCase.php`, `tests/Service/LinkManagerReannounceTest.php` | Liens de test dotés d'une catégorie, sans quoi la garde d'annonce les ignore. |
| `.gitignore` | `/ios/build/`, `xcuserdata/`, `*.xcuserstate`. |
| `forge/stack.md` | Section client iOS (Swift, SwiftUI, Share Extension, Personal Team, `ios/`). Mise à jour par `/forge:sync`, avec `symfony/lock`. |

## Hors scope

- **Classement automatique par IA (Claude API, 11 h et 16 h)** : feature à part, refusée à court terme par la vision. Elle sera cadrée par `/forge:feature-pitch` après édition de la vision.
- **Reclasser un lien déjà classé** : story `reclassement-collectif`. `classify()` ne s'applique qu'aux liens sans catégorie.
- **Distribution à d'autres membres** (Apple Developer Program, ad hoc, TestFlight) : story suivante.
- **Tests automatisés iOS (XCTest) et CI iOS** : aucune CI dans le projet, recette manuelle.
- **Comptage par canal** : aucune méthode de lecture (story `indicateurs-mensuels`).
- **Ajout de la cible iOS au `Makefile`** : le build passe par Xcode et `ios/README.md`.

## Impacts transverses

- **Cloisonnement des données** : non concerné, Radar n'a pas de multi-tenant. La clé ne donne accès qu'à `/api/`, et le nouvel appel reste limité à l'ajout (`ExtensionScopeTest` reste vert).
- **Déclinaisons / thèmes** : badge et pastille dans les tokens existants, en clair et en sombre. Pas de couleur par type pour l'état « à classer », qui n'est pas un type.
- **Traduction / i18n** : libellés en dur en français, comme le reste de l'interface (R11) : « À classer », « Classer », « Lien classé. », « Ce lien vient d'être classé », messages de l'API reçus par l'app iOS.
- **API / exposition externe** : une nouvelle opération POST sous `/api/`, sans documentation exposée (`enable_docs: false`). Elle est authentifiée par la clé d'extension et limitée par `extension_api_failure`.
- **Droits d'accès** : le classement est ouvert à tout `ROLE_USER` (`access_control ^/`), sans voter (R2). Le refus « déjà classé » est une règle métier dans `LinkManager`, pas un droit.
- **Emails / notifications** : l'annonce Google Chat est différée au premier classement. Aucun autre changement.
- **Migration de données** : aucune.
- **Comportement par défaut** : sans l'app iOS, aucun lien à classer n'existe. La pastille du filtre ne s'affiche pas et les cartes ne changent pas.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/State/SharedLinkProcessor.php` | functional (`tests/Api/SharedLinkTest.php`) | URL seule, texte avec lien (premier lien retenu), texte sans lien en 422, adresse refusée en 422, doublon en 409 sans modifier la carte existante, clé absente ou révoquée en 401. Lien créé sans catégorie, canal `ios`, posteur propriétaire de la clé, `announcedAt` null. |
| `src/Service/LinkAnnouncer.php` | unit (`tests/Service/LinkAnnouncerTest.php`) | `announce()` n'envoie rien pour un lien sans catégorie, et envoie toujours pour un lien classé non annoncé. |
| `src/Service/LinkClassifier.php` | functional (`tests/Service/LinkClassifierTest.php`) | `classify()` : annonce si l'aperçu est prêt et pas d'annonce s'il est en attente, `LinkAlreadyClassifiedException` sur un lien classé ou classé entre-temps par un autre membre, sans seconde annonce. Doublon à classer complété. `reannounce()` refuse un lien à classer. La limite de 3 est portée par `LinkClassification` (`LinkClassifyTest`). |
| `src/MessageHandler/FetchLinkPreviewHandler.php` | functional (`tests/MessageHandler/FetchLinkPreviewHandlerTest.php`) | Un lien à classer reçoit son aperçu sans être annoncé. Classé pendant que l'aperçu est en attente, ou pendant l'enrichissement, il est annoncé une seule fois, à la fin de l'aperçu. |
| `src/Repository/LinkRepository.php` / `LinkFacetRepository.php` | functional (`tests/Controller/LinkClassifyTest.php`) | Le filtre à classer ne renvoie que les liens sans catégorie, et le compteur est juste. Un filtre par catégorie ou par équipe exclut les liens à classer, la recherche les trouve. |
| `src/Controller/LinkController.php` (`classify`) | functional (`tests/Controller/LinkClassifyTest.php`) | Parcours `GET` et `POST`, message, redirection, catégorie requise, lien déjà classé, anonyme redirigé vers la connexion. |
| Modale admin, complément de doublon | functional (`AdminLinkReannounceTest`, `LinkFormDuplicateTest`) | Lien à classer : message à la place de la relance. Doublon à classer complété depuis le formulaire : classé et annoncé une fois. |
| Badge, filtre, modale | E2E (`tests/E2E/ClassifyTest.php`) | Un lien à classer porte le badge. Le filtre l'isole. La modale le classe avec une catégorie existante et une catégorie créée à la frappe, le badge disparaît et le lien sort du filtre. |
| Formulaire, extension, partage Android | non-régression | Les tests existants (`LinkManagerTest`, `ExtensionLinkTest`, `AddLinkTest`, `PwaTest`) restent verts : ajout sans catégorie toujours refusé. |

**Recette manuelle iOS**, consignée à l'implémentation :
- **Simulateur, vers `radar.wip`** : clé valide puis révoquée. Partage d'une page Safari, d'un texte avec lien, d'un texte sans lien, d'un doublon. Envoi sans réseau (mode avion du Mac ou serveur arrêté).
- **iPhone, vers la production** : installation par Xcode, Radar visible dans le menu Partager de Safari, YouTube et X, envoi, puis lien visible « à classer » dans la PWA.

**Hors scope tests** :
- Pas de XCTest : l'app n'a pas de logique métier, et la recette couvre le seul parcours.
- La réinstallation tous les 7 jours n'est pas testée : c'est une contrainte d'Apple, documentée dans `ios/README.md`.
- Pas d'E2E du menu Partager iOS : Playwright ne pilote pas l'iPhone.

## Ordre d'exécution

1. [ ] **Prototype de faisabilité iOS : clé partagée avec un compte gratuit**
   - Objectif : prouver qu'avec la Personal Team, l'app écrit une valeur que la Share Extension relit, en essayant d'abord le partage de trousseau, puis un App Group en repli. **Si aucun des deux n'est accepté à la signature ou à l'exécution, arrêter et revenir vers le porteur** (le choix « clé dans l'app » du plan tomberait).
   - Fichiers : `ios/Radar.xcodeproj`, les deux cibles, un `KeyStore.swift` minimal.
   - Vérification : dans le Simulateur, valeur écrite dans l'app et lue dans la feuille de partage de Safari. Signature acceptée pour l'iPhone du porteur.
   - Commitable seule : oui (squelette `ios/`).

2. [x] **Serveur : ajout sans catégorie, canal `ios`, garde d'annonce**
   - Objectif : opération d'API dédiée opérationnelle, lien créé à classer et non annoncé.
   - Fichiers : `LinkChannel`, `LinkManager::collect()`, `LinkAnnouncer`, `SharedLink`, `SharedLinkProcessor`, `tests/Api/SharedLinkTest.php`, compléments de `LinkAnnouncerTest`.
   - Vérification : `make phpunit` vert, `make lint` (Mago) à zéro finding, `symfony console doctrine:schema:validate` sans écart.
   - Commitable seule : oui.

3. [x] **Serveur : repérer et classer**
   - Objectif : badge, filtre « à classer », modale « Classer », annonce au premier classement, relance admin bloquée.
   - Fichiers : `LinkFilter`, `LinkRepository`, `LinkFacetRepository`, `LinkList` (PHP et Twig), `_card.html.twig`, déclencheur admin, `LinkClassification`, `LinkClassificationType`, `LinkClassificationForm` (PHP et Twig), `link/classify.html.twig`, `LinkController::classify`, `LinkAlreadyClassifiedException`, `LinkManager::classify()` et `reannounce()`, tests unitaires, fonctionnels et E2E associés.
   - Vérification : `make phpunit`, `make playwright` (`ClassifyTest` et non-régression `AddLinkTest`, `FilterTest`, `AdminLinkTest`), `make lint`.
   - Commitable seule : oui.

4. [x] **App iOS et Share Extension**
   - Objectif : écran de clé (coller, tester), partage en un geste, messages de résultat, adresse selon le build.
   - Fichiers : `ios/Shared/*`, `ios/Radar/*`, `ios/RadarShare/*`, `ios/Config/*.xcconfig`, `ios/README.md`, `.gitignore`.
   - Vérification : build Debug dans le Simulateur. Partage depuis Safari vers `radar.wip`, lien visible « à classer » dans le fil.
   - Commitable seule : oui.

5. [ ] **Recette et QA finale**
   - Objectif : recette Simulateur et iPhone consignée (voir Stratégie de test), suite complète verte.
   - Fichiers : aucun hors corrections.
   - Vérification : `make quality` (ou `make lint` + `make phpunit`), `make playwright`, recette consignée dans `report.md`.
   - Commitable seule : oui.

## Critères de sortie

- [ ] La Share Extension lit la clé saisie dans l'app avec un compte Apple gratuit (étape 1 consignée : partage de trousseau ou App Group).
- [x] `POST` de l'opération dédiée : lien sans catégorie, canal `ios`, non annoncé. Réponses 201, 401, 409 et 422 couvertes par `tests/Api/SharedLinkTest.php`.
- [x] `LinkSubmission`, l'opération de l'extension et le formulaire d'ajout refusent toujours un lien sans catégorie (tests existants verts).
- [x] Un lien à classer est annoncé une seule fois, à son premier classement, y compris quand l'aperçu est encore en attente.
- [x] Aucune migration : `doctrine:schema:validate` vert, aucun fichier dans `migrations/`.
- [ ] `make phpunit` et `make playwright` verts, Mago à zéro finding, sans baseline.
- [ ] Recette manuelle Simulateur et iPhone consignée, critères d'acceptation iOS du pitch couverts.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Le compte gratuit refuse le partage de trousseau et l'App Group entre l'app et l'extension | moyenne | Étape 1 en premier, avant tout code serveur. Si le refus est confirmé : arrêt et retour au porteur. |
| Le Simulateur ne résout pas `radar.wip` ou refuse le certificat de Symfony CLI | moyenne | Installer l'autorité de certification dans le Simulateur (`xcrun simctl keychain booted add-root-cert`) et passer par le proxy de Symfony CLI. À défaut, viser `https://127.0.0.1:<port>` en Debug. Documenté dans `ios/README.md`. |
| Double annonce, ou aucune, si le classement et la fin de l'aperçu sont simultanés | faible | Les deux chemins passent par `announce()`, qui teste `announcedAt`, et relisent le lien sous le verrou du lien avant de décider. Tests « classé pendant l'aperçu » et « classé pendant l'enrichissement ». |
| Deux membres classent le même lien en même temps | faible | `classify()` prend le verrou du lien, le relit et lève `LinkAlreadyClassifiedException` s'il a déjà des catégories. Message « Ce lien vient d'être classé ». |
| `l.categories IS EMPTY` coûte cher sur le fil | faible | Sous-requête sur `link_category` déjà indexée par la clé de jointure. Volume de quelques milliers de liens. |
| Un lien sans catégorie casse un rendu qui suppose au moins une catégorie (carte, annonce, page du lien, filtre par équipe) | moyenne | Revue des usages de `getCategories()` à l'étape 3. `LinkAnnouncementCard` n'est plus appelée pour un lien à classer (garde et relance bloquée). Test E2E de la carte et de la page du lien. |
| L'app cesse de fonctionner au bout de 7 jours | certaine | Contrainte acceptée au pitch, procédure de réinstallation dans `ios/README.md`. |

## Questions ouvertes

- **Chemin et nom de l'opération d'API** : `POST /api/extension/shared-links`, ou un préfixe propre comme `/api/ios/links`. Options : (a) sous `/api/extension/`, (b) `/api/ios/`. Recommandé : (a), c'est la même clé et la même famille de ressources que l'extension, et `ExtensionScopeTest` la couvre déjà. → tranché : (a), `/api/extension/shared-links`.
