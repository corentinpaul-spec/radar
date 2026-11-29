# Plan technique — Donner à l'admin permanent une vue d'administration des liens et lui réserver la gestion des comptes

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/023-f-vue-admin-liens/`
> **Amont** : `pitch.md`

## Approche retenue

La frontière entre les deux niveaux d'admin passe par un second attribut, `RADAR_PERMANENT_ADMIN`, que gère le même `AdminVoter`. Cet attribut s'appuie sur `AdminManager::isPermanent()`, qui existe déjà. `RADAR_ADMIN` garde son sens actuel (statut admin ou admin permanent) pour les sources, l'équipe des catégories, la relance et la suppression depuis la carte. La gestion des comptes, la nouvelle liste et la suppression d'un lot exigent `RADAR_PERMANENT_ADMIN`. Le menu utilisateur et les onglets d'administration lisent les deux attributs pour n'afficher que ce qui est permis.

La vue d'administration des liens est une page serveur classique, `GET /admin/liens`, ajoutée à `AdminLinkController`. Ses filtres et son tri passent en paramètres de requête, lus par `AdminLinkFilter::fromQuery()` en un objet de filtre propre à l'admin, que traduit un repository dédié, `AdminLinkRepository`. La liste est paginée par 50. La suppression d'un lot tient en deux temps. Le formulaire de sélection envoie les identifiants en **GET** vers une page de confirmation, sans effet de bord, qui liste les titres et reporte les filtres en champs cachés. Cette page envoie ensuite un **POST** protégé par CSRF. `LinkBulkRemover` y appelle la suppression existante de la story 018 (`LinkManager::remove()`) sur chaque lien encore présent, puis l'admin est redirigé vers la liste, la route étant reconstruite à partir des filtres. La provenance de la description est une nouvelle colonne enum de `Link`, posée par `applyPreview()` et remplie pour l'existant par la migration.

### Mécanismes mobilisés

- **Voter (`AdminVoter`, second attribut)** : le voter relit déjà le compte à chaque décision et porte la règle admin. Ajouter un attribut garde la règle au même endroit, sans second voter à câbler.
- **`#[IsGranted]` au niveau de la méthode** : `AdminLinkController` reste en `RADAR_ADMIN` au niveau de la classe pour `show`, `reannounce` et `remove`, et ses nouvelles actions demandent `RADAR_PERMANENT_ADMIN`. `AdminUserController` passe entièrement en `RADAR_PERMANENT_ADMIN`.
- **Lecture de la requête par `AdminLinkFilter::fromQuery()` + enums backed** : la page reste partageable et rechargeable. Une valeur vide vaut « Tous », une valeur inconnue lève `InvalidFilterException`, traduite en 404.
- **Repository dédié (`AdminLinkRepository`) + `OffsetPaginator(fetchJoinCollection: true)`** : construit sur `LinkRepository`, comme `LinkFacetRepository`, avec la même pagination que le fil. Elle garde les catégories complètes et expose `getTotalCount()` pour le total affiché.
- **`#[IsCsrfTokenValid]`** sur le POST de suppression d'un lot, comme les actions de la story 018.
- **Contrôleur Stimulus de sélection** : il gère la case « tout sélectionner » et désactive le bouton sans sélection. Sans JavaScript, chaque case reste cochable et le formulaire fonctionne.
- **Migration générée par `make:migration`**, complétée d'un `UPDATE` de reprise.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Un voter dédié à l'admin permanent | Il dupliquerait la relecture du compte et éclaterait la règle admin sur deux classes. Un attribut de plus suffit. |
| Étendre `LinkFilter` du fil | Sa sémantique diffère : `FeedType` exclut les liens suivis, et la recherche couvre description, contexte et catégories. La mélanger à l'admin fragiliserait le fil. |
| Confirmation dans une modale construite en Stimulus | La logique serait dupliquée côté client et ne se testerait qu'en E2E. La page GET reprend le principe de la story 018. |
| Confirmation dans un Turbo Frame modal | Il faudrait monter un cadre modal sur la page admin, alors qu'il n'existe que dans le fil. Le gain n'est qu'ergonomique. |
| Suppression d'un lot en une seule transaction | Il faudrait sortir la transaction de `LinkRepository::remove()` et gérer les bandeaux après le commit, donc toucher au chemin livré en 018 pour 50 liens au plus. |
| Reprise de la provenance par une commande | `deploy.sh` ne l'enchaîne pas. L'`UPDATE` dans la migration s'applique au déploiement, sans geste en plus. |
| Retour sur la liste par une URL `retour` | Ce serait une redirection ouverte potentielle. On reconstruit la route à partir des seuls paramètres de filtre reconnus. |

## Modèle de données

### Nouvel enum `DescriptionOrigin`

`src/Enum/Type/DescriptionOrigin.php` — backed string enum : `Page = 'page'`, `Ai = 'ai'`, `Manual = 'manual'`, avec un `label()` en français (« Page », « IA », « Saisie à la main »). Seule `Page` est produite par cette story.

### Modification de `Link`

`src/Entity/Link.php` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `descriptionOrigin` | `DescriptionOrigin` (colonne `description_origin`, `length: 20`, `enumType`) | oui | null ⇔ pas de description |

- `applyPreview()` pose `Page` quand `$preview->description` est non nulle, et null sinon. C'est le seul endroit qui écrit `description`. `markPreviewUnavailable()` ne touche pas la provenance, puisqu'il conserve la description.
- Getter `getDescriptionOrigin()`.
- Pas d'index : quelques milliers de lignes au plus sur SQLite, et le filtre se combine avec d'autres.
- Migration : générée par `symfony console make:migration`, puis complétée dans `up()` par `UPDATE link SET description_origin = 'page' WHERE description IS NOT NULL`. Le `down()` reste celui généré (drop de la colonne). Il est réversible, la provenance se recalculant à la reprise.

Aucune autre structure ne change. L'origine (membre, source suivie, reprise) se déduit de `source` et de `seeded`, « à classer » de `categories` vide, « en échec » de `PreviewStatus::Unavailable`, et l'annonce de `announcedAt`.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Enum/Type/DescriptionOrigin.php` | Provenance d'une description (page, IA, saisie à la main). |
| `src/Enum/Type/LinkOrigin.php` | Origine d'un lien pour le filtre admin : membre, source suivie, reprise de l'historique. |
| `src/Enum/Type/AdminLinkSort.php` | Tri de la liste admin : date d'ajout ou date d'annonce. |
| `src/Search/AdminLinkFilter.php` | Filtres cumulés de la liste admin : mots (titre et adresse), annonce, classement, description, provenance, origine, aperçu en échec, type de source, tri et sens. Il sait aussi se convertir en paramètres de route pour le retour après suppression. |
| `templates/admin_link/index.html.twig` | Liste admin en `max-w-3xl` comme les autres listes d'administration : onglets, formulaire de filtres en GET, total, liste de lignes (titre, méta, badges d'état colorés quand une action est requise) avec une case par ligne, pagination propre, bouton « Supprimer la sélection ». |
| `templates/admin_link/remove_many.html.twig` | Confirmation : « Supprimer définitivement N liens », liste des titres (ou adresses), filtres reportés en champs cachés, bouton POST, lien « Annuler » vers la liste filtrée. |
| `assets/controllers/bulk_selection_controller.js` | Case « tout sélectionner » limitée aux lignes affichées, et bouton désactivé tant que rien n'est coché. |
| `migrations/Version20261129105002.php` | Colonne `description_origin` et reprise `page` des descriptions existantes. |
| `src/Repository/AdminLinkRepository.php` | `findFiltered(AdminLinkFilter, int $page)` (constante `PER_PAGE = 50`, jointures `postedBy`, `source`, `categories`, tri par annonce via un `CASE WHEN l.announcedAt IS NULL` en `HIDDEN`) et `findByIds(list<int>)`. |
| `src/Service/LinkBulkRemover.php` | `remove(list<int> $ids): int` : charge les liens encore présents, appelle `LinkManager::remove()` pour chacun, renvoie le nombre supprimé. |
| `src/Exception/InvalidFilterException.php` | Valeur de filtre inconnue, traduite en 404 par le contrôleur. |
| `tests/Entity/LinkTest.php` | `applyPreview()` pose `Page` avec une description et null sans description ; un échec d'aperçu conserve la provenance. |
| `tests/Controller/AdminLinkListWebTestCase.php` | Socle : liens marqués d'un jeton unique, clients admin par statut et membre. |
| `tests/Controller/AdminLinkAccessTest.php` | Droits : liste refusée hors admin permanent, onglets et gestes de carte conservés par l'admin par statut. |
| `tests/Controller/AdminLinkIndexTest.php` | Indicateurs d'une ligne pour chaque origine, chaque filtre, combinaison, recherche limitée au titre et à l'adresse, absence de filtre posteur, valeur invalide en 404. |
| `tests/Controller/AdminLinkSortTest.php` | Tris dans les deux sens, jamais-annoncés en fin, total et pagination. |
| `tests/Controller/AdminLinkRemoveManyTest.php` | Droits, confirmation (nombre, titres, adresse à défaut), annulation, suppression effective (fil, catégorie, page détaillée), aucun message Chat, filtres conservés, lien déjà supprimé ignoré et compté, CSRF invalide refusé, plus de 50 identifiants refusés. |
| `tests/E2E/AdminLinkListTest.php` | Parcours : filtrer, tout sélectionner, confirmer, supprimer, retrouver la liste avec ses filtres. |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Security/AdminVoter.php` | Ajouter la constante `PERMANENT_ADMIN = 'RADAR_PERMANENT_ADMIN'`, la supporter, et décider par `AdminManager::isPermanent()`. |
| `src/Controller/AdminUserController.php` | Passer `#[IsGranted]` de `AdminVoter::ADMIN` à `AdminVoter::PERMANENT_ADMIN`, et ne plus transmettre l'acteur à `UserManager`. |
| `src/Controller/AdminLinkController.php` | Ajouter `index` (`GET ''`), `confirmRemoveMany` (`GET /suppression`) et `removeMany` (`POST /suppression`, CSRF `links-remove`), tous en `RADAR_PERMANENT_ADMIN` au niveau de la méthode. Les filtres sont lus par `AdminLinkFilter::fromQuery()`, seule la page reste en `#[MapQueryParameter]`. |
| `src/Service/UserManager.php` | Retirer les verrous « soi-même » devenus inaccessibles et le paramètre `$actor` de `update()` et `deactivate()` (correctif de review). |
| `src/Form/UserCreationType.php`, `src/Form/UserEditionType.php` | Aide de la case « Admin » réalignée sur les droits des admins par statut et sur le seul verrou de l'admin permanent (correctif de review). |
| `templates/admin_user/index.html.twig` | Condition « soi-même » retirée du verrou d'une ligne (correctif de review). |
| `src/Entity/Link.php` | Champ `descriptionOrigin`, getter, alimentation dans `applyPreview()`. |
| `src/Twig/LinkExtension.php` | Exposer l'origine d'un lien (`LinkOrigin`) pour l'affichage de la liste, déduite de `source` et `seeded`. |
| `templates/admin/_tabs.html.twig` | Onglets « Comptes » et « Liens » conditionnés à `is_granted('RADAR_PERMANENT_ADMIN')`. |
| `templates/base.html.twig` | Entrée « Comptes » du menu conditionnée au même attribut, et nouvelle entrée « Liens » (`data-test="nav-links"`). |
| `tests/Security/AdminVoterTest.php` | Cas du nouvel attribut : permanent accordé, admin par statut refusé, membre refusé, permanent non configuré refusé. |
| `tests/Controller/AdminUserStatusTest.php`, `tests/Service/UserManagerTest.php` | Un admin par statut est refusé (403) sur toutes les actions de comptes ; le test « admin qui se désactive » devient ce refus, et les cas « soi-même » de `UserManagerTest` disparaissent. |
| `tests/Controller/AdminTabsTest.php` | Quatre onglets pour l'admin permanent, page « Liens » ajoutée au fournisseur. |
| `tests/Controller/SourceControllerTest.php` | L'entrée `nav-links` s'ajoute au menu de l'admin permanent. |

## Hors scope

- **Refonte de `LinkFilter` ou du fil** : la liste admin a son propre filtre, et le fil ne change pas.
- **Garde de la description contre l'écrasement par une relance d'aperçu** : `applyPreview()` réécrit toujours la description. Protéger une future description IA ou saisie à la main relève des stories qui les produiront.
- **Index sur les colonnes filtrées** : le volume ne le justifie pas.
- **Verrou par lien (`LinkLocks`) dans la suppression** : la suppression de la story 018 n'en prend pas, et on ne la change pas.

## Impacts transverses

- **Cloisonnement des données** : non, aucun filtrage par organisation. La liste montre tous les liens à l'admin permanent.
- **Déclinaisons / thèmes** : classes Tailwind `dark:` sur les nouveaux templates, comme `admin_category/index.html.twig`.
- **Traduction / i18n** : libellés en français en dur, comme le reste de l'administration (convention actuelle du projet). Les paramètres de requête sont aussi en français, comme `a-classer`.
- **API / exposition externe** : non. Les ressources `/api/extension` ne changent pas.
- **Droits d'accès** : nouvel attribut `RADAR_PERMANENT_ADMIN` sur `AdminVoter`. `access_control` ne change pas (`ROLE_USER`).
- **Emails / notifications** : non. `removeMany()` passe par `remove()`, qui n'envoie rien dans Chat et efface le bandeau.
- **Migration de données** : création de la colonne `description_origin` et reprise de `page` pour les liens qui ont une description.
- **Comportement par défaut** : rien ne change pour les membres. Les admins par statut perdent l'entrée « Comptes ».

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Security/AdminVoter.php` | unit | `RADAR_PERMANENT_ADMIN` : accordé au permanent, refusé à l'admin par statut, au membre et quand aucun permanent n'est configuré. `RADAR_ADMIN` reste inchangé. |
| `src/Entity/Link.php` (`applyPreview`) | unit | Provenance `Page` avec une description, null sans description, conservée après un échec d'aperçu. |
| `src/Controller/AdminUserController.php` | functional | Admin par statut : entrée absente et 403 sur toutes les routes. Admin permanent : parcours existants verts. |
| `src/Controller/AdminLinkController.php` (`index`) | functional | 403 pour un admin par statut et pour un membre. Colonnes d'une ligne pour chaque origine. Chaque filtre seul, deux filtres combinés, recherche sur le titre et sur l'adresse mais pas sur la description. Tri par ajout et par annonce dans les deux sens, jamais-annoncés en fin. Total affiché, page 2 à 51 liens. Valeur de filtre invalide refusée. |
| `src/Controller/AdminLinkController.php` (`confirmRemoveMany`, `removeMany`) | functional | 403 hors admin permanent. Confirmation avec nombre et titres, adresse à défaut de titre. Aucun effet en GET. CSRF invalide refusé. Liens absents du fil, de la catégorie et de la recherche, page détaillée en 404. Aucun `ChatMessage` envoyé. Redirection avec les mêmes filtres. Identifiant déjà supprimé ignoré, message avec le nombre réel. Plus de 50 identifiants refusés. |
| `src/Repository/AdminLinkRepository.php` (`findFiltered`) | functional | Couvert par les tests de `index`. Pas de test de repository isolé, conformément à la convention du dépôt (tests par WebTestCase). |
| `assets/controllers/bulk_selection_controller.js` | E2E | « Tout sélectionner » coche les seules lignes affichées, et le bouton reste désactivé sans sélection. Parcours complet jusqu'au retour filtré. |
| Migration | manuel | `make migrate` sur une base de dev peuplée : les liens avec description ont `page`, les autres null. `make db-validate` vert. |

**Hors scope tests** :

- Pas de test E2E des droits : les tests fonctionnels les couvrent route par route.
- Pas de test automatisé du rendu mobile : la liste en lignes a été vérifiée à la main en largeur mobile, thèmes clair et sombre.
- Pas de test des provenances `Ai` et `Manual` en production : aucune donnée ne les produit. Le filtre est vérifié avec un lien fabriqué en test.

## Ordre d'exécution

1. [x] **Frontière admin permanent**
   - Objectif : comptes réservés au permanent ; menu et onglets conditionnés ; admins par statut inchangés ailleurs.
   - Fichiers : `AdminVoter.php`, `AdminUserController.php`, `_tabs.html.twig`, `base.html.twig` (entrée « Comptes » seulement), `AdminVoterTest.php`, `AdminUserControllerTest.php`, `AdminUserStatusTest.php`, `AdminTabsTest.php`, `SourceControllerTest.php`.
   - Vérification : `make phpunit` vert, `make lint` sans finding.
   - Commitable seule : oui.

2. [x] **Provenance de la description**
   - Objectif : colonne posée par `applyPreview()` et reprise des liens existants.
   - Fichiers : `DescriptionOrigin.php`, `Link.php`, migration générée par `symfony console make:migration` puis complétée de l'`UPDATE`, `tests/Entity/LinkTest.php`.
   - Vérification : `make migrate` sur la base de dev puis contrôle des valeurs, `make db-validate`, `make phpunit`, `make lint`.
   - Commitable seule : oui.

3. [x] **Liste d'administration des liens**
   - Objectif : `GET /admin/liens` avec indicateurs, filtres, tri, total et pagination par 50, plus onglet et entrée de menu « Liens ».
   - Fichiers : `LinkOrigin.php`, `AdminLinkSort.php`, `AdminLinkFilter.php`, `InvalidFilterException.php`, `AdminLinkRepository::findFiltered()`, `AdminLinkController::index`, `LinkExtension.php`, `admin_link/index.html.twig`, `_tabs.html.twig`, `base.html.twig`, `AdminLinkListWebTestCase.php`, `AdminLinkAccessTest.php`, `AdminLinkIndexTest.php`, `AdminLinkSortTest.php`.
   - Vérification : `make phpunit`, `make lint`, contrôle visuel sur `https://radar.wip/admin/liens` en thème clair et sombre, et sur une largeur mobile.
   - Commitable seule : oui.

4. [x] **Suppression d'un lot**
   - Objectif : sélection, confirmation en GET, suppression en POST et retour filtré.
   - Fichiers : `AdminLinkRepository::findByIds()`, `LinkBulkRemover.php`, `AdminLinkController::confirmRemoveMany` / `removeMany`, `admin_link/remove_many.html.twig`, cases et formulaire dans `admin_link/index.html.twig`, `bulk_selection_controller.js`, `AdminLinkRemoveManyTest.php`.
   - Vérification : `make phpunit`, `make lint`, essai manuel d'un lot sur la base de dev.
   - Commitable seule : oui.

5. [x] **E2E et QA finale**
   - Objectif : parcours de bout en bout et suite complète verte.
   - Fichiers : `tests/E2E/AdminLinkListTest.php`.
   - Vérification : `make playwright`, `make phpunit`, `make lint`, `make db-validate`.
   - Commitable seule : oui.

## Critères de sortie

- [x] `RADAR_PERMANENT_ADMIN` protège la gestion des comptes, la liste des liens et la suppression d'un lot. `RADAR_ADMIN` garde le reste.
- [x] La colonne `description_origin` existe, est posée par `applyPreview()` et remplie à `page` pour les liens existants qui ont une description.
- [x] La liste admin paginée par 50 applique chaque filtre, leur combinaison et les deux tris, sans filtre ni tri par posteur.
- [x] La suppression d'un lot réutilise `LinkManager::remove()`, ignore les liens disparus et redirige avec les mêmes filtres.
- [ ] `make phpunit` et `make playwright` verts, sans nouvelle régression.
- [x] `make lint` (Mago) à zéro finding, sans baseline.
- [x] `make db-validate` vert.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Tests existants qui font agir un admin par statut sur les comptes ou comptent trois onglets | élevée | Les réaligner dès l'étape 1, avec la liste des fichiers ci-dessus. |
| Admins par statut en production privés de « Comptes » sans préavis | moyenne | Comportement voulu par le pitch. Le porteur les prévient s'il le juge utile. |
| `HIDDEN CASE` dans un `ORDER BY` combiné à `OffsetPaginator(fetchJoinCollection: true)` mal géré par la sous-requête de pagination | moyenne | Le couvrir par le test de tri sur deux pages. À défaut, trier sur une expression `COALESCE` ou paginer les identifiants en deux temps. |
| Liste d'identifiants en GET trop longue ou forgée | faible | Plafond de 50 identifiants (taille de page), entiers seulement, refus au-delà. La page GET n'a aucun effet de bord. |
| Suppression partielle si une erreur survient au milieu d'un lot | faible | Chaque lien est supprimé dans sa propre transaction. Les liens déjà supprimés le restent, et le message donne le nombre effectif. |
| Mago (limites de complexité ou de paramètres) sur `AdminLinkController::index`, avec ses nombreux `#[MapQueryParameter]` | moyenne | Mapper vers `AdminLinkFilter` via `#[MapQueryString]` si la limite de paramètres est atteinte. Le choix reviendra à l'implémentation. |

## Questions ouvertes

- **Mapping des filtres** : une série de `#[MapQueryParameter]` (comme `PageController`) ou un `#[MapQueryString]` vers `AdminLinkFilter`. Options : (a) `MapQueryParameter`, cohérent avec l'existant, (b) `MapQueryString`, moins de paramètres. Recommandé : (b) si Mago signale la limite de paramètres, sinon (a). C'est l'implémentation qui tranchera. → tranché : ni l'un ni l'autre, lecture par `AdminLinkFilter::fromQuery()`, les listes « Tous » envoyant des valeurs vides.
- **Réalignement du backlog** (reporté du pitch) : R13 et C1.8 à réécrire et la capacité de la vue admin à ajouter. Recommandé : à la clôture, via `/forge:sync` ou `/forge:product-backlog`. → tranché : réaligné par `/forge:sync` à la clôture.
