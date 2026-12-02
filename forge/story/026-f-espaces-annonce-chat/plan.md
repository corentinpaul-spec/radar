# Plan technique — Annoncer chaque lien dans le bon channel Google Chat

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/026-f-espaces-annonce-chat/`
> **Amont** : `pitch.md`

## Approche retenue

Les channels Google Chat et le routage quittent la configuration du serveur pour la base. Deux entités portent la configuration :
- **`AnnouncementChannel`** : un nom unique et l'URL de webhook collée par l'admin.
- **`AnnouncementRule`** : une cible unique (le channel par défaut `general`, les flux RSS, ou l'un des cinq types de source) liée à un channel.

La règle `general` **est** le channel par défaut. `AnnouncementChannelManager` la pose automatiquement à la déclaration du premier channel. Elle ne se change plus ensuite : le routage ne règle que les cibles « réglables » (`AnnouncementTarget::routable()`). Le channel par défaut ne se supprime pas.

`AnnouncementRouter` résout le channel d'un lien :
- un lien de source suivie prend la règle `rss` ;
- un autre lien prend la règle de son type ;
- à défaut, la règle `general` ;
- `null` tant qu'aucun channel par défaut n'est déclaré.

`LinkAnnouncer` garde ses gardes (lien repris, déjà annoncé, à classer). Il demande le channel au routeur, et ne fait rien ni ne marque rien s'il n'y en a pas. Sinon, il met en file `SendAnnouncement`, qui porte l'id du channel et la carte (`ChatMessage` construit par `LinkAnnouncementCard`), puis marque le lien annoncé. Une relance sans channel lève `NoAnnouncementChannelException`.

Les transports du Notifier sont figés à la compilation du conteneur. Le handler du message recharge donc le channel et construit son transport Google Chat **à la volée**. Il passe par l'objet-valeur `GoogleChatWebhook` (lecture de l'URL et production du DSN `googlechat://KEY:TOKEN@default/SPACE`), puis par la fabrique de transports du Notifier, qui fournit le dispatcher d'événements et le client HTTP. L'envoi reste asynchrone, avec les 3 tentatives et la file `failed`. Le bouton « Tester » emprunte la même fabrique en **synchrone**.

`GOOGLE_CHAT_DSN` et le transport `googlechat` de `notifier.yaml` disparaissent. **Aucune reprise** de l'ancienne configuration n'est faite : après le déploiement, un admin déclare le channel par défaut dans l'interface.

L'administration suit le modèle de `SourceController`. Un onglet et une entrée de menu « Channels » (`/channels`), réservés aux admins, regroupent :
- un encart d'aide ;
- la liste des channels (Tester, Modifier, et Supprimer sauf pour le défaut) ;
- le formulaire d'ajout, qui sert de déclaration du défaut tant qu'il manque ;
- le formulaire de routage à six listes (flux RSS et cinq types), dont l'option vide vaut « Channel par défaut ».

La modification d'un channel se fait sur une page dédiée.

### Mécanismes mobilisés

- **Entités Doctrine + `make:migration`** : deux tables, avec une unicité sur `announcement_channel.name` et sur `announcement_rule.target`. La clé étrangère `announcement_rule.channel_id` est déclarée en `ON DELETE RESTRICT`, mais les clés étrangères SQLite ne sont pas activées dans le projet : le refus de suppression repose sur le service.
- **Backed string enum `AnnouncementTarget`** dans `src/Enum/Type/` : `general`, `rss`, puis une valeur par `SourceType`, et `routable()` pour toutes sauf `general`.
- **Messenger** : `SendAnnouncement`, routé `async`.
- **Fabrique de transports du Notifier** (`chatter.transport_factory`, `Transport::fromString()`, injectée par `#[Autowire(service: ...)]`). Elle reste disponible quand `chatter_transports` est vide, et le transport obtenu émet `MessageEvent`, si bien que `assertNotificationCount` / `getNotifierMessage` fonctionnent toujours en test.
- **`AdminVoter::ADMIN`** via `#[IsGranted]`, et `#[IsCsrfTokenValid]` sur les POST de test et de suppression (les formulaires portent leur propre jeton CSRF).
- **Formulaires sur DTO** (`AnnouncementChannelSubmission`, option `creation` qui pilote les groupes de validation) et formulaire de routage sur un tableau cible → channel (option `default_channel` pour le libellé de l'option vide).
- **Google Chat simulé en test, sur le seul transport** : en `when@test`, `notifier.transport_factory.google-chat` est redéfinie avec un `MockHttpClient` (`ChatMockResponseFactory`). Le client HTTP par défaut n'est pas simulé, car les icônes Iconify à la demande en dépendent.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Défauts et types portés par des champs de l'entity (`isDefault`, `isRssDefault`, liste JSON de types) | L'unicité d'une cible entre plusieurs channels devrait être garantie à la main ; la table de règles l'obtient de la base. |
| Envoi synchrone là où l'annonce est décidée | Un classement depuis le web attendrait Google Chat et afficherait son erreur au membre, sans nouvelle tentative. |
| Garder les transports en configuration (un DSN par channel dans `.env`) | Contredit le pitch : tout se configure dans l'interface, sans variable d'environnement. |
| URL de webhook chiffrée en base | Il faudrait gérer une clé, et la rotation d'`APP_SECRET` forcerait à ressaisir les adresses. |
| Reprendre `GOOGLE_CHAT_DSN` par une migration de données au déploiement | Implémentée puis retirée à la demande : aucune adresse ne doit être lue dans la configuration serveur, le défaut se déclare dans l'interface. |
| Simuler le client HTTP par défaut en test (`mock_response_factory`) | Casse le chargement à la demande des icônes Iconify sur un cache vide. |
| Un défaut général et un défaut RSS réglables, « Aucun » possible | Remplacé à la demande par un channel par défaut unique et permanent, référent de toutes les annonces. |
| Abstraction multi-messageries (interface de fournisseur, colonne `type`) | Slack, Teams et Discord sont hors scope du pitch. |

## Modèle de données

### Nouvelle structure `AnnouncementChannel`

`src/Entity/AnnouncementChannel.php` (table `announcement_channel`) :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | int, auto | non | |
| `name` | string(100) | non | unique (`UNIQ_ANNOUNCEMENT_CHANNEL_NAME`), non vide après `trim` |
| `webhookUrl` (`webhook_url`) | string(2048) | non | URL `https://chat.googleapis.com/v1/spaces/{space}/messages?key=…&token=…`, validée par `GoogleChatWebhook::fromUrl()` |
| `createdAt` (`created_at`) | datetime_immutable | non | |

Le channel expose `getGoogleSpace()` (`spaces/AAQA…`) pour l'affichage. L'URL complète n'est jamais rendue dans une page.

### Nouvelle structure `AnnouncementRule`

`src/Entity/AnnouncementRule.php` (table `announcement_rule`) :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | int, auto | non | |
| `target` | enum `AnnouncementTarget` (string) | non | unique (`UNIQ_ANNOUNCEMENT_RULE_TARGET`) |
| `channel` (`channel_id`) | ManyToOne (`AnnouncementChannel`), unidirectionnelle | non | `ON DELETE RESTRICT` déclaré (non appliqué par SQLite) ; index |

La règle `general` désigne le channel par défaut. Une seule organisation, donc aucun cloisonnement.

### `AnnouncementTarget`

`src/Enum/Type/AnnouncementTarget.php` : `General = 'general'` (« Channel par défaut »), `Rss = 'rss'` (« Flux RSS »), puis `GitHub`, `YouTube`, `X`, `Image`, `Article` avec les valeurs et libellés de `SourceType`. `fromSourceType()` et `routable()`.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Enum/Type/AnnouncementTarget.php` | Cibles de routage : channel par défaut, flux RSS, cinq types de source. |
| `src/Entity/AnnouncementChannel.php` | Channel : nom unique, URL de webhook, espace Google affichable. |
| `src/Entity/AnnouncementRule.php` | Règle de routage : une cible unique liée à un channel. |
| `src/Repository/AnnouncementChannelRepository.php` | Liste par nom, recherche par nom, sauvegarde, suppression. |
| `src/Repository/AnnouncementRuleRepository.php` | Channel d'une cible, règles indexées par cible, cibles qui mènent à un channel, écriture. |
| `src/Service/GoogleChatWebhook.php` | Objet-valeur : lecture et validation de l'URL Google Chat, URL normalisée, DSN `googlechat://`. |
| `src/Service/AnnouncementRouter.php` | Résout le channel d'un lien : RSS ou type, sinon défaut, sinon aucun. |
| `src/Service/AnnouncementChannelTransportFactory.php` | Construit le transport d'un channel via la fabrique du Notifier. |
| `src/Service/AnnouncementChannelManager.php` | Déclare (le premier devient le défaut), modifie, supprime (refus pour le défaut ou un channel routé), teste, règle le routage. |
| `src/Message/SendAnnouncement.php` | Message async : id du channel + `ChatMessage`. |
| `src/MessageHandler/SendAnnouncementHandler.php` | Recharge le channel (abandon journalisé s'il a disparu), construit le transport, envoie. |
| `src/Exception/InvalidWebhookUrlException.php` | Adresse qui n'est pas un webhook Google Chat. |
| `src/Exception/DuplicateChannelNameException.php` | Nom déjà porté par un channel. |
| `src/Exception/ChannelInUseException.php` | Suppression refusée, avec les cibles qui mènent au channel. |
| `src/Exception/DefaultChannelRemovalException.php` | Suppression du channel par défaut refusée. |
| `src/Exception/ChannelTestFailedException.php` | Échec du test, avec la cause renvoyée par Google ou le réseau. |
| `src/Exception/NoAnnouncementChannelException.php` | Relance impossible : aucun channel par défaut. |
| `src/Form/Model/AnnouncementChannelSubmission.php` | DTO d'ajout et de modification (nom `NotBlank` normalisé, URL obligatoire à la création seulement). |
| `src/Form/AnnouncementChannelType.php` | Formulaire d'un channel (option `creation`). |
| `src/Form/AnnouncementRoutingType.php` | Six listes (flux RSS, cinq types), option vide « Channel par défaut (nom) ». |
| `src/Controller/AdminAnnouncementChannelController.php` | `/channels` (liste, ajout ou déclaration du défaut), `/channels/routage`, `/channels/{id}/modifier`, `/channels/{id}/tester`, `/channels/{id}/supprimer`. |
| `templates/admin_announcement_channel/index.html.twig` | Onglet « Channels » : encart d'aide, liste (badge « par défaut »), ajout ou déclaration, routage. |
| `templates/admin_announcement_channel/edit.html.twig` | Modification d'un channel. |
| `migrations/Version20261202071106.php` | Tables `announcement_channel` et `announcement_rule`, générées par `make:migration`. |
| `tests/Http/ChatMockResponseFactory.php` | Google Chat simulé : 200, erreur pour le jeton `invalide`, espaces Google atteints enregistrés. |
| `tests/Service/AnnouncementDoubles.php` | Doublures partagées : routeur vers un channel ou aucun, bus qui livre la carte. |
| `tests/Service/AnnouncementRouterTest.php` | Résolution du routage. |
| `tests/Service/GoogleChatWebhookTest.php` | Lecture de l'URL, DSN, adresses refusées. |
| `tests/Service/AnnouncementChannelManagerTest.php` | Premier channel devenu défaut, défaut non supprimable, routage qui ne touche pas au défaut. |
| `tests/Service/LinkAnnouncerWithoutChannelTest.php` | Sans channel : pas d'annonce, relance refusée. |
| `tests/MessageHandler/SendAnnouncementHandlerTest.php` | Envoi vers le channel, abandon s'il a disparu. |
| `tests/Controller/AnnouncementChannelWebTestCase.php` | Base des tests fonctionnels : création de channel, routage restauré en `tearDown`, état sans défaut, espaces atteints. |
| `tests/Controller/AdminAnnouncementChannelControllerTest.php` | Droits, ajout et modification sans réafficher l'adresse, nom en double ou vide, adresse étrangère, Tester, refus de suppression d'un channel routé, routage. |
| `tests/Controller/AdminAnnouncementChannelDefaultTest.php` | Défaut modifiable sans suppression ; page sans défaut. |
| `tests/Controller/AnnouncementRoutingTest.php` | Lien membre vers le channel de son type ou le défaut, article de flux vers le channel RSS ou le défaut. |
| `tests/E2E/AdminAnnouncementChannelTest.php` | Un admin déclare le défaut au besoin, ajoute un channel, le route sur YouTube, ne peut pas le supprimer tant qu'il sert, puis le supprime. |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Service/LinkAnnouncer.php` | `ChatterInterface` remplacé par `AnnouncementRouter` + `MessageBusInterface` ; sans channel, `announce()` ne fait rien et `reannounce()` lève `NoAnnouncementChannelException`. |
| `src/Service/LinkManager.php` | `@throws NoAnnouncementChannelException` sur `reannounce()`. |
| `src/Controller/AdminLinkController.php` | `NoAnnouncementChannelException` transformée en message flash d'erreur à la relance. |
| `templates/admin/_tabs.html.twig` | Onglet « Channels » pour les admins, après « Sources ». |
| `templates/base.html.twig` | Entrée « Channels » (`nav-channels`) dans le menu d'administration. |
| `config/packages/messenger.yaml` | `App\Message\SendAnnouncement` routé `async` ; route orpheline de `ChatMessage` retirée. |
| `config/packages/notifier.yaml` | Transport `googlechat` retiré. |
| `config/services.yaml` | `when@test` : `ChatMockResponseFactory`, `app.chat_http_client` et `notifier.transport_factory.google-chat` redéfinie sur ce client. |
| `.env` | `GOOGLE_CHAT_DSN` retiré. |
| `environments/prod/.env.example` | `GOOGLE_CHAT_DSN` retiré, renvoi vers l'onglet « Channels ». |
| `fixtures/AppFixtures.php` | Channel par défaut « Google Chat » (adresse factice), en dev comme en test. |
| `README.md` | Section « Annonces Google Chat » réécrite : configuration dans l'onglet « Channels ». |
| `tests/Service/LinkAnnouncerTest.php`, `tests/MessageHandler/FetchLinkPreviewHandlerTest.php`, `tests/Service/LinkManager*Test.php`, `tests/Service/LinkClassifierTest.php` | `LinkAnnouncer` construit avec les doublures `AnnouncementDoubles`. |
| `tests/Controller/LinkAnnouncementTest.php` | `assertQueuedNotificationCount` retiré (la carte ne passe plus en file comme `ChatMessage`). |
| `tests/Controller/AdminTabsTest.php`, `tests/Controller/AdminLinkAccessTest.php`, `tests/Controller/SourceControllerTest.php` | Onglet et entrée de menu « Channels » comptés. |

## Hors scope

- **Chiffrement de l'URL de webhook en base** : écarté (voir Alternatives).
- **Abstraction multi-messageries** : Slack, Teams et Discord sont hors scope du pitch.
- **Reprise automatique de l'ancienne configuration serveur** : abandonnée, le défaut se déclare dans l'interface.
- **Activation des clés étrangères SQLite** : touche toutes les tables et les migrations, laissée en dette.
- **Historique du channel d'annonce par lien** et **réannonce quand le routage change** : hors scope du pitch.
- **Exposition des channels par MCP ou API** : non demandée. L'URL ne sort par aucun outil.

## Impacts transverses

- **Cloisonnement des données** : non concerné, mono-organisation.
- **Déclinaisons / thèmes** : non. Les pages reprennent les classes du design system Radar.
- **Traduction / i18n** : libellés français en dur, comme le reste de l'application.
- **API / exposition externe** : aucune nouvelle exposition.
- **Droits d'accès** : `#[IsGranted(AdminVoter::ADMIN)]` sur le contrôleur, `#[IsCsrfTokenValid]` sur tester et supprimer.
- **Emails / notifications** : l'envoi du `ChatMessage` passe du `Chatter` à un transport construit par channel ; la carte est inchangée.
- **Migration de données** : création de deux tables, sans reprise de données.
- **Comportement par défaut** : après le déploiement, aucune annonce ne part tant qu'un admin n'a pas déclaré le channel par défaut.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Service/AnnouncementRouter.php` | unit | Lien membre → channel de son type, sinon défaut ; article de flux → channel RSS quel que soit son type, sinon défaut (pas le channel de son type) ; aucune règle → `null`. |
| `src/Service/GoogleChatWebhook.php` | unit | URL → DSN, jeton encodé ; autres hôtes, `http`, clé ou jeton manquant, autre chemin refusés. |
| `src/Service/AnnouncementChannelManager.php` | unit | Premier channel → règle `general` ; suivants sans effet sur le défaut ; défaut non supprimable ; `route()` ne touche jamais `general`. |
| `src/Service/LinkAnnouncer.php` | unit | Gardes existantes ; sans channel, rien d'envoyé et lien non marqué ; relance sans channel refusée. |
| `src/MessageHandler/SendAnnouncementHandler.php` | unit | Envoi par le transport du channel ; channel disparu → aucun envoi. |
| `src/Controller/AdminAnnouncementChannelController.php` | functional | Membre non admin refusé ; ajout, modification (URL vide conservée), URL jamais rendue ; nom en double ou vide refusé ; adresse étrangère refusée ; Tester en succès et en échec ; channel routé non supprimable ; routage sans ligne « défaut » ; défaut sans bouton Supprimer ; page sans défaut limitée à la déclaration, routage refusé ; encart d'aide présent. |
| Annonce routée (`AnnouncementRoutingTest`) | functional | Lien membre vers le channel de son type ou le défaut ; article de flux vers le défaut malgré une règle de type, vers le channel RSS s'il existe. |
| Tests d'annonce existants (15 fichiers) | functional | Restent verts avec le channel par défaut des fixtures. |
| `tests/E2E/AdminAnnouncementChannelTest.php` | E2E | Déclaration du défaut si absent, ajout d'un channel, routage YouTube, refus puis suppression. Sélecteurs `data-test`. |

**Hors scope tests** :

- Pas de test d'envoi réel vers Google Chat : le transport est simulé. Le bouton Tester en prod sert de vérification réelle.
- Le scénario E2E n'utilise pas « Tester » : en dev, Google Chat n'est pas simulé.

## Ordre d'exécution

1. [x] **Modèle + migration de schéma**
   - Objectif : `AnnouncementTarget`, `AnnouncementChannel`, `AnnouncementRule` et leurs repositories ; tables créées.
   - Fichiers : enum, deux entités, deux repositories, `migrations/Version20261202071106.php` générée par `make:migration`.
   - Vérification : `make db-validate` ; migration appliquée puis annulée sans erreur.
   - Commitable seule : oui.

2. [x] **Routage + transport par channel + envoi async**
   - Objectif : `GoogleChatWebhook`, `AnnouncementRouter`, `AnnouncementChannelTransportFactory`, `SendAnnouncement` et son handler ; `LinkAnnouncer` branché dessus. `GOOGLE_CHAT_DSN` retiré. Google Chat simulé sur le seul transport en test, channel par défaut dans `AppFixtures`. Tests unitaires d'annonce adaptés.
   - Vérification : `make phpunit` vert, y compris les 15 fichiers qui vérifient une annonce.
   - Commitable seule : non (sans l'étape 3, aucune annonce ne part).

3. [x] **Administration des channels**
   - Objectif : `AnnouncementChannelManager` (défaut posé au premier channel, non supprimable), exceptions, DTO, formulaires, contrôleur, templates avec encart d'aide, onglet et menu « Channels ».
   - Vérification : parcours manuel sur `https://radar.wip/channels`.
   - Commitable seule : oui (après l'étape 2).

4. [x] **Tests fonctionnels + E2E**
   - Objectif : `AdminAnnouncementChannelControllerTest`, `AdminAnnouncementChannelDefaultTest`, `AnnouncementRoutingTest`, `AnnouncementChannelManagerTest`, `AdminAnnouncementChannelTest` (E2E).
   - Vérification : `make phpunit` vert ; E2E des channels vert.
   - Commitable seule : oui.

5. [x] **QA finale**
   - Objectif : Mago à zéro finding sans baseline, suite complète verte, schéma valide.
   - Vérification : `make lint`, `make phpunit`, `make db-validate`.
   - Commitable seule : oui.

## Critères de sortie

- [x] Plus aucune référence à `GOOGLE_CHAT_DSN` dans le code et la configuration suivis par git, ni au transport `googlechat` dans `notifier.yaml`.
- [x] `LinkAnnouncer` ne dépend plus de `ChatterInterface` ; chaque annonce passe par `SendAnnouncement` avec l'id d'un channel résolu par `AnnouncementRouter`.
- [x] La suppression du channel par défaut et celle d'un channel routé sont refusées par le service.
- [x] L'URL de webhook complète n'apparaît dans aucune réponse HTML (vérifié par un test fonctionnel et par l'E2E).
- [x] Les tests n'envoient aucun message réel à Google Chat : le transport Google Chat est simulé en `when@test`.
- [x] Suite de tests du projet verte, sans nouvelle régression (`make phpunit`, scénario E2E ajouté vert).
- [x] Mago à zéro finding, sans baseline ; `doctrine:schema:validate` OK.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Aucune annonce ne part entre le déploiement et la déclaration du channel par défaut. | élevée | Déclarer le défaut dans l'onglet « Channels » juste après le déploiement, puis « Tester ». |
| Des `ChatMessage` encore en file au déploiement n'ont plus de handler. | faible | Le déploiement arrête le worker ; vider la file `async` avant de déployer. Un message échoué part dans `failed`. |
| En dev, le channel par défaut des fixtures a une adresse factice : chaque annonce échoue (3 tentatives puis `failed`). | élevée | Coller l'adresse d'un vrai espace Google Chat de test dans « Modifier ». |
| Les clés étrangères SQLite non appliquées laissent le service seul garant du refus de suppression. | faible | Aucun autre chemin de suppression ; activation des clés étrangères en dette (risque de cascade si elles s'appliquent aux migrations qui recréent `link`). |
| Le jeton du webhook fuit dans un journal ou un message d'erreur. | faible | `#[\SensitiveParameter]` sur les paramètres porteurs d'URL ou de DSN ; message d'échec du Tester tiré de l'exception de transport. |

## Questions ouvertes

_(aucune — toutes les branches du challenge technique ont été tranchées.)_
