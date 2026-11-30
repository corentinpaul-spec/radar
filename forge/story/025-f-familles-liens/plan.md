# Plan technique — Filtrer les liens par famille — flux RSS, skills IA et autres — dans le fil comme par MCP

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/025-f-familles-liens/`
> **Amont** : `pitch.md`

## Approche retenue

La **famille** n'est pas stockée : c'est une lecture du lien. « Flux RSS » se déduit de `Link::$source` non nul. « Skills IA » se lit sur un nouveau booléen `isSkill`, accompagné d'une provenance `skillOrigin` (IA ou membre, `null` tant que personne n'a tranché), sur le modèle du couple `description` / `descriptionOrigin`. « Autres » couvre tout le reste. Un enum `LinkFamily` (rss, skill, autres) devient un critère de plus de `LinkFilter`. `LinkRepository::filtered()` le traduit en conditions SQL cumulées aux autres, et `LinkFacetRepository` compte chaque famille à part : les familles se recouvrent, donc on fait un `COUNT` par famille plutôt qu'un `GROUP BY`. « Sources suivies » quitte `FeedType`, qui ne porte plus que des plateformes. Une ancienne adresse `?type=rss` est redirigée en 301 vers `?famille=rss`.

Toute écriture de la famille « skill » passe par un service unique, `LinkSkillMarker`, qui travaille sous le verrou du lien (`LinkLocks`) et relit le lien avant d'écrire. Il a trois appelants :

1. **Un membre**, par un formulaire POST (jeton CSRF) posé sur la carte. Le formulaire envoie l'état voulu, pas une bascule : une double soumission reste sans effet. La réponse redirige en 303 vers la page d'origine.
2. **Le passage de Radar** : l'examen « skill » rejoint l'appel unique de `AiLinkPass`. Les `needs` d'un lien jamais tranché contiennent `skill`, et `LinkAdviceItem` reçoit `skill: ?bool`. L'éligibilité s'étend aux liens jamais tranchés, après les liens à classer ou sans description.
3. **Claude Code**, par l'outil MCP `set_skill`.

Le service refuse que l'IA touche un lien tranché par un membre. Il journalise les seuls marquages (« Skill repérée ») et les corrections de l'IA (« Skill retirée ») ; un « non » au premier examen est muet. Côté lecture MCP, `list_links` accepte les mêmes filtres que le fil, puisqu'il réutilise `LinkFilter` et `filtered()`. `list_links` et `list_eligible_links` exposent aussi `families`.

### Mécanismes mobilisés

- **Doctrine, enum PHP mappé** (`enumType`) : `skillOrigin` est un enum `SkillOrigin`, en colonne snake_case, comme `descriptionOrigin`. Une migration générée par `make:migration` suffit, sans backfill : `null` signifie « à examiner ».
- **`LinkFilter` + `LinkRepository::filtered()`** : le filtre en entonnoir existant reçoit un critère `family`, avec `withFamily()` pour les compteurs (`withFamily(null)` retire le critère). Une seule définition des conditions sert le fil, la page d'une catégorie et le MCP.
- **Live Component `LinkList`, `LiveProp(url: new UrlMapping(as: 'famille'))`** : le même mécanisme que `a-classer`, pour garder l'état dans l'adresse.
- **`#[MapQueryString]` sur un objet `FeedQuery`** dans `PageController` et `CategoryController` : il porte tous les paramètres du fil (`q`, `page`, `team`, `type`, `a-classer`, `famille`), et une valeur inconnue donne un 404, comme avant. Il remplace les `#[MapQueryParameter]`, dont le nombre aurait dépassé le seuil de paramètres de Mago.
- **Service `LinkFacetOptions`** : il calcule les pastilles et les compteurs de toutes les rangées (équipe, catégorie, famille, type, à classer) pour `LinkList`, qui reste ainsi sous le seuil de méthodes de Mago.
- **Écouteur `kernel.request` (`#[AsEventListener]`)** pour la redirection 301 de `type=rss`. Il intervient après le `RouterListener` (`_route` connu) et avant la résolution des arguments, qui renverrait un 404 sur l'enum.
- **`LinkLocks`** : le verrou par lien existant, qui sérialise déjà classement, description et aperçu, sérialise aussi le marquage du membre et celui de l'IA.
- **Formulaire HTML POST + `isCsrfTokenValid()`** : il suit le modèle de `app_link_play` (jeton `link-skill`). Turbo Drive suit la redirection 303 sans JavaScript dédié.
- **`AiLinkPass` / `LinkAdvisor` / `AiPassJournal`** : la consigne et le schéma de sortie structurée sont étendus, sans nouvel appel. Deux cas sont ajoutés à `AiPassEntryType`.
- **`#[McpTool]` + `McpPasses::open()` / `outcome()`** : `set_skill` rejoint `WriteTools`, avec le même contrat de réponse (`applied`, `journal`) que les autres écritures.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| Un seul enum à quatre valeurs (ia_oui, ia_non, membre_oui, membre_non) | Il mélange deux axes, et le filtre devrait tester deux valeurs. Le couple booléen + provenance reprend un précédent du projet. |
| Stocker la famille dans une colonne | « Flux RSS » se déduit déjà de `source`. La stocker créerait une donnée qui peut diverger, et un lien peut avoir deux familles. |
| Un appel IA dédié aux skills | Un second appel au modèle à chaque passage, et une éligibilité à part. L'appel unique par passage a été retenu par la story 024. |
| Paramètre `skill` sur `classify_link` / `reclassify_link` | Il couple deux décisions, et un lien déjà classé et décrit n'aurait aucun outil naturel pour être marqué. |
| LiveAction de bascule par carte | La carte est un simple include : la page porterait des dizaines de composants pour une action rare. |
| Laisser `?type=rss` tomber en 404 | Les signets existants seraient cassés. La redirection coûte un écouteur d'une dizaine de lignes. |

## Modèle de données

### Modification de `Link`

`src/Entity/Link.php` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `skill` (lu par `isSkill()`) | `boolean`, colonne `is_skill` | non | Défaut `false`. Vrai si le lien mène à quelque chose qui s'installe dans un assistant IA. |
| `skillOrigin` | enum `SkillOrigin`, colonne `skill_origin`, `length: 20` | oui | `null` : jamais tranché, à examiner par l'IA. `ai` : décidé par l'IA, qui peut se corriger. `membre` : décidé par un membre, intouchable par l'IA. |

Méthodes :
- `markSkill(bool $skill, SkillOrigin $origin)` : écrit les deux champs. Le contrôle « membre prioritaire » vit dans `LinkSkillMarker`, pas dans l'entité.
- `isSkill()`, `getSkillOrigin()`.
- `getFamilies(): non-empty-list<LinkFamily>` : lecture pure (rss si `source`, skill si `isSkill`, sinon autres), utilisée par la carte et le MCP.

Pas d'index sur `is_skill` : la cardinalité est faible et la table compte quelques centaines de lignes.

### Nouveaux enums

- `src/Enum/Type/LinkFamily.php` : `Rss = 'rss'`, `Skill = 'skill'`, `Other = 'autres'`, avec `label()` (« Flux RSS », « Skills IA », « Autres »).
- `src/Enum/Type/SkillOrigin.php` : `Ai = 'ai'`, `Member = 'membre'`.

### Modification de `FeedType`

`src/Enum/Type/FeedType.php` : retrait du cas `Followed` (`rss`). `sourceType()` ne renvoie plus `null`. La docblock de `fromSourceType()` est mise à jour.

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Enum/Type/LinkFamily.php` | Les trois familles et leur libellé. |
| `src/Enum/Type/SkillOrigin.php` | Provenance du marquage « skill » : IA ou membre. |
| `src/Service/LinkSkillMarker.php` | Marque ou démarque sous verrou : `markByMember(Link, bool)`, et `markByAi(AiPass, Link, bool): bool`, qui refuse un lien tranché par un membre (entrée « Ignoré ») et journalise « Skill repérée » ou « Skill retirée ». |
| `src/EventListener/LegacyFeedTypeRedirectListener.php` | Sur `app_page` et `app_category_show`, redirige en 301 `type=rss` vers `famille=rss`, en gardant les autres paramètres. |
| `migrations/Version20261130140913.php` | Ajout de `is_skill` (défaut faux) et de `skill_origin`, générés par `make:migration`. |
| `src/Search/FeedQuery.php` | Paramètres d'URL du fil et de la page d'une catégorie, lus par `#[MapQueryString]` ; `filter(?Category)` construit le `LinkFilter`. |
| `src/Search/LinkFacetOptions.php` | Pastilles et compteurs en entonnoir de toutes les rangées de filtres, sortis de `LinkList`. |
| `tests/Controller/LinkFamilyFilterTest.php` | Famille rss avec le type de plateforme, familles cumulées et compteurs sur la page d'une catégorie, lien rss + skill dans les deux, redirections 301, famille inconnue en 404. |
| `tests/Entity/LinkFamilyTest.php` | `getFamilies()` : autres, skill seul, rss et skill. |
| `tests/Controller/LinkSkillTest.php` | Marquer et démarquer depuis la carte : badge, famille, CSRF invalide, anonyme redirigé, retour à la page d'origine avec ses filtres, jamais vers un autre site. |
| `tests/Service/LinkSkillMarkerTest.php` | Priorité du membre, correction par l'IA de son propre marquage, entrées du journal, « non » au premier examen sans entrée. |
| `tests/Controller/McpSkillTest.php` | `set_skill` appliqué, refusé sur un lien tranché par un membre et journalisé ; `list_links` avec `families` et filtres cumulés (famille, catégorie, équipe, type, recherche, à classer) ; valeurs de filtre inconnues refusées ; `needs: skill` dans `list_eligible_links`. |
| `tests/E2E/SkillTest.php` | Choisir « Skills IA » dans le fil, puis marquer et démarquer un lien depuis sa carte. |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Entity/Link.php` | Ajout de `isSkill`, `skillOrigin`, `markSkill()`, `getFamilies()`. |
| `src/Enum/Type/FeedType.php` | Retrait de `Followed`. |
| `src/Enum/Type/AiPassEntryType.php` | Ajout de `SkillMarked` (« Skill repérée ») et `SkillUnmarked` (« Skill retirée »). |
| `src/Search/LinkFilter.php` | Critère `?LinkFamily $family`, `withFamily(?LinkFamily)` ; les `withoutX()` existants le propagent. |
| `src/Repository/LinkRepository.php` | `filtered()` : conditions de famille (rss `l.source IS NOT NULL`, skill `l.isSkill = true`, autres `l.source IS NULL AND l.isSkill = false`) ; filtre de type réduit à `l.sourceType = :sourceType`. |
| `src/Repository/LinkFacetRepository.php` | `countByFamily()`, un `countMatching()` par famille ; `countByType()` groupé sur `sourceType` seul. |
| `src/Repository/AiLinkRepository.php` | `findEligible()` : éligible aussi si `skillOrigin IS NULL`, tri d'abord les liens à classer ou sans description, puis `aiAttemptedAt`, puis `postedAt`. `findFilteredPage(LinkFilter, limit, offset)` pour `list_links`, catégories chargées. |
| `src/Twig/Components/LinkList.php` | `LiveProp` `family` (URL `famille`), prise en compte dans `getFilter()` et `isFiltered()` ; les méthodes d'options cèdent la place à `getFacets()`, qui délègue à `LinkFacetOptions`. |
| `src/Controller/PageController.php` | Paramètres d'URL lus par `#[MapQueryString] FeedQuery`, `famille` compris, transmis au filtre et au composant. |
| `src/Controller/CategoryController.php` | Idem. |
| `src/Controller/LinkController.php` | Route `POST /liens/{id}/skill` (`app_link_skill`) : vérifie le jeton `link-skill`, lit `skill` (0 ou 1), appelle `LinkSkillMarker::markByMember()`, puis redirige en 303 vers le `Referer` de même hôte, à défaut vers `app_page`. |
| `templates/components/LinkList.html.twig` | Rangée « 3 · Famille » avant « Type », renumérotation ; paramètre `famille` recomposé dans toutes les pastilles et dans `pager_params` ; libellé de famille dans le titre de l'entonnoir ; pastille `rss` retirée des couleurs de type. |
| `templates/link/_card.html.twig` | Badge « Skill » (noir et blanc, `tabler:puzzle`, `data-test="link-skill"`) et formulaire de marquage visible de tout membre (`data-test="link-skill-toggle"`) dans le pied de carte ; sur la carte compacte du téléphone, où ce pied est masqué, la mention « Skill » en texte, sans bouton ; la mention « Source suivie » ne change pas. |
| `src/Ai/LinkAdviceItem.php` | Champ `?bool $skill`. |
| `src/Ai/PlatformLinkAdvisor.php` | `needs` contient `skill` si `skillOrigin` est nul ; la consigne définit le périmètre (skill, plugin ou marketplace d'assistant, serveur MCP, agent, recueil de prompts ou de règles : oui ; un contenu qui en parle : non) et demande `null` hors besoin ; contre-exemples explicites (article, vidéo, post, dépôt de code applicatif, librairie, framework, note de version) et `false` en cas de doute. |
| `src/Service/AiLinkCurator.php` | `markSkill()`, qui délègue à `LinkSkillMarker::markByAi()` : `AiLinkPass` et `set_skill` passent par le curateur, et `AiLinkPass` reste sous le seuil de paramètres de Mago. |
| `src/Service/AiLinkPass.php` | N'appelle `AiLinkCurator::complete()` que si le lien manque de catégories ou de description, puis `AiLinkCurator::markSkill()` si le lien attend l'examen « skill » ; `skill` manquant sur un lien qui l'attendait : entrée « Échec ». |
| `src/Mcp/ReadTools.php` | `families` dans `overview()` et `describe()` ; `needs: skill` ; `list_links(limit, offset, family, type, team, categoryId, query, unclassified)` via `LinkFilter`, avec `ToolCallException` sur une valeur inconnue ; pragma `@mago-expect lint:excessive-parameter-list` sur `links()`, dont le schéma MCP est tiré des paramètres. |
| `src/Mcp/WriteTools.php` | Outil `set_skill(passId, linkId, skill)` ; sa docblock donne le périmètre et la priorité du membre. |
| `templates/mcp_help/index.html.twig` | Mention de `set_skill` et des filtres de `list_links`. |
| `mago.toml` | `LinkFilter` exclu d'`excessive-parameter-list` : objet-valeur construit par arguments nommés, un paramètre par filtre, comme `LinkPreview`. |
| `tests/Controller/LinkFilterTest.php` et `tests/Controller/LinkWebTestCase.php` | Le test de « Sources suivies » passe dans `LinkFamilyFilterTest` ; `chip()` et `labels()` remontent dans `LinkWebTestCase`, partagés par les deux classes (seuil de méthodes de Mago). |
| `tests/Repository/AiLinkRepositoryTest.php` | Éligibilité d'un lien jamais tranché, exclusion d'un lien tranché par un membre, priorité de la complétion. |
| `tests/Service/AiPassRunnerTest.php` | Lien à examiner seulement : marqué sans entrée « Ignoré » ; réponse sans `skill` : entrée « Échec ». |
| `tests/Ai/PlatformLinkAdvisorTest.php` et `tests/Ai/FakeLinkAdvisor.php` | `needs: skill` dans la charge utile ; la réponse simulée porte `skill`. |
| `tests/Service/AiTestCase.php` | État d'un lien enrichi de `url`, `skill` et `skillOrigin`. |
| `tests/Controller/McpPassTest.php` et `tests/Controller/McpHelpControllerTest.php` | 13 outils MCP au lieu de 12. |

## Hors scope

- **Filtre Famille dans la vue d'administration des liens** (`AdminLinkRepository`) : exclu par le pitch.
- **Refonte de la carte d'un lien de source suivie** (couleur orange, `kind = 'rss'`) : inchangée.
- **Historique des marquages par un membre** : seule la provenance est gardée, pas l'auteur.
- **Index sur `is_skill`** : inutile au volume actuel.

## Impacts transverses

- **Cloisonnement des données** : aucun, tous les liens sont visibles de tous les membres.
- **Déclinaisons / thèmes** : classes claires et sombres du badge et de la rangée de filtres, sur la carte d'ordinateur ; la carte compacte du téléphone affiche « Skill » en texte, sans bouton de marquage.
- **Traduction / i18n** : libellés en français en dur, comme le reste du projet (« Famille », « Flux RSS », « Skills IA », « Autres », « Skill », « Skill repérée », « Skill retirée »).
- **API / exposition externe** : le MCP gagne l'outil `set_skill`, `list_links` gagne des paramètres, et les deux listes exposent `families`. L'API de l'extension et de l'iPhone ne change pas.
- **Droits d'accès** : la route de marquage relève de l'`access_control` `^/` en `ROLE_USER`, avec un jeton CSRF ; aucun voter. Le MCP garde son pare-feu `mcp` et les écritures restent bornées par `McpPasses::open()`.
- **Emails / notifications** : non, l'annonce Google Chat ne change pas.
- **Migration de données** : deux colonnes ajoutées, sans reprise. Les liens existants valent `is_skill = false` et `skill_origin = null`, et ils sont rattrapés par les passages de l'IA.
- **Comportement par défaut** : sans `famille`, le fil est identique, à ceci près que « Sources suivies » n'est plus un type.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `Link::getFamilies()` | unit | rss seul, skill seul, rss + skill, autres. |
| `LinkSkillMarker` | functional (service, base de test) | Le membre écrase l'IA ; l'IA est refusée sur un lien de membre (« Ignoré ») ; l'IA se corrige (« Skill retirée ») ; un oui donne « Skill repérée » ; un non au premier examen ne donne aucune entrée ; passage clos refusé. |
| `LinkRepository::filtered()` + `LinkFacetRepository` via `/` et `/categories/{id}` | functional | Chaque famille, cumul avec équipe, catégorie, type, recherche et à classer ; compteurs en entonnoir ; un lien rss + skill compté dans les deux ; un article de source sous « Articles ». |
| `LegacyFeedTypeRedirectListener` | functional | `/?type=rss&team=qa` donne une 301 vers `/?team=qa&famille=rss`, idem sur une catégorie ; `?type=podcast` reste en 404. |
| `app_link_skill` | functional | Marquer et démarquer, origine membre, redirection 303 vers le `Referer`, jeton invalide refusé, anonyme redirigé vers la connexion. |
| `AiLinkRepository::findEligible()` | functional | Lien jamais tranché éligible, lien tranché par un membre exclu, liens à classer ou sans description en tête. |
| `AiLinkPass` (`FakeLinkAdvisor`) | functional | Examen « skill » appliqué dans le même passage, sans entrée « Rien à compléter » pour un lien déjà complet. |
| Outils MCP `set_skill`, `list_links`, `list_eligible_links` | functional (`McpTestCase`) | Contrat `applied` / `journal`, refus d'un lien de membre, filtres cumulés et `families`, `needs: skill`, valeur de filtre inconnue refusée. |
| `PlatformLinkAdvisor` | unit | `skill` dans les `needs` seulement pour un lien jamais tranché. |
| Parcours fil → « Skills IA » → marquage depuis la carte | E2E (Playwright) | Pastille active, badge qui apparaît puis disparaît, filtres gardés après la redirection. |

**Hors scope tests** :

- La pertinence réelle de la consigne n'est pas testée automatiquement : elle se vérifie à la main sur Ollama avec la base de dev (`anthropics/skills` marqué, l'article de Simon Willison non marqué).
- Pas d'E2E sur le MCP : le transport et l'authentification sont déjà couverts par `McpAccessTest`.

## Ordre d'exécution

1. [x] **Modèle et migration**
   - Objectif : `Link` porte `isSkill`, `skillOrigin`, `markSkill()` et `getFamilies()` ; enums `LinkFamily` et `SkillOrigin`.
   - Fichiers : `Link.php`, `LinkFamily.php`, `SkillOrigin.php`, migration générée, `LinkFamilyTest.php` (fixtures inchangées).
   - Vérification : `symfony console doctrine:schema:validate`, tests de `LinkFamilyTest` au vert.
   - Commitable seule : oui.

2. [x] **Filtre et facettes**
   - Objectif : `LinkFilter` porte la famille, `filtered()` et les compteurs la traduisent, et `FeedType` perd `Followed`.
   - Fichiers : `LinkFilter.php`, `LinkRepository.php`, `LinkFacetRepository.php`, `FeedType.php`.
   - Vérification : Mago sans finding (aucun usage orphelin de `FeedType::Followed`).
   - Commitable seule : non, l'interface dépend encore de `Followed` jusqu'à l'étape 3.

3. [x] **Interface du filtre et redirection**
   - Objectif : rangée Famille, paramètre `famille` partout, redirection 301 de `type=rss`.
   - Fichiers : `LinkList.php`, `LinkList.html.twig`, `PageController.php`, `CategoryController.php`, `LegacyFeedTypeRedirectListener.php`, `FeedQuery.php`, `LinkFacetOptions.php`, `LinkFamilyFilterTest.php`.
   - Vérification : `LinkFamilyFilterTest` vert ; contrôle visuel sur `https://radar.wip` (clair, sombre, mobile).
   - Commitable seule : oui, avec l'étape 2.

4. [x] **Marquage par un membre et badge**
   - Objectif : `LinkSkillMarker::markByMember()`, route `app_link_skill`, badge et formulaire sur la carte.
   - Fichiers : `LinkSkillMarker.php`, `LinkController.php`, `_card.html.twig`, `LinkSkillTest.php`, `LinkSkillMarkerTest.php` (partie membre).
   - Vérification : `LinkSkillTest` vert.
   - Commitable seule : oui.

5. [x] **Examen par le passage de Radar**
   - Objectif : `needs: skill`, champ `skill`, éligibilité priorisée, `markByAi()`, deux entrées de journal.
   - Fichiers : `AiPassEntryType.php`, `LinkSkillMarker.php`, `LinkAdviceItem.php`, `PlatformLinkAdvisor.php`, `AiLinkPass.php`, `AiLinkRepository.php`, tests associés, `FakeLinkAdvisor.php`.
   - Vérification : tests verts ; passage manuel en dev sur Ollama, qui doit marquer `anthropics/skills` et pas l'article de blog.
   - Commitable seule : oui.

6. [x] **Outils MCP, aide, E2E et QA finale**
   - Objectif : `set_skill`, `list_links` filtré, `families`, page d'aide, scénario E2E.
   - Fichiers : `ReadTools.php`, `WriteTools.php`, `AiLinkRepository.php` (`findFilteredPage`), `mcp_help/index.html.twig`, `McpSkillTest.php`, `SkillTest.php`.
   - Vérification : `make quality` (Mago), `make phpunit`, `make playwright`.
   - Commitable seule : oui.

## Critères de sortie

- [ ] `symfony console doctrine:schema:validate` OK, la migration réversible (`down()` retire les deux colonnes).
- [x] Aucune référence restante à `FeedType::Followed`.
- [x] Mago à zéro finding, sans baseline.
- [x] `make phpunit` vert, sans nouvelle régression.
- [x] `make playwright` vert pour `SkillTest` et `FilterTest`.
- [x] Un passage de Radar en dev marque `anthropics/skills` et laisse l'article de Simon Willison hors de « Skills IA ».
- [x] `/?type=rss` redirige en 301 vers `/?famille=rss`.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Le rattrapage fait passer tous les liens existants devant l'IA, et un passage de 30 liens produit plus de sortie | moyenne | La complétion passe d'abord ; `skill` n'est qu'un booléen par lien ; `MAX_OUTPUT_TOKENS` est vérifié sur un passage de 30 liens en dev. |
| Le petit modèle de dev (`qwen3:8b`) confond « parle de skills » et « est une skill » | moyenne | Exemples positifs et négatifs dans la consigne ; un membre corrige d'un clic et garde la main. |
| Le périmètre large (serveurs MCP, prompts) rend la famille floue | moyenne | Le périmètre est écrit dans la consigne et dans la docblock de `set_skill` ; à revoir à l'usage. |
| Course entre le marquage d'un membre et celui de l'IA | faible | `LinkLocks` et relecture du lien sous verrou ; le membre gagne toujours. |
| Pastilles qui perdent le paramètre `famille` (recomposition manuelle des URL dans le template) | moyenne | Test fonctionnel sur les `href` de chaque rangée, comme pour `team` et `type` aujourd'hui. |
| Compteurs de famille : trois `COUNT` de plus par rendu | faible | Volume de quelques centaines de liens en SQLite ; à mesurer seulement si le fil ralentit. |

## Questions ouvertes

_(aucune)_
