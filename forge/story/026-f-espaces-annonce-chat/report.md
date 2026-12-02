# Report — Annoncer chaque lien dans le bon channel Google Chat

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/026-f-espaces-annonce-chat/`
> **Amont** : `pitch.md` · `plan.md` · `review.md`

## Synthèse

- **Écarts** : 13 — 13 réalignés dans `plan.md`/`pitch.md`, 0 laissés tels quels.
- **Critères** : 14 / 14 atteints, cochés dans `pitch.md` ; 7 / 7 critères de sortie cochés dans `plan.md`.
- **Non livré** : aucun.
- **Dette** : 4 items, dont 1 critique.

Le modèle a changé deux fois après le plan, à la demande : « espace » est devenu « channel » partout, code et base compris, puis un channel par défaut permanent, référent de toutes les annonces, a remplacé les deux défauts réglables. La reprise automatique de `GOOGLE_CHAT_DSN` a été retirée. Reste à déclarer le channel par défaut en prod juste après le déploiement.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| Vocabulaire « espace » (`ChatSpace`, table `chat_space`, `/espaces`) | « Channel » partout : `AnnouncementChannel` (nom distinct de `LinkChannel`), table `announcement_channel`, colonne `channel_id`, `/channels`, onglet « Channels » ; migrations non commitées régénérées plutôt que suivies d'une migration de renommage | Demande utilisateur du 2026-12-02 (« tout, code et base compris ») | `plan.md` §Approche retenue, §Modèle de données, §Périmètre ; `pitch.md` (titre et ensemble) |
| Défaut général et défaut RSS réglables, chacun pouvant rester vide (« pas d'annonce ») | Channel par défaut : le premier déclaré, permanent, modifiable mais ni supprimable ni remplaçable ; flux RSS et types sans channel dédié le suivent | Demande utilisateur : « un Défaut qui doit être saisi avant de pouvoir en ajouter des nouveaux, impossible d'effacer, juste le modifier, et c'est lui le référent » | `pitch.md` §Règles métier 2 à 5 et 9, §Critères d'acceptation, §Hors scope ; `plan.md` §Approche retenue, §Alternatives écartées |
| Migration de données qui reprend `GOOGLE_CHAT_DSN` au déploiement (règle 12) | Aucune reprise : le défaut se déclare dans l'interface | Demande utilisateur : plus aucun DSN dans les `.env` | `pitch.md` §Règles métier 12, §Impacts transverses ; `plan.md` §Alternatives écartées, §Risques |
| `ON DELETE RESTRICT` appliqué par la base | Déclaré mais non appliqué (clés étrangères SQLite non activées dans le projet) ; refus garanti par le service | Constaté à l'implémentation (`PRAGMA foreign_keys` = 0) | `plan.md` §Mécanismes mobilisés, §Modèle de données |
| Client HTTP par défaut simulé en test (`mock_response_factory`) | Seul `notifier.transport_factory.google-chat` reçoit un `MockHttpClient` | Le mock global cassait les icônes Iconify à la demande sur un cache vide | `plan.md` §Mécanismes mobilisés, §Alternatives écartées |
| DTO `AnnouncementRouting` | Formulaire de routage sur un tableau cible → channel | Non tracée | `plan.md` §Mécanismes mobilisés, §Périmètre |
| `validation_groups` passés par le contrôleur | Option de formulaire `creation` qui choisit les groupes | Avertissements Mago sur la lecture des options | `plan.md` §Mécanismes mobilisés |
| Scénario E2E avec « Tester » | E2E sans « Tester » | En dev, Google Chat n'est pas simulé | `plan.md` §Stratégie de test |
| `ChatSpaceManagerTest`, `ChatSpaceTransportFactoryTest` | `AnnouncementChannelManagerTest` (défaut), `GoogleChatWebhookTest` et tests fonctionnels | Couverture portée par les tests fonctionnels ; tests du défaut ajoutés avec la règle | `plan.md` §Périmètre, §Stratégie de test |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Aucun | — | — |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| Objet-valeur `GoogleChatWebhook` et `InvalidWebhookUrlException` | Lecture et validation de l'URL en un seul endroit, pour l'entity, le transport et le formulaire | `plan.md` §Périmètre |
| `DuplicateChannelNameException`, `ChannelTestFailedException`, `DefaultChannelRemovalException` | Refus métier transformés en erreurs de formulaire ou messages flash | `plan.md` §Périmètre |
| Entrée « Channels » dans le menu d'administration, encart « Comment ça marche » | Cohérence avec les autres pages d'admin ; encart demandé le 2026-12-02 | `plan.md` §Périmètre ; `pitch.md` §Règles métier 13 |
| `AnnouncementDoubles`, `LinkAnnouncerWithoutChannelTest`, `AdminAnnouncementChannelDefaultTest` | Seuils Mago `too-many-methods` et doublures partagées par 7 tests unitaires | `plan.md` §Périmètre |

## Dette technique identifiée

1. **Déclarer le channel par défaut en prod juste après le déploiement** — onglet « Channels », adresse de l'espace Google Chat actuel, puis « Tester ». Aucune annonce ne part d'ici là. **Critique** au déploiement. *(review, Hors review)*
2. **Vider la file `async` avant le déploiement** — un `ChatMessage` mis en file par l'ancienne version n'aurait plus de handler et finirait dans `failed`. *(review, Hors review)*
3. **Retirer `GOOGLE_CHAT_DSN` du `.env` de prod** (non suivi par git) — plus rien ne la lit. *(review, Hors review)*
4. **[ARCHI] Le refus de suppression d'un channel utilisé ne repose que sur le service** — `src/Entity/AnnouncementRule.php:24` — les clés étrangères SQLite ne sont pas activées dans le projet (`PRAGMA foreign_keys` = 0), donc `ON DELETE RESTRICT` n'est pas appliqué. Laissé en dette, arbitré : activer les clés étrangères sur la connexion ferait effacer, à la prochaine migration qui recrée `link` (`DROP TABLE` + copie), toutes ses lignes liées en `ON DELETE CASCADE` (`link_category`, `link_opening`). À traiter dans une story technique qui exclut les migrations de l'activation.

## Leçons apprises

- **Ne pas simuler le client HTTP par défaut en test** : UX Icons charge les icônes Iconify à la demande par `http_client` ; un `mock_response_factory` global fait tomber toute page dont une icône n'est pas en cache. Simuler le client du seul service visé.
- **Clés étrangères SQLite et migrations Doctrine** : les migrations du projet recréent les tables (`DROP TABLE` + copie) ; activer les clés étrangères sur toute la connexion déclencherait les `ON DELETE CASCADE` pendant une migration.
- **Base de test partagée entre les tests** : la base n'est pas remise à zéro ; un test qui change une configuration globale (ici le routage) doit la restaurer en `tearDown`, par identifiants et non par entités (le noyau redémarre entre deux requêtes).
- **Un sélecteur `data-test` par élément** : le même `channel-name` sur le champ du formulaire et sur le nom de la liste cassait l'E2E dès que la liste n'était plus vide.
