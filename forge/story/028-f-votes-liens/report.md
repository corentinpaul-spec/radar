# Report — Aimer un lien, retrouver les plus appréciés et recevoir chaque lundi le top 5 de la semaine dans Google Chat

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/028-f-votes-liens/`
> **Amont** : `pitch.md` · `plan.md`

## Synthèse

- **Écarts** : 15 — 15 réalignés dans `plan.md`/`pitch.md`, 0 laissé tel quel.
- **Critères** : 17 / 17 atteints, cochés dans `pitch.md` ; 10 / 10 critères de sortie cochés dans `plan.md`.
- **Non livré** : 1 (test « lien d'une source suivie aimable »).
- **Dette** : 5 items, dont 0 critique.

Le découpage a surtout bougé sous les seuils Mago (méthodes par classe, paramètre booléen, kan-defect) et pour garder l'EntityManager du worker ouvert. Une règle visible a changé : le réglage du top ne présélectionne plus le channel par défaut.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| `LinkLikeRepository` : `countFor`, `findOneFor`, `save`/`delete` | `findLikedLinkIds()` seul ; le vote passe par les méthodes Doctrine de base | non tracée | `plan.md` §Périmètre |
| `LinkLiker::like(Link, User, bool $liked)` | `like(Link, User)` et `unlike(Link, User)` | règle Mago `no-boolean-flag-parameter` | `plan.md` §Périmètre |
| Bouton dans la rangée des catégories et de skill | Bouton dans le pied de carte, seul élément du pied visible sur mobile | décision D1 de l'utilisateur à l'implémentation | `plan.md` §Périmètre |
| Route `app_link_like` dans `LinkController` | `LinkLikeController` dédié | non tracée | `plan.md` §Périmètre, §Stratégie de test, §Ordre d'exécution |
| Tri porté par une `LiveProp` seule | `LiveProp` `tri` + `LinkFilter::sort`, options construites par `FeedSelection::current(?LinkSort)` | les pastilles de filtre et la pagination gardent le tri (commentaire de `LinkFilter`) | `plan.md` §Approche retenue, §Périmètre |
| `likedLinkIds()` | `getLikedLinkIds()` lu par `computed.likedLinkIds` | une requête par rendu (commentaire de `LinkList`) | `plan.md` §Périmètre |
| `AnnouncementChannelManager::weeklyTopChannel()` | Absente ; `route()` variadique sur les cibles, channel lu par `AnnouncementRuleRepository::findChannelFor()` | non tracée | `plan.md` §Périmètre |
| Route du top dans `AdminAnnouncementChannelController` | `AdminWeeklyTopController` dédié | non tracée | `plan.md` §Périmètre, §Stratégie de test, §Ordre d'exécution |
| Channel par défaut présélectionné à l'activation du top | Aucun channel présélectionné tant que le top est désactivé | « vide » veut dire « désactivé », pas « suit le défaut » (`WeeklyTopType`, `AnnouncementTarget::routable()`) ; écart consigné par l'implem | `pitch.md` §Règles métier (R11), §Critères d'acceptation ; `plan.md` §Périmètre, §Stratégie de test |
| Message de `ChannelInUseException` inchangé | « Le channel « … » sert encore à : … » | décision D2 de l'utilisateur à l'implémentation | `plan.md` §Périmètre |
| Fenêtre convertie en UTC pour la requête | Pas de conversion | `php.ini` fixe `date.timezone = Europe/Paris`, les dates sont stockées à l'heure de Paris | `plan.md` §Périmètre, §Risques |
| `LinkRepository::findWeeklyTop()` | `WeeklyTopRepository::findTopLinks()` | `LinkRepository` au plafond de 10 méthodes Mago | `plan.md` §Approche retenue, §Périmètre, §Ordre d'exécution |
| `reserve()` sans précision | Insertion DBAL, `UniqueConstraintViolationException` → `false` | une violation levée par l'ORM fermerait l'EntityManager du worker | `plan.md` §Mécanismes mobilisés, §Périmètre |
| `safeText` / `safeUrl` de `LinkAnnouncementCard` | `safeText` recopié, pas de `safeUrl` (URL Radar générée en absolu) | non tracée | `plan.md` §Périmètre, §Risques |
| Votes de démo « semaine précédente et liens anciens » | Un « j'aime » sur cinq liens, en une seule boucle de paires (lien, membre) | deux boucles imbriquées dépassaient le seuil `kan-defect` (1,6) d'`AppFixtures` ; claude-code à 1 pour l'E2E | `plan.md` §Périmètre |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Cas « lien d'une source suivie aimable » dans `LinkLikerTest` | non tracée ; le test couvre les liens à classer et repris de l'historique, et `LinkLiker` ne refuse que le posteur | dette n°2 |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| Modifications de `FeedQuery`, `FeedLink`, `FeedSelection`, `PageController`, `CategoryController` et de leurs templates | le tri se lit dans `?tri=` et passe au composant | `plan.md` §Périmètre |
| `?tri=` inconnu → 404 (`LinkSortTest::testUnknownSortIsNotFound`) | non tracée | — |
| Message de refus mis à jour dans `AdminAnnouncementChannelControllerTest` et l'E2E des channels | conséquence du nouveau message de `ChannelInUseException` | `plan.md` §Périmètre |

## Dette technique identifiée

1. **Pas d'état « aimé » sur la carte dont l'aperçu est en construction** — `templates/components/PendingLinkCard.html.twig:4` — `PendingLinkCard` inclut `_card.html.twig` sans `liked` : le membre qui a aimé voit un cœur vide jusqu'à la fin de l'enrichissement, et un clic renvoie « aimer » (sans effet). Passer `liked` au composant.
2. **Test manquant : lien d'une source suivie aimable** — `tests/Service/LinkLikerTest.php` — ajouter le cas prévu par le plan.
3. **`E2ETestCase::tearDown` plante quand le test est sauté** — `tests/E2E/E2ETestCase.php:43` — préexistant, révélé ici : sans Node, `setUpPlaywright` saute le test et `tearDownPlaywright` accède à `$context` non initialisé. Garder le `tearDown` quand le contexte n'existe pas.
4. **`LinkLikeTest` (E2E) dépend de l'état de la base** — `tests/E2E/LinkLikeTest.php` — un run interrompu laisse claude-code aimé par admin, le run suivant échoue au premier `aria-pressed`. Recharger les fixtures, ou partir d'un état connu dans le test.
5. **E2E impossible avec l'image `radar-dev`** — l'image n'a pas Node : la suite E2E a tourné dans une image locale `radar-e2e` (Node 22 + dépendances Chromium), hors dépôt, sans worker d'enrichissement (3 erreurs `RichCardTest`). Décider si l'outillage E2E en conteneur doit entrer dans le dépôt.

## Leçons apprises

- **Les seuils Mago dessinent le découpage** : `LinkRepository` à 10 méthodes, `no-boolean-flag-parameter`, `kan-defect` des fixtures. Un plan qui ajoute des méthodes à un repository ou à un contrôleur déjà chargé doit prévoir la classe dédiée d'emblée.
- **Idempotence dans un worker : pas de violation d'unicité par l'ORM** : elle ferme l'EntityManager pour les messages suivants. Passer par la connexion DBAL et attraper `UniqueConstraintViolationException`.
- **Base de test polluée par des runs interrompus** : les tests de `findEligible(1000)` ont échoué quand plus de 1000 liens restaient en base de test. Recharger les fixtures `--env=test` avant de conclure à une régression.
- **Capture E2E et view transitions** : une capture prise juste après une navigation montre le fondu ; attendre la fin des animations finies (`getAnimations()` hors itérations infinies), pas leur absence totale.
