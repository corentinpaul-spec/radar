# Report — Partager un lien vers Radar en un geste depuis le menu Partager de l'iPhone, grâce à une app native

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/022-f-app-iphone-partage/`
> **Amont** : `pitch.md` · `plan.md` · `review.md`

## Synthèse

- **Écarts** : 14 (9 volontaires, 5 ajouts), tous réalignés dans `plan.md`.
- **Critères** : 9 / 16 atteints, cochés dans `pitch.md` ; 4 / 7 critères de sortie cochés dans `plan.md`.
- **Non livré** : la recette sur l'iPhone réel et une partie de la recette au Simulateur. Les étapes 1 et 5 du plan sont donc partielles.
- **Dette** : 4 items, dont 1 critique.

Le code serveur et l'app sont livrés. Le classement est passé dans un service dédié, sous un verrou par lien ajouté pendant la review. Ce qui manque, c'est la preuve sur l'appareil : signature avec un compte gratuit, partage depuis YouTube et X, cas d'erreur, et 4 semaines d'usage.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| `LinkManager::classify()` | `LinkClassifier::classify()`, qui délègue à `LinkManager::complete()` | Mago : trop de méthodes dans `LinkManager` (implémentation) | `plan.md` §Approche retenue, §Périmètre |
| `classify()` relit le lien | Verrou flock par lien (`symfony/lock`, `LinkLocks`) et relecture sous le verrou, pour le classement, le complément de doublon et la fin de l'aperçu | Review [ROBUSTESSE] deux classements simultanés passent la garde, et [ROBUSTESSE] un classement pendant la fin de l'aperçu peut ne jamais être annoncé | `plan.md` §Approche retenue, §Mécanismes mobilisés, §Risques et mitigations |
| Annonce au seul classement par « Classer » | `complete()` annonce aussi un doublon à classer complété depuis le formulaire ou l'extension | C'est un premier classement par un autre chemin (implémentation) | `plan.md` §Approche retenue |
| Clé partagée par le trousseau, App Group en repli | Groupe de trousseau seul, sans App Group | Le partage de trousseau fonctionne au Simulateur (recette) | `plan.md` §Mécanismes mobilisés, §Périmètre |
| Compteur de la pastille dans `LinkFacetRepository` | `LinkFacetRepository::countMatching()` réutilisé tel quel, avec `LinkFilter::onlyUnclassified()` à la place de `withoutUnclassified()` | Non tracée | `plan.md` §Périmètre |
| LiveProp `a-classer` | LiveProp `?bool`, nulle par défaut | Rester absente de l'URL : `a-classer=0` cassait `SearchTest` (implémentation) | `plan.md` §Périmètre |
| Relance masquée dans `_card_admin_trigger.html.twig` | Message dans `admin_link/show.html.twig`, et `LinkUnclassifiedException` traitée par `AdminLinkController` | Non tracée | `plan.md` §Périmètre |
| Chemin de l'API à fixer | `POST /api/extension/shared-links` | Question ouverte tranchée (a) à l'implémentation | `plan.md` §Périmètre |
| `LinkManagerClassifyTest`, `LinkClassifyControllerTest` | `LinkClassifierTest`, `LinkClassifyTest` | Suit le déplacement de `classify()` | `plan.md` §Périmètre, §Stratégie de test |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Étape 1 : signature avec la Personal Team pour l'iPhone du porteur (critère de sortie 1, critère d'acceptation 1) | Reporté : `xcodebuild` refuse de créer un profil sans appareil branché | Dette n° 1 |
| Recette sur l'iPhone : Radar dans le menu Partager de Safari, YouTube et X (critère 3) | Reporté, faute d'appareil branché | Dette n° 1 |
| Recette au Simulateur : clé révoquée, texte avec lien, texte sans lien, envoi sans réseau (critères 2, 6, 7, 9) | Non joués. La logique serveur est couverte par `SharedLinkTest`, pas l'extraction côté iOS (`UTType.url` puis `plainText`) | Dette n° 1 |
| `make playwright` vert (critère de sortie 6) | Seuls `ClassifyTest`, `AddLinkTest` et `ExtensionTest` ont tourné. `RichCardTest` échoue sur la base de dev (dépendance aux données, antérieure à la story) | Dette n° 3 |
| 4 semaines d'usage par le porteur (critère 16) | Mesure postérieure à la livraison | Compter les ajouts du canal `ios` 4 semaines après l'installation sur l'iPhone |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| `src/Service/LinkLocks.php`, `config/packages/lock.yaml`, dépendance `symfony/lock` | Correctif de review (verrou par lien) | `plan.md` §Périmètre |
| `src/Exception/LinkUnclassifiedException.php` | Refus de relancer l'annonce d'un lien à classer | `plan.md` §Périmètre |
| `ios/Config/Base.xcconfig`, `ios/Shared/RadarConfig.swift`, Info.plist et entitlements dans `ios/Config/` | Réglages communs aux deux cibles, lecture de l'adresse et du groupe de trousseau | `plan.md` §Périmètre |
| Injection de `LinkRepository` par le constructeur de `PageController` | Mago : liste de paramètres trop longue (implémentation) | `plan.md` §Périmètre |
| Catégorie ajoutée aux liens de `PreviewTestKit`, `AdminLinkWebTestCase` et `LinkManagerReannounceTest` | La garde d'annonce ignore désormais un lien sans catégorie (implémentation) | `plan.md` §Périmètre |

## Dette technique identifiée

1. **Recette sur l'iPhone réel** — `ios/README.md` §Installer, en Release vers la production. Elle dira si un compte gratuit accepte `keychain-access-groups`, et couvrira les cas restants : YouTube, X, texte avec lien, texte sans lien, sans réseau, clé révoquée. Elle permettra aussi de voir si Radar disparaît du menu Partager après un premier envoi, comme au Simulateur. **Critique** au premier usage réel : si la signature refuse le groupe de trousseau, l'extension ne lit pas la clé. Origine : review §Hors review.
2. **`var/data/lock` inscriptible en production** — vérifier au déploiement que l'utilisateur du conteneur peut écrire dans ce dossier, sur le volume `data`. Le classement et la connexion en dépendent (verrous `sf._login_*`). Origine : review §Hors review.
3. **`RichCardTest::testLongRepositoryNameStaysClearOfTheTypeBadge`** — il dépend des données de la base de dev : il attend une carte GitHub en première page du fil, et les liens ajoutés par les E2E la repoussent. Il repasse au vert après `make db-reset`. Origine : review §Hors review, antérieur à la story.
4. **Feuille de partage plein écran** — l'extension s'affiche en feuille opaque plein écran, pas en petite carte. Le rendu est à juger sur l'appareil. Origine : review §Hors review.

## Leçons apprises

- **Une garde sur un état en mémoire ne protège pas des requêtes concurrentes sous SQLite** : `PESSIMISTIC_WRITE` y est sans effet, et un classement concurrent passe la garde. Une décision qui dépend d'un état partagé par le web et le worker (annonce, premier classement) se prend sous un verrou `symfony/lock` et après relecture de l'entité.
- **Le seuil `too-many-methods` de Mago dessine les services** : `LinkManager` ne pouvait pas accueillir `classify()`, ni `LinkRepository` un `refresh()`. Un plan qui ajoute une méthode à un service déjà chargé doit prévoir où elle ira.
- **La signature d'une app iOS avec un compte gratuit exige un appareil branché** : `xcodebuild` ne crée pas de profil sans lui. Le prototype de faisabilité (étape 1) ne se boucle qu'avec l'iPhone en main, pas au Simulateur.
