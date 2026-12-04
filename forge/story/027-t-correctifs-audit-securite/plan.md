# Plan technique — Corriger les points de l'audit de sécurité du 2026-12-03

> **But** : figer le comment de la correction de tous les points de l'audit du 2026-12-03 (backend, app iOS, extension Chrome, infra) — lots, ordre, tests et retour arrière.
> **Registre** : technique
> **Story** : `forge/story/027-t-correctifs-audit-securite/`
> **Amont** : `forge/story/017-t-durcissement-securite/` (audit du 2026-11-03, ses points « hors scope » sont repris ici)

## Motivation

L'audit du 2026-12-03 (lecture du code par périmètre, `composer audit`, `npm audit`, en-têtes de la prod lus par `curl`) n'a relevé aucune faille critique ni haute. Il reste 4 points de sévérité moyenne, 9 points bas et une série de points d'information :

| # | Point | Sévérité | Ancrage |
|---|---|---|---|
| 1 | 35 avis Composer sur 14 paquets, dont `ux-live-component` (contournement d'`#[IsGranted]` par batch vide, CVE-2026-133774), `twig/twig` (autoescape manquant, CVE-2026-133771), `NoPrivateNetworkHttpClient` (identifiants envoyés à un autre hôte, CVE-2026-133757) ; 1 avis npm `source-map-js` | Moyenne | `composer.lock`, `package-lock.json` |
| 2 | Bombe gzip : le plafond de 5 Mo des images compte les octets compressés, Symfony décompresse → OOM du worker, message relivré toutes les heures | Moyenne | `src/Service/Preview/PreviewImageStore.php:74-81` |
| 3 | Injection de prompt vers Claude Code : les outils MCP de lecture renvoient titres, descriptions et contextes tiers à une session qui a aussi Bash | Moyenne | `src/Mcp/ReadTools.php:115-177` |
| 4 | Mots de passe : aucun changement en libre-service, provisoire définitif, 8 caractères min., limitation de connexion par IP seulement | Moyenne | `src/Form/Model/User*.php`, `config/packages/security.yaml` |
| 5 | Flux RSS sans plafond d'articles par relève → inondation de liens et d'annonces | Basse | `src/Service/SourcePublisher.php:44-60` |
| 6 | Aucune limite de débit sur la création de liens (web, extension, iOS) ; file Messenger unique | Basse | `src/Service/LinkManager.php`, `config/packages/messenger.yaml` |
| 7 | La clé d'extension survit au changement de mot de passe et à la réactivation d'un compte | Basse | `src/Service/UserManager.php:69-90` |
| 8 | `POST /api/extension/duplicate/{id}/categories` accepte `[]` (lecture par énumération d'ID) ; tableaux `categories` non bornés avant la requête `IN` | Basse | `src/ApiResource/ExtensionCategorySelection.php`, `src/State/Extension*Processor.php` |
| 9 | Le limiteur d'échecs de l'API bloque par IP, clés valides comprises (NAT du bureau) | Basse | `src/EventListener/ExtensionApiThrottleListener.php:36` |
| 10 | Extension : URL de l'onglet envoyée dès l'ouverture de la bulle, contrairement à la politique de confidentialité ; iOS : envoi sans confirmation, texte partagé envoyé en entier | Basse | `extension/popup.js:143-147,233`, `ios/RadarShare/ShareViewController.swift:30-62` |
| 11 | URL de webhook (`key`, `token`) journalisées par `http_client` et vidées sur stderr par `fingers_crossed` ; `GOOGLE_CHAT_DSN` obsolète dans le `.env` de prod | Basse | `config/packages/monolog.yaml`, `environments/prod/.env` |
| 12 | CSP limitée à `frame-ancestors`, `nosniff` seulement sur les médias, pas de `Permissions-Policy` | Basse | `src/EventListener/SecurityHeadersListener.php` |
| 13 | Déconnexion en GET sans CSRF ; énumération des comptes par le temps de réponse de la connexion | Basse | `security.yaml` (`logout`), `templates/base.html.twig:131` |
| 14 | IA : renommages de catégories sans plafond ; une page piégée peut orienter les autres liens de son lot de 30 | Basse | `src/Service/AiTaxonomyPass.php:63-72`, `src/Service/AiLinkPass.php:22` |
| I1 | Trousseau iOS en `AfterFirstUnlock`, pas de bouton « Oublier la clé » | Info | `ios/Shared/KeyStore.swift:33` |
| I2 | Extension : `radar.wip` dans le manifest de prod, clé saisie en `type="text"` | Info | `extension/manifest.json:18`, `extension/popup.html:21` |
| I3 | Une seule clé par membre, partagée entre ses appareils | Info | `src/Service/ExtensionKeyManager.php` |
| I4 | Extension distribuée décompressée, sans signature ni mise à jour automatique | Info | `templates/extension_key/_install.html.twig` |
| I5 | `/liens/reprendre` : tout membre peut poster au nom d'un autre | Info | `src/Controller/LinkController.php:75` |
| I6 | Conteneur en root ; `.mcp.json` en `npx …@latest` ; `RADAR_MCP_TOKEN` sans longueur minimale | Info | `docker/Dockerfile`, `.mcp.json`, `src/Security/McpTokenHandler.php` |
| I7 | Dépôt public : nom du serveur et utilisateur SSH dans `.env.script.example` | Info | `environments/prod/.env.script.example` |
| I8 | SSRF : ports non restreints (IP publique du VPS joignable depuis le conteneur selon le pare-feu hôte) ; images d'aperçu orphelines | Info | `src/HttpClient/PreviewHttpClientFactory.php`, `src/Service/LinkManager.php:120` |

**Pourquoi maintenant** : le point 1 corrige des failles publiées dont une vise un mécanisme utilisé par Radar (`#[IsGranted]` de `SourceForm` et `CategoryRenameForm`) ; le point 2 peut arrêter toute la file Messenger sans aucun membre malveillant.

## Approche retenue

Huit lots indépendants, chacun commitable et déployable seul, ordonnés par rapport risque/coût. Les lots A et B sont des correctifs de quelques lignes ; les lots D et G touchent des parcours (connexion, partage) et portent les décisions de la section « Questions ouvertes ».

**Lot A — Dépendances.** `symfony/*` en 8.1.12, `twig/*` en 3.31.1, `symfony/ux-*` en 3.8.1 (contrairement à la story 017, la montée mineure d'UX est cette fois nécessaire : les correctifs n'existent qu'en 3.8.1, la contrainte `^3.5.1` de `composer.json` l'autorise). `npm audit fix` pour `source-map-js` (outillage de build).

**Lot B — Robustesse du worker.**
- `PreviewImageStore::download()` envoie `Accept-Encoding: identity` (la présence de l'en-tête désactive l'inflate de Symfony, `CurlResponse.php:126`) et rejette toute réponse portant un `Content-Encoding` ; le plafond de 5 Mo compte alors les vrais octets.
- `SourcePublisher` publie au plus `MAX_ITEMS_PER_FETCH = 20` nouveaux articles par relève, les plus récents ; les autres sont marqués vus (`SourceItem`) sans publication, et la relève le journalise.
- Un limiteur `link_submission` (sliding window, 30 liens par heure et par membre) protège `LinkManager::add()` et `collect()` (formulaire, extension, iOS) ; dépassé → `LinkRateLimitException`, mappée en 429 côté API et en message de formulaire côté web. `publish()` (sources, plafonnées ci-dessus) et `seed()` (reprise) n'en dépendent pas.
- Un transport `announce` reçoit `SendAnnouncement` et `RunAiPass` ; le worker consomme `scheduler_default announce async` dans cet ordre : une rafale d'aperçus ne retarde plus les annonces. Même conteneur, pas de nouveau service.

**Lot C — Clés d'extension et API.**
- `UserManager::changePassword()` et `deactivate()` révoquent la clé (`ExtensionKeyManager::revoke`) : une réactivation n'en ressuscite plus.
- `ExtensionCategorySelection::$categories` et `ExtensionLink::$categories` : `Assert\Count(min: 1, max: 3)` et `Assert\All([new Assert\Type('int')])`, validés par API Platform avant le processor ; la requête `IN` ne voit plus jamais plus de 3 ids.
- `ExtensionApiThrottleListener` indexe le limiteur sur IP + empreinte SHA-256 du jeton présenté (ou `anonymous` sans en-tête) : une clé révoquée qui insiste ne bloque qu'elle-même, plus les collègues derrière la même IP. Une clé de 256 bits rend le brute-force sans objet.

**Lot D — Mots de passe et connexion.**
- Page « Mon mot de passe » (`/mon-compte/mot-de-passe`, tout membre) : mot de passe actuel (`UserPassword` de Symfony Validator) + nouveau, confirmé. Changer son mot de passe invalide ses autres sessions et ses cookies « se souvenir de moi » (signés sur `password`) et révoque sa clé (lot C).
- Drapeau `User::$passwordChangeRequired` (migration, défaut `false` pour l'existant), posé à la création et à chaque réinitialisation par l'admin permanent ; un listener `kernel.request` redirige vers la page tant qu'il est vrai (sauf la page elle-même, `/logout`, `/api`, `/mcp`, les assets).
- 12 caractères minimum ; `NotCompromisedPassword` selon la réponse à la question ouverte Q3.
- `login_throttling` : `max_attempts: 5`, `interval: '15 minutes'`, plus un limiteur par email seul (20 par heure), passé par `limiter:` (classe étendant `AbstractRequestRateLimiter`).
- Énumération par le temps de réponse : un user provider qui, pour un email inconnu, vérifie un hash factice avant de lever `UserNotFoundException` aligne les temps (un listener sur `LoginFailureEvent` arriverait trop tard, l'écart de temps étant déjà produit).
- Déconnexion : `logout: { enable_csrf: true }`, le lien du menu devient un petit formulaire POST avec jeton (le CSRF sans état de Symfony vérifie `Origin`, pas garanti sur une navigation GET).

**Lot E — En-têtes HTTP et logs.**
- `SecurityHeadersListener` ajoute `X-Content-Type-Options: nosniff` et `Permissions-Policy: camera=(), microphone=(), geolocation=()` sur toute réponse principale.
- CSP complète avec nonce : `default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-src https://www.youtube-nocookie.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`. Le nonce est généré par requête et passé à `importmap()` (`{{ importmap('app', {nonce: csp_nonce}) }}`). Livrée d'abord en `Content-Security-Policy-Report-Only` (une semaine, violations journalisées par un endpoint `/csp-report`), puis basculée en bloquante.
- Monolog prod : canal `http_client` exclu du handler `main` (les requêtes vers `chat.googleapis.com?key=…&token=…` ne sont plus journalisées). Retrait manuel de `GOOGLE_CHAT_DSN` du `.env` de prod.
- Webhooks en clair en base : risque accepté et documenté (la base est sur le même périmètre que `APP_SECRET`), pas de chiffrement.

**Lot F — IA et MCP.**
- Plafond de renommages par passage (`AiCategoryCurator::MAX_RENAMES_PER_PASS = 10`), partagé entre le passage IA de Radar et `rename_category` du MCP ; au-delà, l'action est rejetée et journalisée comme les fusions.
- Plafond de `reclassify_link` et `redescribe_link` par passage MCP (50).
- `ReadTools` : les champs texte tiers (titre, description, site, contexte, noms de catégories) sont renvoyés sur une ligne (retours à la ligne et tabulations remplacés par une espace), pour casser la mise en forme d'une consigne injectée.
- Côté poste : la page d'aide MCP (`McpHelpController`) recommande une session Claude Code dédiée, ouverte dans un dossier dont le `.claude/settings.json` n'autorise que `mcp__radar__*` et refuse `Bash`, `Write`, `Edit`, `WebFetch`, `mcp__computer-use__*`, `mcp__Claude_Browser__*`. Le serveur `radar` est retiré de la configuration MCP du projet de développement.
- Lot de l'IA de classement ramené de 30 à 10 liens (`AiLinkPass::LINK_LIMIT`) : une page piégée influence moins de voisins, au prix de plus d'appels.

**Lot G — Clients.**
- Extension :
  - `checkDuplicate()` n'envoie que des URL http(s), fragment retiré, et jamais pour un hôte `localhost`, IP privée ou nom sans point ;
  - la politique de confidentialité dit la vérité : l'adresse est envoyée à l'ouverture de la bulle pour signaler un doublon ;
  - `packagedManifest()` retire `https://radar.wip/*` des `host_permissions` ;
  - champ de clé en `type="password"` ;
  - version 0.3.0 pour déclencher l'alerte de mise à jour.
- iOS :
  - l'URL est extraite sur l'appareil (`NSDataDetector`), seul le premier lien http(s) part au serveur, jamais le texte ;
  - confirmation selon la question ouverte Q1 ;
  - trousseau en `kSecAttrAccessibleWhenUnlockedThisDeviceOnly` (l'élément existant est réécrit à la première lecture) ;
  - bouton « Oublier la clé » dans `KeyView`.
- Côté serveur, `SharedLink::$text` reste accepté une version (anciennes apps), puis retiré.

**Lot H — Infra et divers.**
- Image : utilisateur non root (`USER www-data`, `setcap` sur FrankenPHP pour le port 80 comme le documente l'image, `chown` des volumes `data` et `storage` à la première migration).
- `.mcp.json` : versions épinglées (`chrome-devtools-mcp@x.y.z`, `@playwright/mcp@x.y.z`).
- `McpTokenHandler` refuse un jeton de moins de 32 caractères.
- `.env.script.example` : `REMOTE_USER=` et `REMOTE_HOST=` vides.
- `/liens/reprendre` et `/design-system` selon la question ouverte Q4.
- Images orphelines : `LinkManager::remove()` supprime aussi l'aperçu et la favicon si aucun autre lien ne les référence.
- Ports SSRF : vérification sur le VPS (depuis le conteneur, `curl` vers l'IP publique du VPS sur les ports non exposés) ; si un service répond, règle `DOCKER-USER` côté hôte, pas de code.

**Impact sur les clients existants** :

- Lot C : une extension ou une app dont la clé a été révoquée par un changement de mot de passe affiche « clé refusée » ; le membre recolle une nouvelle clé (FAQ à jour).
- Lot D : à la mise en production, aucun compte n'a le drapeau ; les comptes créés ou réinitialisés ensuite devront changer leur mot de passe à la première connexion. La déconnexion reste un clic.
- Lot G : l'extension 0.2.0 continue de fonctionner (aucun contrat d'API changé, sauf `categories: []` sur le complément de doublon, que la bulle n'envoie jamais) ; les anciennes apps iOS continuent d'envoyer `text`, accepté jusqu'au retrait.

### Mécanismes mobilisés

- **Pattern** : limiteurs de débit au point d'entrée métier, plafonds de lot, révocation en cascade, CSP à nonce en deux temps (report-only puis bloquante), moindre privilège (conteneur, session Claude Code dédiée).
- **Lib / composant** : existant uniquement — RateLimiter, Validator (`UserPassword`, `NotCompromisedPassword`, `Count`, `All`), Messenger (transport supplémentaire sur le même DSN Doctrine), Monolog, Security (`limiter:` du login throttling, `logout.enable_csrf`). **Aucune nouvelle dépendance.**
- **Mécanisme d'extension** : `#[AsEventListener]`, services autoconfigurés, options de configuration des bundles. Aucune modification de `vendor/`.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Lire les images par `stream()` en cumulant les octets décompressés | Plus de code que `Accept-Encoding: identity`, pour le même effet ; les images sont déjà compressées, gzip n'apporte rien. |
| Second conteneur worker dédié aux annonces | Le limiteur par domaine vit dans le cache local du conteneur (`compose.yaml:37`) ; un consumer sur plusieurs transports ordonnés suffit. |
| `nelmio/security-bundle` pour la CSP | Nouvelle dépendance ; un nonce par requête tient dans le listener existant. |
| Chiffrer les URL de webhook en base | La clé serait dans `APP_SECRET`, sur le même serveur que la base : gain faible pour une migration de données. |
| Exiger des catégories non vides ET un ID égal au doublon de l'URL (point 8) | `Count(min: 1)` suffit à fermer la lecture par énumération ; compléter un autre lien reste possible depuis le web, c'est voulu (R5). |
| Certificate pinning iOS | Maintenance des certificats Caddy (renouvellement automatique) sans menace qui le justifie pour un outil interne. |
| Rendre le dépôt privé | Décision produit, voir Q5 ; aucun secret n'est versionné. |

## Modèle de données

| Entité | Changement | Migration |
|---|---|---|
| `User` | `password_change_required` (bool, défaut `false`) | `symfony console make:migration`, réversible |
| `messenger_messages` | nouvelle valeur de `queue_name` (`announce`), pas de changement de schéma | aucune |

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Exception/LinkRateLimitException.php` | Création de liens au-delà du plafond horaire. |
| `src/Controller/AccountController.php` | Page « Mon mot de passe ». |
| `src/Form/AccountPasswordType.php`, `src/Form/Model/AccountPassword.php` | Mot de passe actuel + nouveau. |
| `src/EventListener/PasswordChangeRequiredListener.php` | Redirige vers la page tant que le drapeau est posé. |
| `src/Security/EmailLoginRateLimiter.php` | Limiteur de connexion par email + par IP. |
| `src/Security/TimingSafeUserProvider.php` | Hash factice vérifié pour un email inconnu. |
| `templates/account/password.html.twig` | Formulaire. |
| `src/Controller/CspReportController.php` | Reçoit les rapports de violation pendant la phase report-only. |
| `migrations/VersionXXXX.php` | Colonne `password_change_required`. |
| Tests associés (voir Stratégie de test) | |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `composer.lock`, `package-lock.json` | Lot A. |
| `src/Service/Preview/PreviewImageStore.php` | `Accept-Encoding: identity`, refus de `Content-Encoding`. |
| `src/Service/SourcePublisher.php` | Plafond de 20 articles par relève. |
| `src/Service/LinkManager.php` | Limiteur sur `add()` et `collect()` ; nettoyage des images orphelines dans `remove()`. |
| `config/packages/rate_limiter.yaml` | Limiteurs `link_submission`, `login_email`. |
| `config/packages/messenger.yaml`, `environments/prod/compose.yaml`, `.symfony.local.yaml` | Transport `announce`, consumer sur trois transports. |
| `config/packages/api_platform.yaml` | `LinkRateLimitException: 429`. |
| `src/Service/UserManager.php` | Révocation de la clé ; drapeau à la création et à la réinitialisation. |
| `src/ApiResource/ExtensionCategorySelection.php`, `src/ApiResource/ExtensionLink.php` | `Count`, `All(Type int)`. |
| `src/EventListener/ExtensionApiThrottleListener.php` | Clé du limiteur = IP + empreinte du jeton. |
| `src/Entity/User.php` | Drapeau. |
| `src/Form/Model/UserCreation.php`, `UserPassword.php` | 12 caractères min. (+ `NotCompromisedPassword` selon Q3). |
| `config/packages/security.yaml` | `login_throttling` (interval, `limiter`), `logout.enable_csrf`, provider. |
| `templates/base.html.twig` | Déconnexion en formulaire POST ; nonce passé à `importmap()`. |
| `src/EventListener/SecurityHeadersListener.php` | `nosniff`, `Permissions-Policy`, CSP à nonce. |
| `config/packages/monolog.yaml` | `!http_client` sur `main` en prod. |
| `src/Service/AiCategoryCurator.php`, `src/Mcp/ReviewTools.php`, `src/Service/AiLinkPass.php` | Plafonds de renommage et de révision, lot de 10. |
| `src/Mcp/ReadTools.php` | Champs texte sur une ligne. |
| `templates/mcp_help/*` | Session Claude Code dédiée. |
| `extension/popup.js`, `popup.html`, `manifest.json`, `src/Service/ExtensionPackage.php`, `public/confidentialite-extension.html` | Lot G, extension. |
| `ios/RadarShare/ShareViewController.swift`, `ios/Shared/KeyStore.swift`, `ios/Shared/RadarClient.swift`, `ios/Radar/KeyView.swift` | Lot G, iOS. |
| `docker/Dockerfile`, `.mcp.json`, `src/Security/McpTokenHandler.php`, `environments/prod/.env.script.example` | Lot H. |
| `forge/stack.md` | Versions, transports, en-têtes. |

## Hors scope

- **Clé par appareil (I3)** : nouvelle entité, migration, écran de gestion — c'est une feature ; story `f` dédiée si Q2 dit oui.
- **Publication de l'extension sur le Chrome Web Store (I4)** : démarche de compte développeur et de revue, pas de code ; dépend de Q6.
- **Bait-and-switch des aperçus rafraîchis** (une page change son titre après acceptation) : comportement voulu du rafraîchissement à 7 jours, risque accepté.
- **Caractères de mise en forme Chat** : déjà hors scope de la story 017.

## Impacts transverses

- **Modules clients impactés** : pare-feux `main` et `api` ; worker Messenger ; extension Chrome (nouvelle version à installer) ; app iOS (nouvelle build) ; sessions Claude Code de curation.
- **Migration de données** : une colonne booléenne avec défaut ; aucun backfill.
- **Impacts prod / infra** : rebuild de l'image ; commande du worker modifiée ; propriétaire des volumes changé une fois (lot H) ; retrait manuel de `GOOGLE_CHAT_DSN` ; vérification du pare-feu hôte.
- **Droits d'accès** : `/mon-compte/mot-de-passe` ouvert à tout membre ; `/liens/reprendre` et `/design-system` selon Q4.
- **Sécurité** : vecteurs supprimés — CVE publiées, déni de service du worker, inondation par flux ou par clé volée, persistance d'une clé après reprise de compte, lecture par énumération, blocage collectif par NAT, secrets dans les logs, XSS sans filet. Pas de nouveau vecteur : l'endpoint `/csp-report` est authentifié par la session et borné en taille.

## Rollback et kill switch

- **Kill switch** : aucun, assumé ; chaque lot est un commit, retour arrière par `git revert` + `./deploy.sh`.
- **CSP** : la phase report-only est elle-même le filet ; en mode bloquant, un retour à report-only est un changement d'en-tête d'une ligne.
- **Migration** : `down()` retire la colonne ; à jouer avant le revert du lot D.
- **Conteneur non root** : le revert du lot H remet root ; les volumes `chown` restent lisibles par root.
- **Cohabitation** : extension 0.2.0 et anciennes builds iOS restent compatibles (voir Impact sur les clients).

## Métriques (baseline → cible)

| Métrique | Baseline | Cible | Méthode de mesure |
|---|---|---|---|
| Avis Composer | 35 avis / 14 paquets (`df243dd`) | **0** | `symfony composer audit` |
| Avis npm | 1 haut (`df243dd`) | **0** | `npm audit` |
| Mémoire du worker sur une image gzip de 1 Mo → 1 Go | OOM (lecture de code) | **refus, < 10 Mo** | test unitaire `MockHttpClient` avec `Content-Encoding: gzip` |
| Liens publiés par une relève d'un flux de 1 000 articles neufs | 1 000 | **20** | test de `SourcePublisher` |
| Liens créés par un membre en 1 h | illimité | **30** | test fonctionnel API + formulaire |
| Clé d'extension valide après changement de mot de passe | oui | **non** | test de `UserManager` |
| Réponse de `duplicate/{id}/categories` avec `[]` | 200 + données | **422** | test API |
| Directives CSP au-delà de `frame-ancestors` | 0 | **≥ 8**, bloquante | `curl -D` sur la prod |
| URL de webhook dans les logs après un échec d'annonce | présente | **absente** | test Monolog (handler de test) |

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `PreviewImageStore` | unit | Requête avec `Accept-Encoding: identity` ; réponse `Content-Encoding: gzip` → `null` sans décompression ; image normale toujours stockée. |
| `SourcePublisher` | unit | 1 000 articles neufs → 20 publiés (les plus récents), 1 000 `SourceItem` ; relève suivante → 0. |
| `LinkManager` + limiteur | functional | 31e lien en 1 h : 429 sur `/api/extension/links` et `/api/shared-links`, erreur de formulaire sur le web ; `publish()` non limité. |
| Messenger | functional | `SendAnnouncement` et `RunAiPass` routés sur `announce`. |
| `UserManager` | unit | `changePassword` et `deactivate` révoquent la clé ; `activate` ne la recrée pas. |
| API extension | functional | `categories: []` → 422 ; 4 ids → 422 ; 3 ids → 200 ; une chaîne → 422. |
| `ExtensionApiThrottleListener` | functional | 10 échecs avec la clé A → la clé A reçoit 429, une clé valide B depuis la même IP passe. |
| Mot de passe | functional | Mauvais mot de passe actuel → erreur ; changement → autres sessions invalidées ; drapeau → redirection forcée, puis levée après changement ; 11 caractères → refus. |
| Connexion | functional | 6e tentative en 15 min sur un email → bloquée ; limite par email depuis deux IP. |
| Déconnexion | functional + E2E | GET `/logout` ne déconnecte plus ; le bouton du menu déconnecte. |
| `SecurityHeadersListener` | functional | `nosniff`, `Permissions-Policy`, CSP avec nonce identique à celui du `<script>` de l'importmap. |
| Pages | E2E | Suite `make playwright` complète en CSP bloquante en local (Live Components, Turbo, modale, vidéo YouTube). |
| Monolog | functional | Échec d'annonce → aucune entrée contenant `token=`. |
| IA / MCP | unit | 11e renommage d'un passage rejeté et journalisé ; `ReadTools` renvoie un titre multi-ligne sur une ligne. |
| Extension | E2E (`tests/E2E/Extension*`) | Onglet `http://localhost` → aucune requête `duplicate` ; manifest packagé sans `radar.wip`. |
| iOS | manuel (simulateur) | Partage d'une note contenant un lien → seule l'URL part (proxy) ; « Oublier la clé » ; clé relue après migration de l'accessibilité. |

**Hors scope tests** : le comportement du conteneur non root et la règle de pare-feu hôte se vérifient sur le VPS après déploiement.

## Ordre d'exécution

1. [x] **Lot A — Dépendances**
   - Objectif : 0 avis Composer et npm.
   - Commande : `symfony composer update "symfony/*" "twig/*" -W` puis `npm audit fix`.
   - Vérification : `symfony composer audit`, `npm audit`, `make lint`, `make phpunit`, `make playwright` verts ; diff du lock relu (UX en 3.8.1 attendu).
   - Commitable seule : oui.
2. [x] **Lot B — Robustesse du worker** (image gzip, plafond RSS, limiteur de création, transport `announce`)
   - Vérification : tests du lot ; `make phpunit`.
   - Commitable seule : oui.
3. [x] **Lot C — Clés d'extension et API**
   - Vérification : tests du lot ; `tests/Api/` verts.
   - Commitable seule : oui.
4. [x] **Lot F — IA et MCP** (plafonds, champs sur une ligne, lot de 10, page d'aide)
   - Vérification : tests du lot ; une session Claude Code dédiée créée sur le poste et testée sur `list_links`.
   - Commitable seule : oui.
5. [x] **Lot E — En-têtes et logs, phase 1** (`nosniff`, `Permissions-Policy`, CSP en report-only, `!http_client`)
   - Vérification : tests du lot ; `make playwright` sans rapport de violation.
   - Commitable seule : oui.
6. [x] **Lot D — Mots de passe et connexion** (migration)
   - Vérification : tests du lot ; `make phpunit`, `make playwright`.
   - Commitable seule : oui.
7. [x] **Lot G — Clients** (extension 0.3.0, build iOS)
   - Vérification : E2E extension ; essai sur simulateur.
   - Commitable seule : oui.
8. [x] **Lot H — Infra et divers**
   - Vérification : image construite et lancée en local en non root (`docker compose -f environments/prod/compose.yaml up`), écriture de la base et des aperçus OK.
   - Commitable seule : oui.
9. [ ] **Bascule prod** (après chaque lot ou groupés)
   - Retrait de `GOOGLE_CHAT_DSN` du `.env` de prod ; `./deploy.sh` ; `curl -D` sur `/login` ; vérification du pare-feu hôte (ports) ; une annonce réelle passe.
   - Commitable seule : non.
10. [ ] **Lot E — phase 2 : CSP bloquante** (une semaine après la phase 1, sans violation remontée)
    - Commitable seule : oui.
11. [ ] **Documentation** — `forge/stack.md`, FAQ de l'extension (clé révoquée au changement de mot de passe), `ios/README.md`.

## Critères de sortie

- [ ] `make phpunit` et `make playwright` verts ; `make lint` sans finding.
- [ ] `symfony composer audit` et `npm audit` : 0 avis.
- [ ] Toutes les métriques à leur cible.
- [ ] Bascule prod validée : en-têtes, worker, annonce réelle, extension 0.3.0 installée, build iOS distribuée.
- [ ] Questions ouvertes tranchées et reportées dans le plan.
- [ ] `forge/stack.md` aligné.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| UX 3.8 casse un Live Component | moyenne | Lot A seul, suites complètes avant tout autre changement. |
| La CSP bloque un script (Turbo, Stimulus, profiler en dev) | moyenne | Phase report-only d'une semaine ; CSP non posée sur `/_profiler` et `/_wdt`. |
| Le limiteur de 30 liens par heure gêne une reprise d'historique | faible | `seed()` non limité ; plafond ajustable dans `rate_limiter.yaml`. |
| Un membre perd l'accès de l'extension après un changement de mot de passe sans comprendre | moyenne | Message explicite dans la bulle (« clé révoquée, générez-en une nouvelle ») et FAQ. |
| Conteneur non root : volumes existants appartenant à root | moyenne | `chown` dans le service `migrate` avant le démarrage ; répétition en local. |
| `NotCompromisedPassword` : appel sortant vers l'API Have I Been Pwned (k-anonymat, 5 caractères de hash) | — | Selon Q3 ; `skipOnError: true` pour ne pas bloquer si l'API est indisponible. |

## Questions ouvertes

_(aucune — les six questions ci-dessous ont été tranchées le 2026-12-03 : recommandations retenues telles quelles.)_

### Décisions

- **Q1 — Partage iPhone : confirmation ou un seul geste ?** La vision promet le partage « en un geste ». *Recommandation* : garder le geste unique, mais afficher l'URL extraite avec un bouton « Annuler » pendant 3 secondes avant l'envoi.
- **Q2 — Clé par appareil (I3)** : story feature dédiée maintenant, plus tard, ou jamais ? *Recommandation* : plus tard ; la révocation au changement de mot de passe (lot C) couvre l'essentiel.
- **Q3 — `NotCompromisedPassword`** : accepter un appel sortant vers Have I Been Pwned à chaque création ou changement de mot de passe ? *Recommandation* : oui, avec `skipOnError`.
- **Q4 — `/liens/reprendre` et `/design-system`** : la reprise de l'historique Chat est-elle terminée ? *Recommandation* : réserver les deux routes à l'admin permanent.
- **Q5 — Dépôt public** : le garder public (aucun secret versionné, seulement des noms d'hôte) ou le rendre privé (déploiement par deploy key) ? *Recommandation* : public, avec `.env.script.example` vidé.
- **Q6 — Distribution de l'extension** : rester en mode développeur ou publier en non listé sur le Chrome Web Store ? *Recommandation* : Web Store non listé quand l'extension sera stabilisée (hors de cette story).
