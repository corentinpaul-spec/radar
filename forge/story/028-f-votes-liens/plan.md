# Plan technique — Aimer un lien, retrouver les plus appréciés et recevoir chaque lundi le top 5 de la semaine dans Google Chat

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/028-f-votes-liens/`
> **Amont** : `pitch.md`

## Approche retenue

Un vote est une ligne `LinkLike` (lien, membre, date), unique par couple (lien, membre). Le nombre de votes est dénormalisé dans une colonne indexée `Link::$likeCount`. Un service `LinkLiker` prend le verrou du lien (`LinkLocks`), applique l'état voulu (aimer / ne plus aimer), puis recalcule le compteur par `COUNT`. Il refuse le vote du posteur. Le tri « Plus appréciés » devient un `ORDER BY l.likeCount DESC, l.postedAt DESC, l.id DESC` dans `LinkRepository::findFiltered()`. Il est donc compatible avec la pagination existante (`OffsetPaginator`, `fetchJoinCollection`) et avec tous les filtres, qui ne changent pas. Le composant `LinkList` gagne un `LiveProp` de tri, mappé dans l'URL, et le tri voyage aussi dans `LinkFilter` (`sort`, `withSort()`), pour que les pastilles de filtre, les options de tri (`FeedSelection::current(?LinkSort)`) et la pagination le gardent. Il fournit au template l'ensemble des liens que le membre a aimés sur la page, en une seule requête.

Le bouton « J'aime » est un formulaire POST + CSRF, sur le modèle du marquage skill. Il est enveloppé dans un `<turbo-frame>` par lien : la réponse ne remplace que le bouton, sans recharger le fil. Le top hebdo est un `RecurringMessage` cron `0 10 * * 1` (Europe/Paris) dans `App\Schedule`. Son handler délègue à un service `WeeklyTopSender`, qui fait trois choses :
- il calcule la semaine précédente en heure de Paris ;
- il lit les liens du top (`WeeklyTopRepository::findTopLinks()`) et réserve la semaine dans le journal `WeeklyTop` (`week_start` unique, insertion DBAL) ;
- il construit la carte Chat et la met en file par le `SendAnnouncement` existant.

Le réglage réutilise le routage. La nouvelle cible `AnnouncementTarget::WeeklyTop` est exclue de `routable()` : sa règle existe = top activé, et le channel de la règle = destination. La protection d'un channel utilisé (`findTargetsUsing`) s'applique alors sans code de plus.

### Mécanismes mobilisés

- **Entité Doctrine + contrainte d'unicité** (`link_like`) : garantit un vote par membre, même en cas de double soumission concurrente. Une violation d'unicité est traitée comme sans effet.
- **Insertion DBAL dans `weekly_top`** : une violation d'unicité levée par l'ORM fermerait l'EntityManager du worker ; l'insertion passe par la connexion et `UniqueConstraintViolationException` vaut « semaine déjà envoyée ».
- **Compteur dénormalisé recalculé par `COUNT`** sous `LinkLocks::acquire()` : le verrou par lien existe déjà pour sérialiser classement, aperçu et annonce. Le recalcul (plutôt que `+1`) se corrige seul en cas d'écart.
- **`LiveProp` mappé dans l'URL** (`UrlMapping(as: 'tri')`) : même mécanisme que `categorie`, `type`, `famille`. Le tri se partage par lien et se cumule naturellement avec les filtres.
- **Turbo Frame** autour du bouton : Turbo est déjà en place (Symfony UX Turbo). Le contrôleur rend le fragment quand l'en-tête `Turbo-Frame` est présent, sinon il redirige en 303 vers le referer (même comportement que `markSkill`, sans JavaScript).
- **Symfony Scheduler** (`RecurringMessage::cron`, fuseau `Europe/Paris`) : même planning que le passage de l'IA, consommé par le worker `scheduler_default`.
- **`SendAnnouncement` + `AnnouncementChannelTransportFactory`** : envoi async vers un channel en base, réutilisé tel quel avec un autre `ChatMessage`.
- **`AnnouncementRule` / `AnnouncementTarget`** : stockage du réglage et protection contre la suppression d'un channel, déjà en place.
- **Journal `WeeklyTop` à semaine unique** : idempotence durable. L'état du scheduler vit dans `cache.app` (`var/cache`), qui est perdu à chaque build d'image par `deploy.sh`.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| `COUNT` à la volée sans compteur dénormalisé | `ORDER BY` sur un agrégat, fragile avec l'`OffsetPaginator` qui réécrit la requête en `DISTINCT id`, plus une agrégation par page pour afficher les compteurs. |
| Bouton en `LiveAction` dans `LinkList` | Rend tout le composant à nouveau, et le bouton n'existerait pas sur la page d'un lien ni sur la carte d'un doublon. |
| POST + redirection pleine page (copie de skill) | Le vote est fréquent : un rechargement complet fait sauter la position dans le fil. |
| Entité de paramètres dédiée au top hebdo | Il faudrait réécrire la protection d'un channel utilisé, déjà fournie par `findTargetsUsing`. |
| Idempotence par l'état du scheduler seul | Cet état est perdu à chaque déploiement : aucune garantie si le worker redémarre pendant l'envoi. |

## Modèle de données

### Nouvelle structure `LinkLike`

`src/Entity/LinkLike.php` — table `link_like` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | entier, auto | non | |
| `link` | ManyToOne (`Link`), colonne `link_id` | non | `onDelete: 'CASCADE'` déclaré, mais FK SQLite inactives : suppression explicite dans `LinkRepository::remove()` |
| `likedBy` | ManyToOne (`User`), colonne `liked_by_id` | non | `onDelete: 'CASCADE'` (les comptes sont désactivés, jamais supprimés) |
| `likedAt` | `datetime_immutable`, colonne `liked_at` | non | |

Contrainte `UNIQ_LINK_LIKE_LINK_USER` sur (`link`, `likedBy`) : elle sert aussi d'index pour « le membre a-t-il aimé ces liens ». Relation unidirectionnelle : `Link` ne porte pas de collection de votes.

### Modification de `Link`

`src/Entity/Link.php` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `likeCount` | entier, colonne `like_count` | non | `options: ['default' => 0]`, index `IDX_LINK_LIKE_COUNT` |

Méthode `recountLikes(int $count)` (pas de logique métier dans l'entité : la valeur vient du service). Aucun backfill : tous les liens existants partent à 0.

### Nouvelle structure `WeeklyTop`

`src/Entity/WeeklyTop.php` — table `weekly_top`, journal des tops envoyés :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | entier, auto | non | |
| `weekStart` | `date_immutable`, colonne `week_start` | non | unique `UNIQ_WEEKLY_TOP_WEEK` (lundi de la semaine couverte, heure de Paris) |
| `sentAt` | `datetime_immutable`, colonne `sent_at` | non | |
| `linkCount` | entier, colonne `link_count` | non | nombre de liens envoyés (1 à 5) |

Seules les semaines effectivement envoyées sont journalisées : une semaine sans vote ou un top désactivé n'écrit rien.

### Modification de `AnnouncementTarget`

`src/Enum/Type/AnnouncementTarget.php` : nouveau cas `WeeklyTop = 'weekly_top'` (libellé « Top hebdo »), exclu de `routable()`. Aucune migration : la colonne `target` est un `varchar(20)`.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Entity/LinkLike.php` | Vote d'un membre sur un lien. |
| `src/Repository/LinkLikeRepository.php` | `findLikedLinkIds(User, list<int>)` ; le vote lui-même passe par les méthodes Doctrine de base (`findOneBy`, `count`). |
| `src/Entity/WeeklyTop.php` | Journal d'une semaine envoyée. |
| `src/Repository/WeeklyTopRepository.php` | `findTopLinks(from, to, limit)` (`seeded = false`, `likeCount > 0`, `postedAt` dans la fenêtre, `likeCount DESC, postedAt ASC, id ASC`) et `reserve(weekStart, sentAt, linkCount)` : insertion DBAL, `false` sur violation d'unicité. |
| `src/Enum/Type/LinkSort.php` | Backed enum `recent` / `liked` (libellés « Plus récents » / « Plus appréciés »). |
| `src/Service/LinkLiker.php` | `like(Link, User)` (refuse le posteur) et `unlike(Link, User)` : verrou du lien, insertion/suppression idempotente, recalcul du compteur. |
| `src/Exception/OwnLinkLikeException.php` | Un posteur tente d'aimer son propre lien. |
| `src/Service/WeeklyTopWindow.php` | Objet-valeur : début et fin de la semaine précédente (lundi 0 h → lundi 0 h, Europe/Paris). Pas de conversion UTC : `php.ini` fixe `date.timezone = Europe/Paris`, les dates sont stockées à l'heure de Paris. |
| `src/Service/WeeklyTopSender.php` | Règle active ? Liens du top, réservation de la semaine, mise en file de `SendAnnouncement`. |
| `src/Service/WeeklyTopCard.php` | Carte Google Chat du top : rang, titre, nombre de « j'aime », catégories, bouton « Voir dans Radar ». Aucun nom. Même protection `safeText` que `LinkAnnouncementCard` (recopiée) ; l'URL est celle de Radar, générée en absolu. |
| `src/Message/SendWeeklyTop.php` | Message planifié, sans charge utile. |
| `src/MessageHandler/SendWeeklyTopHandler.php` | Délègue à `WeeklyTopSender`. |
| `src/Form/WeeklyTopType.php` | Choix « Désactivé » + liste des channels, réglage actuel présélectionné (« Désactivé » tant que le top est désactivé). |
| `src/Controller/LinkLikeController.php` | Route `POST /liens/{id}/jaime` (`app_link_like`, CSRF `link-like`) : appelle `LinkLiker::like()` ou `unlike()`, rend `_like.html.twig` si `Turbo-Frame`, sinon 303 vers le referer de même site. |
| `src/Controller/AdminWeeklyTopController.php` | Route `POST /channels/top-hebdo` (`app_admin_channel_weekly_top`, admin) : enregistre le réglage, refusé sans channel par défaut. |
| `templates/link/_like.html.twig` | `<turbo-frame id="link-like-{id}">` : bouton (formulaire POST + CSRF `link-like`) ou compteur seul pour le posteur. |
| `migrations/Version20261207134201.php` | Générée par `symfony console make:migration` : `link_like`, `weekly_top`, `link.like_count` + index. |
| `tests/Service/LinkLikerTest.php` | Aimer, retirer, double aimer sans effet, refus du posteur, compteur recalculé. |
| `tests/Service/WeeklyTopWindowTest.php` | Fenêtre calculée un lundi à 10 h, passage à l'heure d'été et à l'heure d'hiver. |
| `tests/Service/WeeklyTopSenderTest.php` | Sélection (seeded exclu, 0 vote exclu, hors semaine exclu, égalités par `postedAt` ASC, max 5), rien si vide, rien si désactivé, envoi unique sur une semaine déjà journalisée, channel de la règle. |
| `tests/Service/WeeklyTopCardTest.php` | Contenu de la carte, absence de nom de posteur, échappement du titre. |
| `tests/Controller/LinkLikeTest.php` | POST like/unlike, réponse frame vs redirection 303, CSRF invalide refusé, posteur refusé, accès anonyme refusé. |
| `tests/Controller/LinkSortTest.php` | Tri « Plus appréciés » seul et combiné à une recherche et aux filtres, tri par défaut inchangé. |
| `tests/Controller/WeeklyTopSettingTest.php` | Activation/désactivation par un admin, refus pour un membre, refus sans channel par défaut, refus de suppression du channel du top. |
| `tests/E2E/LinkLikeTest.php` | Clic « J'aime » dans le fil (compteur mis à jour sans rechargement), puis tri « Plus appréciés ». |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Entity/Link.php` | Ajouter `likeCount` (colonne, index, getter, `recountLikes()`). |
| `src/Repository/LinkRepository.php` | `findFiltered()` lit le tri dans `LinkFilter` et choisit l'ordre. `remove()` supprime aussi les `LinkLike` du lien. (La requête du top vit dans `WeeklyTopRepository` : `LinkRepository` est au plafond de méthodes Mago.) |
| `src/Twig/Components/LinkList.php` | `LiveProp` `sort` (`UrlMapping(as: 'tri')`, `null` = plus récents), passé à `LinkFilter`. Méthode `getLikedLinkIds()`, lue par `computed.likedLinkIds` (une requête par rendu, membre connecté). |
| `src/Search/LinkFilter.php`, `src/Search/FeedQuery.php`, `src/Search/FeedLink.php`, `src/Search/FeedSelection.php` | Le tri suit le filtre (`sort`, `withSort()`), se lit dans `?tri=` et s'écrit dans les liens des pastilles ; `current(?LinkSort)` construit les options de tri. |
| `src/Controller/PageController.php`, `src/Controller/CategoryController.php`, `templates/page/index.html.twig`, `templates/category/show.html.twig` | Passent le tri lu dans l'URL au composant `LinkList`. |
| `templates/components/LinkList.html.twig` | Sélecteur de tri « Plus récents / Plus appréciés » dans la barre de filtres. |
| `templates/link/_list_card.html.twig` | Passer `liked` (id dans `likedLinkIds`) à la carte. |
| `templates/link/_card.html.twig` | Inclure `link/_like.html.twig` dans le pied de carte, `liked ?? false` par défaut. Sur mobile, seul le « j'aime » reste visible dans le pied (`max-sm:[&>*:not(turbo-frame)]:hidden`). |
| `src/Controller/LinkController.php` | `show()` passe `liked` à la carte. |
| `src/Enum/Type/AnnouncementTarget.php` | Cas `WeeklyTop`, libellé « Top hebdo », exclu de `routable()`. |
| `src/Service/AnnouncementChannelManager.php` | `setWeeklyTop(?AnnouncementChannel)` : crée, repointe ou supprime la règle `WeeklyTop`, via `route()` devenu variadique sur les cibles. Le channel actuel se lit par `AnnouncementRuleRepository::findChannelFor()`. |
| `src/Exception/ChannelInUseException.php` | Message « sert encore à : … », qui vaut aussi pour le top hebdo. |
| `src/Controller/AdminAnnouncementChannelController.php` | Formulaire `WeeklyTopType` passé à la page d'index (la route d'enregistrement est dans `AdminWeeklyTopController`). |
| `templates/admin_announcement_channel/index.html.twig` | Bloc « Top hebdo » (choix du channel ou « Désactivé », explication : lundi 10 h, 5 liens de la semaine précédente les plus aimés). |
| `src/Schedule.php` | Constante `WEEKLY_TOP_CRON = '0 10 * * 1'`, `RecurringMessage::cron(..., new SendWeeklyTop(), Europe/Paris)`. |
| `config/packages/messenger.yaml` | Inchangé : `SendWeeklyTop` n'est pas routé, il est traité par le worker `scheduler_default`, comme `FetchSources`. `MessageRoutingTest` inchangé. |
| `fixtures/AppFixtures.php` | Un « j'aime » sur cinq liens (récents et anciens), jamais du posteur, compteurs mis à jour ; claude-code à 1 pour que `LinkLikeTest` le fasse passer en tête. |
| `tests/ScheduleTest.php` | Cas « top hebdo le lundi à 10 h, heure de Paris ». |
| `tests/Service/AnnouncementChannelManagerTest.php` | Cas « channel du top non supprimable » et « `routing()` n'expose pas `WeeklyTop` ». |
| `tests/Service/LinkRemovalTest.php` | La suppression d'un lien supprime ses votes. |
| `tests/Controller/AdminAnnouncementChannelControllerTest.php`, `tests/E2E/AdminAnnouncementChannelTest.php` | Nouveau message de refus de suppression d'un channel. |

## Hors scope

- **Exposition des votes par l'API extension, l'app iPhone ou le MCP** : non demandée (pitch).
- **Compteur dans l'annonce d'ajout Chat** : l'annonce ne change pas.
- **Recalcul périodique des compteurs** : le recalcul sous verrou à chaque vote suffit. Pas de commande de réparation.
- **Activation des clés étrangères SQLite** : dette connue de la story 026, non embarquée.
- **Cache HTTP / mise en cache du top** : volumes trop faibles (~50 membres).

## Impacts transverses

- **Cloisonnement des données** : non concerné, Radar est mono-organisation. Les compteurs sont globaux.
- **Déclinaisons / thèmes** : le partial `_like.html.twig` est inclus une seule fois dans `_card.html.twig`, partagé par toutes les variantes (vidéo, dépôt, post, visuel, repli, carte à classer `PendingLinkCard`, doublon, page du lien).
- **Traduction / i18n** : libellés en français en dur, comme le reste du projet (pas de domaine de traduction utilisé).
- **API / exposition externe** : aucune ressource API Platform ni outil MCP modifié. Le top part vers Google Chat par le webhook du channel.
- **Droits d'accès** : la route de vote est sous `access_control ^/` `ROLE_USER`. Le refus du posteur est une règle métier dans `LinkLiker` (exception → 403). Le réglage du top hérite de `#[IsGranted(AdminVoter::ADMIN)]` du contrôleur des channels.
- **Emails / notifications** : un `ChatMessage` hebdomadaire via `SendAnnouncement` (async). Aucun email.
- **Migration de données** : création de deux tables et d'une colonne `NOT NULL DEFAULT 0`. Aucune reprise.
- **Comportement par défaut** : tri `recent` = ordre actuel. Pas de règle `WeeklyTop`, donc aucun envoi.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Service/LinkLiker.php` | unit (base de test) | Aimer → compteur 1. Retirer → 0. Aimer deux fois → 1. Posteur → `OwnLinkLikeException`. Lien RSS et lien à classer aimables. |
| `src/Service/WeeklyTopWindow.php` | unit | Lundi 10 h → lundi précédent 0 h – lundi 0 h, Europe/Paris, y compris autour des changements d'heure (fin mars, fin octobre). |
| `src/Service/WeeklyTopSender.php` | unit (base de test, horloge simulée) | Max 5. 0 vote, seeded et hors fenêtre exclus. Égalités par ajout le plus ancien. Rien si vide ou désactivé. Semaine déjà journalisée → rien. `SendAnnouncement` vers le channel de la règle. |
| `src/Service/WeeklyTopCard.php` | unit | Rangs, titres échappés, compteurs, catégories, URL Radar absolue, aucun nom de posteur. |
| `src/Repository/LinkRepository.php` (`findFiltered` trié) | functional | Ordre `likeCount DESC, postedAt DESC`, pagination stable, cumul avec recherche et filtres. |
| `src/Controller/LinkLikeController.php` (`app_link_like`) | functional | Frame rendu avec le compteur à jour. 303 sans en-tête Turbo. CSRF invalide → refus. Posteur → 403. Anonyme → login. |
| `src/Twig/Components/LinkList.php` | functional | `?tri=liked` trie, `?tri=liked&type=…&q=…` combine. Sans `tri`, ordre chronologique. État « aimé » affiché pour le membre seulement. |
| `src/Controller/AdminWeeklyTopController.php` (top hebdo) | functional | Admin active (aucun channel présélectionné tant que le top est désactivé), change de channel, désactive. Membre refusé. Sans channel par défaut, refus. Suppression du channel du top refusée avec « Top hebdo » dans le message. |
| `src/Schedule.php` | unit | Cron `0 10 * * 1` en Europe/Paris. |
| `src/Repository/LinkRepository.php` (`remove`) | functional | Votes supprimés avec le lien. |
| Parcours vote + tri | E2E | Clic sur `data-test="link-like"` : compteur incrémenté sans rechargement. Tri « Plus appréciés » : la carte aimée passe en tête. |

**Hors scope tests** :

- Envoi réel vers Google Chat : le transport est simulé en test (`MockHttpClient`), comme pour les annonces.
- Concurrence réelle de deux votes simultanés : couverte par la contrainte d'unicité et le verrou, non simulée (les tests de concurrence existants concernent l'IA).
- E2E du réglage top hebdo : couvert en fonctionnel, et le parcours E2E des channels existe déjà.

## Ordre d'exécution

1. [x] **Modèle et migration**
   - Objectif : `LinkLike`, `WeeklyTop`, `Link::$likeCount`, cas `AnnouncementTarget::WeeklyTop`.
   - Fichiers : `src/Entity/LinkLike.php`, `src/Entity/WeeklyTop.php`, repositories, `src/Entity/Link.php`, `src/Enum/Type/AnnouncementTarget.php`, migration générée.
   - Vérification : `symfony console make:migration` puis `symfony console doctrine:schema:validate`. Migration relue (index, défaut 0).
   - Commitable seule : oui.

2. [x] **Vote : service et suppression**
   - Objectif : `LinkLiker` (verrou, idempotence, refus du posteur, recalcul) et `LinkRepository::remove()` qui supprime les votes.
   - Fichiers : `src/Service/LinkLiker.php`, `src/Exception/OwnLinkLikeException.php`, `src/Repository/LinkRepository.php`, `tests/Service/LinkLikerTest.php`, `tests/Service/LinkRemovalTest.php`.
   - Vérification : `make phpunit` (tests ciblés verts).
   - Commitable seule : oui.

3. [x] **Vote : bouton sur la carte**
   - Objectif : route `app_link_like`, partial `_like.html.twig` en Turbo Frame, état « aimé » dans le fil et sur la page du lien.
   - Fichiers : `src/Controller/LinkLikeController.php`, `src/Controller/LinkController.php`, `templates/link/_like.html.twig`, `templates/link/_card.html.twig`, `templates/link/_list_card.html.twig`, `src/Twig/Components/LinkList.php` (`likedLinkIds`), `tests/Controller/LinkLikeTest.php`.
   - Vérification : tests fonctionnels verts. Clic manuel sur `https://radar.wip` : seul le bouton change.
   - Commitable seule : oui.

4. [x] **Tri « Plus appréciés »**
   - Objectif : `LinkSort`, `LiveProp` `tri`, ordre dans `findFiltered()`, sélecteur dans la barre de filtres.
   - Fichiers : `src/Enum/Type/LinkSort.php`, `src/Repository/LinkRepository.php`, `src/Twig/Components/LinkList.php`, `templates/components/LinkList.html.twig`, `tests/Controller/LinkSortTest.php`.
   - Vérification : tests fonctionnels verts. `?tri=liked` combiné à un filtre vérifié à la main.
   - Commitable seule : oui.

5. [x] **Réglage du top hebdo**
   - Objectif : formulaire « Top hebdo » dans l'onglet Channels, règle `WeeklyTop`, protection du channel.
   - Fichiers : `src/Service/AnnouncementChannelManager.php`, `src/Form/WeeklyTopType.php`, `src/Controller/AdminWeeklyTopController.php`, `src/Controller/AdminAnnouncementChannelController.php`, `templates/admin_announcement_channel/index.html.twig`, `tests/Controller/WeeklyTopSettingTest.php`, `tests/Service/AnnouncementChannelManagerTest.php`.
   - Vérification : tests verts. Le formulaire de routage n'affiche pas « Top hebdo ».
   - Commitable seule : oui.

6. [x] **Envoi planifié du top**
   - Objectif : fenêtre de semaine, sélection, journal, carte Chat, message planifié.
   - Fichiers : `src/Service/WeeklyTopWindow.php`, `src/Service/WeeklyTopSender.php`, `src/Service/WeeklyTopCard.php`, `src/Message/SendWeeklyTop.php`, `src/MessageHandler/SendWeeklyTopHandler.php`, `src/Schedule.php`, `src/Repository/WeeklyTopRepository.php` (`findTopLinks`), tests associés, `tests/ScheduleTest.php`.
   - Vérification : tests verts. `symfony console debug:scheduler` montre le cron du lundi 10 h.
   - Commitable seule : oui.

7. [x] **Fixtures, E2E et QA finale**
   - Objectif : votes de démonstration, parcours E2E, QA complète.
   - Fichiers : `fixtures/AppFixtures.php`, `tests/E2E/LinkLikeTest.php`.
   - Vérification : `make db-reset`, `make quality` (Mago zéro finding), `make phpunit`, `make playwright`.
   - Commitable seule : oui.

## Critères de sortie

- [x] `link_like` porte une contrainte d'unicité (`link_id`, `liked_by_id`) et `link.like_count` est indexé, `NOT NULL DEFAULT 0`.
- [x] `weekly_top.week_start` est unique, et un second envoi pour la même semaine ne met rien en file.
- [x] `LinkRepository::findFiltered()` trie par `likeCount` quand `tri=liked`, sans requête supplémentaire par carte (une seule requête « aimés » par page).
- [x] La suppression d'un lien (unitaire ou multiple) supprime ses votes.
- [x] `AnnouncementTarget::routable()` n'inclut pas `WeeklyTop`.
- [x] Le planning contient le cron `0 10 * * 1` en Europe/Paris pour `SendWeeklyTop`.
- [x] `symfony console doctrine:schema:validate` OK.
- [x] `make phpunit` vert, sans nouvelle régression. `make playwright` vert sur le nouveau parcours.
- [x] Mago à zéro finding, sans baseline (`make quality`).
- [x] Sans règle `WeeklyTop`, aucun message n'est envoyé, et le fil sans paramètre `tri` garde l'ordre chronologique.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Compteur désynchronisé (FK SQLite inactives, suppression hors service) | faible | Recalcul par `COUNT` à chaque vote. Suppression explicite des votes dans `LinkRepository::remove()`, testée. |
| Double vote concurrent | faible | Verrou par lien + contrainte d'unicité. Violation attrapée comme sans effet. |
| Décalage de fenêtre autour des changements d'heure | moyenne | Fenêtre calculée en Europe/Paris. Tests dédiés fin mars et fin octobre. |
| Top non envoyé si le worker est arrêté le lundi à 10 h | moyenne | `processOnlyLastMissedRun(true)` rattrape la dernière occurrence au redémarrage si l'état du scheduler subsiste. Sinon la semaine est perdue (acceptable, pas d'envoi en double grâce au journal). |
| Retour 303 au lieu du frame (bouton hors frame, en-tête absent) | faible | Test fonctionnel des deux réponses. E2E sur le fil. |
| HTML injecté dans la carte Chat par un titre externe | faible | Même `safeText` que `LinkAnnouncementCard`, test d'échappement. |
| Tri par `likeCount` instable entre pages à égalité | faible | Ordre total `likeCount DESC, postedAt DESC, id DESC`. |

## Questions ouvertes

_(aucune — toutes les branches du challenge technique ont été tranchées.)_
