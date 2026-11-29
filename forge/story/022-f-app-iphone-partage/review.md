# Review — Partager un lien vers Radar en un geste depuis le menu Partager de l'iPhone, grâce à une app native

> **But** : juger le diff au regard de l'intention — dire si on commite, et ce qui bloque.
> **Registre** : technique
> **Story** : `forge/story/022-f-app-iphone-partage/`
> **Amont** : `plan.md` · `pitch.md`
> **Diff examiné** : working tree, 21 fichiers modifiés (+238/−29) + 15 nouveaux côté serveur et tests, + projet `ios/` (12 fichiers) ; corrections : `symfony/lock`, `LinkLocks`, 4 tests

## Synthèse

- **Bloquants restants** : 0 / 0
- **Importants restants** : 0 / 0
- **Mineurs restants** : 0 / 3
- **Statut** : **PRÊT À COMMITER**

`/forge:sync`, puis `/forge:commit`. La recette sur l'iPhone réel (« Hors review ») peut se faire avant ou après le commit.

## Bloquants

_(aucun)_

## Importants

_(aucun)_

## Mineurs

- [x] **[ROBUSTESSE] Deux classements simultanés du même lien passent tous deux la garde** — `src/Service/LinkClassifier.php:28`, `src/Service/LinkManager.php:91-115` — `isUnclassified()` est lu sur l'entité chargée par chaque requête : deux POST `/liens/{id}/classer` concurrents voient chacun un lien sans catégorie. Chacun contrôle la limite de trois sur son propre état en mémoire. Résultat possible : l'union des catégories, au-delà de trois, et deux annonces dans Chat. Le plan (§Risques) annonçait que `classify()` « relit le lien », ce qui ne suffit pas sans verrou. Probabilité faible : un seul utilisateur de l'app, et classement manuel. Action : relire le lien dans une transaction avec verrou (`LockMode::PESSIMISTIC_WRITE` est sans effet sous SQLite), ou poser la première catégorie par un `UPDATE` conditionnel, ou accepter le risque en le notant au plan. Corrigé : `symfony/lock` ajouté, verrou flock par lien (`App\Service\LinkLocks`) dans `var/data/lock`, volume partagé par les conteneurs web et worker en production. `LinkClassifier::classify()` et `::complete()` relisent le lien sous le verrou, et le formulaire d'ajout comme l'extension complètent un doublon par `LinkClassifier`. Test : `LinkClassifierTest::testLinkClassifiedByAnotherMemberMeanwhileIsRefusedWithoutSecondAnnouncement`.
- [x] **[ROBUSTESSE] Un classement pendant la fin de l'aperçu peut laisser le lien jamais annoncé** — `src/Service/LinkManager.php:110`, `src/MessageHandler/FetchLinkPreviewHandler.php:34` — le worker décide de ne pas annoncer (pas encore de catégorie) puis écrit l'aperçu « prêt ». Entre-temps, la requête web a lu l'aperçu « en attente » et laisse l'annonce au worker. La fenêtre est de quelques millisecondes après l'enrichissement HTTP. Le rattrapage existe : relance manuelle par un admin, autorisée dès que le lien est classé. Action : accepter, ou faire relire `announcedAt` et les catégories par le handler après son flush. Corrigé : le handler enregistre l'aperçu, relit le lien puis décide de l'annonce sous le même verrou ; le premier des deux qui passe voit l'état de l'autre. Test : `FetchLinkPreviewHandlerTest::testLinkClassifiedDuringEnrichmentIsAnnouncedOnceThePreviewIsSaved`.
- [x] **[TEST] Deux branches sans test fonctionnel** — `templates/admin_link/show.html.twig:21`, `src/Twig/Components/LinkForm.php` (complément d'un doublon) — le message « Lien à classer : il sera annoncé à son premier classement » de la modale admin, et le complément d'un doublon encore à classer depuis le formulaire d'ajout (qui doit annoncer), ne sont couverts qu'au niveau unitaire (`LinkClassifierTest`). Action : un cas dans `AdminLinkReannounceTest`, et un autre dans `LinkDuplicateTest` (avec `assertNotificationCount(1)`). Corrigé : `AdminLinkReannounceTest::testUnclassifiedLinkWaitsForItsFirstClassificationInsteadOfAReannouncement` et `LinkFormDuplicateTest::testCompletingAnUnclassifiedDuplicateClassifiesAndAnnouncesIt`.

## Points positifs

- **« À classer » sans état stocké** : `isUnclassified()` se déduit de la relation. Pas de migration, `doctrine:schema:validate` reste vert, et l'état ne peut pas diverger des catégories réelles. La base de dev ne contient aucun lien sans catégorie en dehors de la recette, donc aucun lien ancien ne bascule par erreur.
- **Une seule garde pour l'annonce** : `LinkAnnouncer::announce()` suffit à différer l'annonce sur tous les chemins (aperçu, classement, complément de doublon). `announcedAt` évite le doublon dans le cas séquentiel, et le test « classé pendant l'aperçu » le verrouille.
- **Exception limitée au partage iPhone** : `LinkSubmission` garde son `Assert\Count(min: 1)`. Les tests existants de l'extension, du formulaire et du partage Android passent sans modification de leurs attentes.
- **Logique côté serveur, app iOS mince** : extraction du lien, doublon, adresse refusée et clé invalide sont décidés par Radar et couverts par `SharedLinkTest` (6 cas). L'app ne fait que relayer les messages, ce qui rend l'absence de tests XCTest acceptable.
- **Recette Simulateur faite** : clé collée et validée, partage depuis Safari, « Envoyé à Radar », lien « À classer » dans le fil, doublon refusé. Le partage de la clé entre l'app et l'extension par le trousseau commun fonctionne.

## Hors review (à vérifier en environnement réel)

- **Signature avec la Personal Team sur l'iPhone réel** : c'est elle qui dira si un compte gratuit accepte le groupe de trousseau partagé (`keychain-access-groups`). `xcodebuild` refuse de générer un profil sans appareil branché. Méthode : `ios/README.md` §Installer, en configuration Release vers la production.
- **Cas non joués en recette** : partage d'un texte contenant un lien (YouTube, X), texte sans lien, envoi sans réseau. La logique serveur est couverte par les tests d'API, mais l'extraction côté iOS (`UTType.url` puis `plainText`) ne l'est pas.
- **Disparition de Radar du menu Partager après un premier envoi** (Simulateur) : Radar et Rappels ont disparu de la rangée et de « Plus », puis sont revenus à la relance de Safari. Probable raté du Simulateur, à observer sur l'iPhone.
- **Feuille de partage plein écran** : l'extension s'affiche en feuille opaque plein écran, et non en petite carte. Le résultat est conforme au pitch (message, puis fermeture), le rendu est à juger sur l'appareil.
- **`RichCardTest::testLongRepositoryNameStaysClearOfTheTypeBadge`** échoue sur la base de dev : il attend une carte GitHub en première page du fil, que les liens ajoutés par les E2E repoussent. Dépendance aux données préexistante, verte après `make db-reset`.
- **`forge/stack.md`** : la section client iOS (Swift, SwiftUI, Share Extension, Personal Team) et `symfony/lock` (store flock dans `var/data/lock`) restent à ajouter, au moment de `/forge:sync`.
- **Effet de bord de `symfony/lock`** : le framework s'en sert aussi pour le limiteur de connexion (verrous `sf._login_*` dans `var/data/lock`). C'est sans conséquence fonctionnelle, mais à vérifier en production : le dossier doit être inscriptible par l'utilisateur du conteneur sur le volume `data`.
