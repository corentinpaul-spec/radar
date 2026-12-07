# Plan technique — Aimer un lien, retrouver les plus appréciés et recevoir chaque lundi le top 5 de la semaine dans Google Chat

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/028-f-votes-liens/`
> **Amont** : `pitch.md`

## Approche retenue

Un vote est une ligne `LinkLike` (lien, membre, date), unique par couple (lien, membre). Le nombre de votes est dénormalisé dans une colonne indexée `Link::$likeCount`. Un service `LinkLiker` prend le verrou du lien (`LinkLocks`), applique l'état voulu (aimer / ne plus aimer), puis recalcule le compteur par `COUNT`. Il refuse le vote du posteur. Le tri « Plus appréciés » devient un `ORDER BY l.likeCount DESC, l.postedAt DESC, l.id DESC` dans `LinkRepository::findFiltered()`. Il est donc compatible avec la pagination existante (`OffsetPaginator`, `fetchJoinCollection`) et avec tous les filtres, qui ne changent pas. Le composant `LinkList` gagne un `LiveProp` de tri, mappé dans l'URL. Il fournit au template l'ensemble des liens que le membre a aimés sur la page, en une seule requête.

Le bouton « J'aime » est un formulaire POST + CSRF, sur le modèle du marquage skill. Il est enveloppé dans un `<turbo-frame>` par lien : la réponse ne remplace que le bouton, sans recharger le fil. Le top hebdo est un `RecurringMessage` cron `0 10 * * 1` (Europe/Paris) dans `App\Schedule`. Son handler délègue à un service `WeeklyTopSender`, qui fait trois choses :
- il calcule la semaine précédente en heure de Paris ;
- il réserve la semaine dans le journal `WeeklyTop` (`week_start` unique) ;
- il construit la carte Chat et la met en file par le `SendAnnouncement` existant.

Le réglage réutilise le routage. La nouvelle cible `AnnouncementTarget::WeeklyTop` est exclue de `routable()` : sa règle existe = top activé, et le channel de la règle = destination. La protection d'un channel utilisé (`findTargetsUsing`) s'applique alors sans code de plus.

### Mécanismes mobilisés

- **Entité Doctrine + contrainte d'unicité** (`link_like`) : garantit un vote par membre, même en cas de double soumission concurrente. Une violation d'unicité est traitée comme sans effet.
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
| `src/Repository/LinkLikeRepository.php` | `countFor(Link)`, `findOneFor(Link, User)`, `findLikedLinkIds(User, list<int>)`, `save`/`delete`. |
| `src/Entity/WeeklyTop.php` | Journal d'une semaine envoyée. |
| `src/Repository/WeeklyTopRepository.php` | `reserve(weekStart, sentAt, linkCount)` : insère la ligne et renvoie `false` sur violation d'unicité. |
| `src/Enum/Type/LinkSort.php` | Backed enum `recent` / `liked` (libellés « Plus récents » / « Plus appréciés »). |
| `src/Service/LinkLiker.php` | `like(Link, User, bool $liked)` : refuse le posteur, verrou du lien, insertion/suppression idempotente, recalcul du compteur. |
| `src/Exception/OwnLinkLikeException.php` | Un posteur tente d'aimer son propre lien. |
| `src/Service/WeeklyTopWindow.php` | Objet-valeur : début et fin de la semaine précédente (lundi 0 h → lundi 0 h, Europe/Paris), en UTC pour la requête. |
| `src/Service/WeeklyTopSender.php` | Règle active ? Liens du top, réservation de la semaine, mise en file de `SendAnnouncement`. |
| `src/Service/WeeklyTopCard.php` | Carte Google Chat du top : rang, titre, nombre de « j'aime », catégories, bouton « Voir dans Radar ». Aucun nom. Mêmes protections `safeText`/`safeUrl` que `LinkAnnouncementCard`. |
| `src/Message/SendWeeklyTop.php` | Message planifié, sans charge utile. |
| `src/MessageHandler/SendWeeklyTopHandler.php` | Délègue à `WeeklyTopSender`. |
| `src/Form/WeeklyTopType.php` | Choix « Désactivé » + liste des channels, channel par défaut présélectionné. |
| `templates/link/_like.html.twig` | `<turbo-frame id="link-like-{id}">` : bouton (formulaire POST + CSRF `link-like`) ou compteur seul pour le posteur. |
| `migrations/VersionXXXX.php` | Générée par `symfony console make:migration` : `link_like`, `weekly_top`, `link.like_count` + index. |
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
| `src/Repository/LinkRepository.php` | `findFiltered()` reçoit un `LinkSort` et choisit l'ordre. `remove()` supprime aussi les `LinkLike` du lien. Nouvelle méthode `findWeeklyTop(from, to, limit)` (`seeded = false`, `likeCount > 0`, `postedAt` dans la fenêtre, `likeCount DESC, postedAt ASC, id ASC`). |
| `src/Twig/Components/LinkList.php` | `LiveProp` `sort` (`UrlMapping(as: 'tri')`, `onUpdated: 'resetPage'`), passé à `findFiltered()`. Méthode `likedLinkIds()` (une requête pour la page courante, membre connecté). |
| `templates/components/LinkList.html.twig` | Sélecteur de tri « Plus récents / Plus appréciés » dans la barre de filtres. |
| `templates/link/_list_card.html.twig` | Passer `liked` (id dans `likedLinkIds`) à la carte. |
| `templates/link/_card.html.twig` | Inclure `link/_like.html.twig` dans la rangée des catégories et de skill, `liked ?? false` par défaut. |
| `src/Controller/LinkController.php` | Route `POST /liens/{id}/jaime` (`app_link_like`, CSRF `link-like`) : appelle `LinkLiker`, rend `_like.html.twig` si `Turbo-Frame`, sinon 303 vers le referer de même site. `show()` passe `liked` à la carte. |
| `src/Enum/Type/AnnouncementTarget.php` | Cas `WeeklyTop`, libellé « Top hebdo », exclu de `routable()`. |
| `src/Service/AnnouncementChannelManager.php` | `weeklyTopChannel(): ?AnnouncementChannel` et `setWeeklyTop(?AnnouncementChannel)` : crée, repointe ou supprime la règle `WeeklyTop`. Refus sans channel par défaut. |
| `src/Controller/AdminAnnouncementChannelController.php` | Route `POST /channels/top-hebdo` (`app_admin_channel_weekly_top`) et formulaire `WeeklyTopType` sur la page d'index. |
| `templates/admin_announcement_channel/index.html.twig` | Bloc « Top hebdo » (choix du channel ou « Désactivé », explication : lundi 10 h, 5 liens de la semaine précédente les plus aimés). |
| `src/Schedule.php` | Constante `WEEKLY_TOP_CRON = '0 10 * * 1'`, `RecurringMessage::cron(..., new SendWeeklyTop(), Europe/Paris)`. |
| `config/packages/messenger.yaml` | Rien à ajouter si `SendWeeklyTop` est traité depuis `scheduler_default`, comme `RunAiPass`. À vérifier par `MessageRoutingTest`. |
| `fixtures/AppFixtures.php` | Quelques votes sur des liens de la semaine précédente et sur des liens anciens, avec recalcul des compteurs. |
| `tests/ScheduleTest.php` | Cas « top hebdo le lundi à 10 h, heure de Paris ». |
| `tests/Service/AnnouncementChannelManagerTest.php` | Cas « channel du top non supprimable » et « `routing()` n'expose pas `WeeklyTop` ». |
| `tests/Service/LinkRemovalTest.php` | La suppression d'un lien supprime ses votes. |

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
| `src/Controller/LinkController.php` (`app_link_like`) | functional | Frame rendu avec le compteur à jour. 303 sans en-tête Turbo. CSRF invalide → refus. Posteur → 403. Anonyme → login. |
| `src/Twig/Components/LinkList.php` | functional | `?tri=liked` trie, `?tri=liked&type=…&q=…` combine. Sans `tri`, ordre chronologique. État « aimé » affiché pour le membre seulement. |
| `src/Controller/AdminAnnouncementChannelController.php` (top hebdo) | functional | Admin active (channel par défaut présélectionné), change de channel, désactive. Membre refusé. Sans channel par défaut, refus. Suppression du channel du top refusée avec « Top hebdo » dans le message. |
| `src/Schedule.php` | unit | Cron `0 10 * * 1` en Europe/Paris. |
| `src/Repository/LinkRepository.php` (`remove`) | functional | Votes supprimés avec le lien. |
| Parcours vote + tri | E2E | Clic sur `data-test="link-like"` : compteur incrémenté sans rechargement. Tri « Plus appréciés » : la carte aimée passe en tête. |

**Hors scope tests** :

- Envoi réel vers Google Chat : le transport est simulé en test (`MockHttpClient`), comme pour les annonces.
- Concurrence réelle de deux votes simultanés : couverte par la contrainte d'unicité et le verrou, non simulée (les tests de concurrence existants concernent l'IA).
- E2E du réglage top hebdo : couvert en fonctionnel, et le parcours E2E des channels existe déjà.

## Ordre d'exécution

1. [ ] **Modèle et migration**
   - Objectif : `LinkLike`, `WeeklyTop`, `Link::$likeCount`, cas `AnnouncementTarget::WeeklyTop`.
   - Fichiers : `src/Entity/LinkLike.php`, `src/Entity/WeeklyTop.php`, repositories, `src/Entity/Link.php`, `src/Enum/Type/AnnouncementTarget.php`, migration générée.
   - Vérification : `symfony console make:migration` puis `symfony console doctrine:schema:validate`. Migration relue (index, défaut 0).
   - Commitable seule : oui.

2. [ ] **Vote : service et suppression**
   - Objectif : `LinkLiker` (verrou, idempotence, refus du posteur, recalcul) et `LinkRepository::remove()` qui supprime les votes.
   - Fichiers : `src/Service/LinkLiker.php`, `src/Exception/OwnLinkLikeException.php`, `src/Repository/LinkRepository.php`, `tests/Service/LinkLikerTest.php`, `tests/Service/LinkRemovalTest.php`.
   - Vérification : `make phpunit` (tests ciblés verts).
   - Commitable seule : oui.

3. [ ] **Vote : bouton sur la carte**
   - Objectif : route `app_link_like`, partial `_like.html.twig` en Turbo Frame, état « aimé » dans le fil et sur la page du lien.
   - Fichiers : `src/Controller/LinkController.php`, `templates/link/_like.html.twig`, `templates/link/_card.html.twig`, `templates/link/_list_card.html.twig`, `src/Twig/Components/LinkList.php` (`likedLinkIds`), `tests/Controller/LinkLikeTest.php`.
   - Vérification : tests fonctionnels verts. Clic manuel sur `https://radar.wip` : seul le bouton change.
   - Commitable seule : oui.

4. [ ] **Tri « Plus appréciés »**
   - Objectif : `LinkSort`, `LiveProp` `tri`, ordre dans `findFiltered()`, sélecteur dans la barre de filtres.
   - Fichiers : `src/Enum/Type/LinkSort.php`, `src/Repository/LinkRepository.php`, `src/Twig/Components/LinkList.php`, `templates/components/LinkList.html.twig`, `tests/Controller/LinkSortTest.php`.
   - Vérification : tests fonctionnels verts. `?tri=liked` combiné à un filtre vérifié à la main.
   - Commitable seule : oui.

5. [ ] **Réglage du top hebdo**
   - Objectif : formulaire « Top hebdo » dans l'onglet Channels, règle `WeeklyTop`, protection du channel.
   - Fichiers : `src/Service/AnnouncementChannelManager.php`, `src/Form/WeeklyTopType.php`, `src/Controller/AdminAnnouncementChannelController.php`, `templates/admin_announcement_channel/index.html.twig`, `tests/Controller/WeeklyTopSettingTest.php`, `tests/Service/AnnouncementChannelManagerTest.php`.
   - Vérification : tests verts. Le formulaire de routage n'affiche pas « Top hebdo ».
   - Commitable seule : oui.

6. [ ] **Envoi planifié du top**
   - Objectif : fenêtre de semaine, sélection, journal, carte Chat, message planifié.
   - Fichiers : `src/Service/WeeklyTopWindow.php`, `src/Service/WeeklyTopSender.php`, `src/Service/WeeklyTopCard.php`, `src/Message/SendWeeklyTop.php`, `src/MessageHandler/SendWeeklyTopHandler.php`, `src/Schedule.php`, `src/Repository/LinkRepository.php` (`findWeeklyTop`), tests associés, `tests/ScheduleTest.php`.
   - Vérification : tests verts. `symfony console debug:scheduler` montre le cron du lundi 10 h.
   - Commitable seule : oui.

7. [ ] **Fixtures, E2E et QA finale**
   - Objectif : votes de démonstration, parcours E2E, QA complète.
   - Fichiers : `fixtures/AppFixtures.php`, `tests/E2E/LinkLikeTest.php`.
   - Vérification : `make db-reset`, `make quality` (Mago zéro finding), `make phpunit`, `make playwright`.
   - Commitable seule : oui.

## Critères de sortie

- [ ] `link_like` porte une contrainte d'unicité (`link_id`, `liked_by_id`) et `link.like_count` est indexé, `NOT NULL DEFAULT 0`.
- [ ] `weekly_top.week_start` est unique, et un second envoi pour la même semaine ne met rien en file.
- [ ] `LinkRepository::findFiltered()` trie par `likeCount` quand `tri=liked`, sans requête supplémentaire par carte (une seule requête « aimés » par page).
- [ ] La suppression d'un lien (unitaire ou multiple) supprime ses votes.
- [ ] `AnnouncementTarget::routable()` n'inclut pas `WeeklyTop`.
- [ ] Le planning contient le cron `0 10 * * 1` en Europe/Paris pour `SendWeeklyTop`.
- [ ] `symfony console doctrine:schema:validate` OK.
- [ ] `make phpunit` vert, sans nouvelle régression. `make playwright` vert sur le nouveau parcours.
- [ ] Mago à zéro finding, sans baseline (`make quality`).
- [ ] Sans règle `WeeklyTop`, aucun message n'est envoyé, et le fil sans paramètre `tri` garde l'ordre chronologique.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Compteur désynchronisé (FK SQLite inactives, suppression hors service) | faible | Recalcul par `COUNT` à chaque vote. Suppression explicite des votes dans `LinkRepository::remove()`, testée. |
| Double vote concurrent | faible | Verrou par lien + contrainte d'unicité. Violation attrapée comme sans effet. |
| Décalage de fenêtre autour des changements d'heure | moyenne | Fenêtre calculée en Europe/Paris puis convertie. Tests dédiés fin mars et fin octobre. |
| Top non envoyé si le worker est arrêté le lundi à 10 h | moyenne | `processOnlyLastMissedRun(true)` rattrape la dernière occurrence au redémarrage si l'état du scheduler subsiste. Sinon la semaine est perdue (acceptable, pas d'envoi en double grâce au journal). |
| Retour 303 au lieu du frame (bouton hors frame, en-tête absent) | faible | Test fonctionnel des deux réponses. E2E sur le fil. |
| HTML injecté dans la carte Chat par un titre externe | faible | Réutiliser `safeText` / `safeUrl` de `LinkAnnouncementCard`, test d'échappement. |
| Tri par `likeCount` instable entre pages à égalité | faible | Ordre total `likeCount DESC, postedAt DESC, id DESC`. |

## Questions ouvertes

_(aucune — toutes les branches du challenge technique ont été tranchées.)_
