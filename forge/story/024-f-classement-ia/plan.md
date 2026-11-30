# Plan technique — L'IA classe les liens « à classer », décrit ceux qui n'ont pas de description et garde les catégories cohérentes

> **But** : figer le comment technique de la feature — architecture, périmètre de code, ordre d'exécution.
> **Registre** : technique
> **Story** : `forge/story/024-f-classement-ia/`
> **Amont** : `pitch.md`

## Approche retenue

Des **services métier partagés** appliquent les quatre opérations de l'IA : `AiLinkCurator` classe et décrit un lien (proposition nettoyée et contrôlée par `AiLinkProposal`), `AiCategoryCurator` renomme et fusionne, `AiPassJournal` ouvre, clôt et journalise un **passage** (`AiPass`). Ils portent les règles du pitch (verrou par lien, relecture avant écriture, catégories résolues sous verrou, rien d'humain écrasé, une à trois catégories, catégorie créée sans équipe, annonce au premier classement, au plus trois fusions sur 24 h) et ignorent qui décide. Deux appelants s'en servent :

- **Le passage Radar** : message async `RunAiPass`, émis par le planning (du lundi au vendredi à 11 h et 16 h, heure de Paris) ou par le bouton de l'admin permanent, qui met le passage en file (statut « En attente ») et transmet son id. `AiPassRunner` prend le verrou `ai-pass` via `AiRadarPasses` (qui clôt tout passage de Radar laissé ouvert par un worker arrêté), puis `AiLinkPass` sélectionne au plus 30 liens éligibles (jamais tentés d'abord) et envoie **un seul appel** à l'IA de classement (`LinkAdvisor`, Claude Haiku 5.5 en prod). Chaque proposition est contrôlée puis appliquée sous le verrou du lien. Sur un lancement manuel, `AiTaxonomyPass` appelle ensuite l'IA de cohérence (`TaxonomyAdvisor`, Claude Sonnet 5.5), dont les fusions puis les renommages sont appliqués par `AiCategoryCurator`.
- **Claude Code via MCP** : un serveur MCP HTTP sur `/mcp`, protégé par un jeton d'environnement et mappé sur l'admin permanent, avec un verrou de session qui fait passer une à une les requêtes d'une même session. Il expose des outils fins (`PassTools`, `ReadTools`, `WriteTools`) : démarrer et terminer un passage, lister les liens éligibles et les catégories, classer, décrire, renommer, fusionner. Claude Code décide avec son propre modèle, et Radar applique les mêmes règles par les mêmes services.

Les deux interfaces d'IA (`LinkAdvisor`, `TaxonomyAdvisor`) sont implémentées au-dessus de **Symfony AI Platform** 0.15 (appel commun `StructuredInvoker`), avec Ollama en dev et Anthropic en prod. Elles sont remplacées par des implémentations sans réseau en test. La sortie structurée est native sur les deux bridges ; la réponse de l'IA n'est jamais appliquée sans contrôle par `AiLinkProposal` et les curateurs.

### Mécanismes mobilisés

- **Symfony AI Platform + AI Bundle** (`symfony/ai-bundle`, bridges Anthropic et Ollama) : une plateforme par environnement via la configuration du bundle, et `PlatformInterface::invoke()` avec `response_format` (classe PHP) et le `PlatformSubscriber` de sortie structurée. C'est le seul moyen d'avoir Ollama en local et Anthropic en prod derrière une même interface.
- **Messenger, transport `async`** : `RunAiPass` (déclenchement, id du passage en file) est routé en async, comme `FetchSource`. Le handler convertit toute erreur en `UnrecoverableMessageHandlingException` : le passage est déjà clos en échec, et Messenger ne le rejoue pas. Les liens sont repris au passage suivant.
- **Scheduler** (`App\Schedule`) : `RecurringMessage::cron('0 11,16 * * 1-5', new RunAiPass(Scheduled), Europe/Paris)` dans le planning existant (stateful, dernière échéance manquée rattrapée une fois). Le cron exige `dragonmantank/cron-expression`.
- **Lock** (`symfony/lock`, store flock partagé web et worker, dossier distinct en test) : `LinkLocks` pour chaque lien, comme dans `LinkClassifier` (et désormais pour la relance d'aperçu), une clé `categories` qui sérialise fusion et classement (clés étrangères SQLite inactives), et une clé `ai-pass` pour « un passage Radar à la fois ». L'état visible reste un `AiPass` en base, au statut `queued` ou `running`.
- **`LinkClassifier` / `LinkManager::complete()`** : réutilisés pour le premier classement. L'annonce part déjà à ce moment, sauf si l'aperçu est attendu. Une nouvelle méthode `classifyByAi()` vérifie le lien relu, résout les catégories (via un résolveur fourni par l'appelant), décrit, classe et pose le marqueur sous le même verrou ; en cas d'exception, elle relit le lien pour que rien ne parte au flush suivant.
- **`CategoryResolver::resolveAll($names, null)`** (ajoutée) : comme `resolve()`, en une lecture du référentiel, crée une catégorie sans équipe (règle 7) ou retrouve la catégorie existante de même nom, casse ignorée, et dit lesquelles ont été créées.
- **`CategoryManager::rename()`** : réutilisé pour le renommage. Un nom déjà pris lève `CategoryNameTakenException`, qui est journalisée en échec.
- **Symfony MCP Bundle** (`symfony/mcp-bundle`, transport HTTP, `nyholm/psr7` pour PSR-7) : les outils sont déclarés par attribut `#[McpTool]` sur des services de `App\Mcp\`, la route `/mcp` est fournie par le bundle, `allowed_hosts` est fixé par environnement et `session.lock` est activé.
- **Security `access_token`** : un pare-feu `mcp` sans état sur `^/mcp`. `McpTokenHandler` compare le jeton à `RADAR_MCP_TOKEN` avec `hash_equals` et renvoie l'admin permanent (`RADAR_ADMIN_EMAIL`, lu par `AdminManager`). Sans jeton configuré, tout est refusé.
- **Rate limiter** : `mcp_failure` (fenêtre glissante, sur le modèle d'`extension_api_failure`) bloque une IP qui accumule les jetons refusés.
- **Contrôle des propositions** : les contraintes des DTO de réponse (`LinkAdviceItem`, `CategoryRename`) décrivent le schéma envoyé à l'IA ; sans `#[Assert\Valid]` sur les listes, le `ValidatorSubscriber` du bundle ne rejette jamais toute la réponse. `AiLinkProposal` et les curateurs contrôlent chaque élément : un élément invalide fait échouer ce seul lien.
- **Voter `AdminVoter::PERMANENT_ADMIN`** : il protège le bouton de lancement et le journal.

### Alternatives écartées

| Alternative | Pourquoi écartée |
|---|---|
| SDK PHP officiel Anthropic | Un seul fournisseur. Or Ollama est voulu en local : il faudrait une seconde intégration. |
| HttpClient brut vers l'API | Il faudrait réécrire ce que Symfony AI fournit (fournisseurs, sortie structurée, erreurs typées). |
| Un appel à l'IA par lien | Plus cher : la consigne et la liste des catégories seraient répétées pour chaque lien, et elles sont trop courtes pour profiter du cache. |
| API Batches d'Anthropic (moitié prix) | Pas d'équivalent Ollama ni dans Symfony AI, et un résultat jusqu'à 24 h plus tard, incompatible avec un passage à heure fixe. |
| MCP en stdio par SSH | Choix de l'utilisateur : accès HTTP depuis n'importe quel poste. Le jeton et le limiteur compensent l'exposition. |
| Clé d'extension avec une portée MCP | Elle retoucherait un mécanisme de sécurité en production, pour un seul utilisateur. |
| Provenance par catégorie posée (table de liaison enrichie) | L'IA ne classe que des liens sans catégorie : une date sur le lien suffit au marqueur. |
| Entrées de journal en table relationnelle | Elles perdraient leur libellé quand un lien ou une catégorie est supprimé, et aucune requête ne les filtre. |

## Modèle de données

### Modification de `Link`

`src/Entity/Link.php` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `aiClassifiedAt` | `datetime_immutable`, colonne `ai_classified_at` | oui | Posé par `markClassifiedByAi()` au classement par l'IA, et seulement si le lien était à classer. Il porte le marqueur « IA » des catégories. |
| `aiAttemptedAt` | `datetime_immutable`, colonne `ai_attempted_at` | oui | Posé par `markAiAttempted()` quand un passage de Radar envoie le lien à l'IA. Les liens jamais tentés passent avant ceux qu'elle a manqués. |

Méthodes :
- `describeByAi(string $description)` : écrit la description et la provenance `DescriptionOrigin::Ai`, seulement si la description est nulle. Sinon c'est une erreur de logique, car le service vérifie avant.
- `isMarkedAi()` : vrai si `aiClassifiedAt` est renseigné ou si la provenance de la description est `Ai`.
- `replaceCategory()` (aussi sur `Source`) : retire la catégorie absorbée au profit de la cible, sans doublon, pour la fusion.
- **Garde de `applyPreview()`** : quand la provenance est `Ai`, la description et sa provenance sont conservées, quelle que soit la description de l'aperçu (règle 12).

Index : aucun nouvel index. La sélection des liens éligibles filtre `description IS NULL` ou l'absence de catégorie, trie par `ai_attempted_at` puis `posted_at DESC`, et porte sur quelques centaines de lignes.

### Nouvelle structure `AiPass`

`src/Entity/AiPass.php`, table `ai_pass` :

| Champ | Type | Nullable | Contrainte |
|---|---|---|---|
| `id` | entier, auto | non | |
| `trigger` | enum `AiPassTrigger` (`scheduled`, `manual`, `mcp`), colonne `trigger_type` | non | |
| `status` | enum `AiPassStatus` (`queued`, `running`, `completed`, `failed`, `skipped`) | non | Index sur (`status`, `trigger_type`) : pour trouver les passages Radar en attente ou en cours. |
| `startedAt` | `datetime_immutable`, `started_at` | non | |
| `lastActivityAt` | `datetime_immutable`, `last_activity_at` | non | Mis à jour à chaque entrée. Un passage `running` ou `queued` inactif depuis plus d'1 h s'affiche « interrompu » (calcul à l'affichage, sans tâche de fond) ; un passage de Radar resté ouvert est clos en échec par le passage suivant. |
| `finishedAt` | `datetime_immutable`, `finished_at` | oui | |
| `entries` | `json` | non | Liste `{type, label, detail, at}` : `type` est une valeur de `AiPassEntryType` (`classified`, `described`, `category_created`, `category_renamed`, `categories_merged`, `failure`, `skipped`). `label` est figé à l'écriture (titre du lien, ancien et nouveau nom de catégorie), pour rester lisible après une suppression. |

Les compteurs affichés sont dérivés des entrées : aucune colonne de compteur. Il n'y a pas de cloisonnement, puisque tout est partagé (R8). Le journal est conservé sans limite (question du pitch tranchée).

Enums : `src/Enum/Type/AiPassTrigger.php`, `AiPassStatus.php`, `AiPassEntryType.php` (backed string, avec `label()` en français).

## Périmètre

### Fichiers à créer

| Fichier | Rôle |
|---|---|
| `src/Entity/AiPass.php` | Passage de l'IA : déclenchement, statut, dates, entrées JSON du journal. |
| `src/Repository/AiPassRepository.php` | Passages Radar en attente ou en cours, derniers passages du journal, fusions des 24 dernières heures, enregistrement. |
| `src/Repository/AiLinkRepository.php` | Requêtes de l'IA sur les liens : éligibles (catégories préchargées), d'une catégorie, résumés des catégories, dernière tentative. |
| `src/Enum/Type/AiPassTrigger.php` | Planifié, manuel, MCP. |
| `src/Enum/Type/AiPassStatus.php` | En cours, terminé, en échec, ignoré. |
| `src/Enum/Type/AiPassEntryType.php` | Types d'entrée du journal. |
| `src/Ai/LinkAdvisor.php` | Interface : pour une liste de liens et de catégories existantes, rend les catégories et la description proposées pour chaque lien. |
| `src/Ai/TaxonomyAdvisor.php` | Interface : pour les catégories (nom, nombre de liens, titres d'exemple), rend des renommages et des fusions. |
| `src/Ai/LinkAdvice.php`, `src/Ai/LinkAdviceItem.php` | DTO de réponse du classement, avec contraintes (identifiant connu, 1 à 3 noms de 60 caractères au plus, description courte non vide). Ils servent aussi de `response_format`. |
| `src/Ai/TaxonomyAdvice.php`, `src/Ai/CategoryRename.php`, `src/Ai/CategoryMerge.php` | DTO de réponse de la cohérence, avec contraintes. |
| `src/Ai/StructuredInvoker.php`, `src/Ai/AiAdvisorException.php`, `src/Ai/CategorySummary.php` | Appel commun à la plateforme (sortie structurée, erreurs converties), échec de l'IA, résumé d'une catégorie envoyé à la cohérence. |
| `src/Ai/PlatformLinkAdvisor.php` | Implémentation Symfony AI de `LinkAdvisor` : consigne en français, modèle `AI_LINK_MODEL`, sortie structurée. |
| `src/Ai/PlatformTaxonomyAdvisor.php` | Implémentation Symfony AI de `TaxonomyAdvisor` : modèle `AI_TAXONOMY_MODEL`. |
| `src/Service/AiLinkCurator.php`, `src/Service/AiLinkProposal.php` | Classer et décrire un lien selon les règles du pitch ; proposition réduite à ce qui manque, nettoyée et contrôlée. Le passage Radar et le MCP l'utilisent tous deux. |
| `src/Service/AiCategoryCurator.php` | Renommer et fusionner (au plus trois fusions sur 24 h, jamais en passage planifié). |
| `src/Service/AiPassJournal.php` | Démarrer, clore et journaliser un passage. |
| `src/Service/AiRadarPasses.php` | Verrou `ai-pass`, file des passages manuels, reprise des passages laissés ouverts. |
| `src/Service/AiLinkPass.php`, `src/Service/AiTaxonomyPass.php` | Classement d'un passage (30 liens, un appel) ; mise en cohérence d'un passage manuel (fusions puis renommages). |
| `src/Service/CategoryMerger.php` | Fusion : déplace les liens (sans doublon) et les catégories des sources suivies vers la cible, règle d'équipe, suppression de la catégorie absorbée, dans une transaction. |
| `src/Service/AiPassRunner.php` | Orchestration d'un passage Radar : refus s'il y a un passage en cours, classement, cohérence si le lancement est manuel, clôture ou échec. |
| `src/Message/RunAiPass.php` | Message avec son déclenchement (planifié ou manuel). |
| `src/MessageHandler/RunAiPassHandler.php` | Délègue à `AiPassRunner`. |
| `src/Mcp/PassTools.php`, `src/Mcp/ReadTools.php`, `src/Mcp/WriteTools.php`, `src/Mcp/McpPasses.php` | Outils MCP : `start_pass`, `finish_pass` ; `list_eligible_links` (paginé, sans plafond), `list_categories` (avec le nombre de liens) ; `classify_link`, `describe_link`, `rename_category`, `merge_categories`. Chaque écriture exige un passage MCP en cours. |
| `src/Security/McpTokenHandler.php` | Gestionnaire du jeton MCP : comparaison en temps constant avec `RADAR_MCP_TOKEN`, admin permanent en retour. |
| `src/EventListener/McpThrottleListener.php` | Limiteur d'échecs : compte les jetons refusés et bloque l'IP avant le pare-feu. |
| `src/Exception/LinkAlreadyDescribedException.php` | Description posée entre-temps : l'IA ne touche pas au lien. |
| `src/Controller/AdminAiPassController.php` | `POST /admin/passages/lancer` (CSRF, admin permanent) et `GET /admin/passages`, `GET /admin/passages/{id}` (journal). |
| `templates/admin_ai_pass/index.html.twig` | Liste des passages : déclenchement, dates, statut (« interrompu » calculé), compteurs. |
| `templates/admin_ai_pass/show.html.twig` | Détail d'un passage : entrées par type. |
| `templates/admin_ai_pass/_launch.html.twig`, `_status.html.twig`, `_counts.html.twig` | Bouton de lancement, statut (« interrompu » calculé), compteurs par type. |
| `config/packages/ai.yaml` | Plateforme Ollama en `when@dev`, Anthropic en `when@prod`, modèles par variables d'environnement. |
| `config/packages/mcp.yaml`, `config/routes/mcp.yaml`, `config/packages/http_discovery.yaml` | Serveur MCP en transport HTTP, nom et version de Radar, hôtes autorisés par environnement, verrou de session ; route et fabriques PSR-17 posées par les recettes. |
| `migrations/Version20261130083256.php` | Colonnes `link.ai_classified_at` et `link.ai_attempted_at`, table `ai_pass` et son index, générées par `make:migration`. |
| `tests/Ai/FakeLinkAdvisor.php`, `tests/Ai/FakeTaxonomyAdvisor.php` | Implémentations de test sans réseau, avec des réponses programmables (dont une erreur). |
| `tests/Service/AiTestCase.php`, `tests/Service/AiLinkCuratorTest.php`, `tests/Service/AiLinkCuratorConcurrencyTest.php`, `tests/Service/AiCategoryCuratorTest.php` | Base commune (journal vidé, liens datés dans le futur) et règles d'application (voir Stratégie de test). |
| `tests/Service/CategoryMergerTest.php` | Fusion des liens et des sources, doublons, équipe, suppression. |
| `tests/Service/AiPassRunnerTest.php`, `tests/Service/AiRadarPassesTest.php` | Passage de bout en bout avec les fakes : plafond, ordre, cohérence en manuel seulement, échec global ; verrou, file, passage laissé ouvert. |
| `tests/Ai/PlatformLinkAdvisorTest.php` | Adaptateur Symfony AI sur `MockPlatformFactory` : consigne envoyée, réponse convertie en DTO, réponse invalide rejetée. |
| `tests/Repository/AiLinkRepositoryTest.php` | Éligibilité : à classer ou sans description, aperçu non attendu, tri, dernière tentative, pagination, résumés. |
| `tests/Controller/AdminAiPassControllerTest.php` | Lancement, refus pendant un passage, accès refusé à un admin non permanent, journal. |
| `tests/Controller/McpTestCase.php`, `tests/Controller/McpAccessTest.php`, `tests/Controller/McpPassTest.php`, `tests/Security/McpTokenHandlerTest.php` | 401 sans jeton ou avec un mauvais jeton, 429 après 10 refus, secret ou admin vides refusés, passe complète au protocole JSON-RPC. |
| `tests/E2E/AiPassTest.php` | L'admin atteint le bouton et le journal depuis la liste des liens (le lancement, qui appelle le vrai Ollama sur le serveur de dev, est couvert en fonctionnel). |

### Fichiers à modifier

| Fichier | Modification |
|---|---|
| `src/Entity/Link.php` | Ajouter `aiClassifiedAt`, `aiAttemptedAt`, `markClassifiedByAi()`, `markAiAttempted()`, `describeByAi()`, `isMarkedAi()`, `replaceCategory()`, et la garde de description `Ai` dans `applyPreview()`. |
| `src/Entity/Source.php` | Ajouter `replaceCategory()` pour la fusion. |
| `src/Service/CategoryResolver.php` | Ajouter `resolveAll()`. |
| `src/Service/LinkLocks.php` | Ajouter le verrou `categories`. |
| `src/MessageHandler/RefreshLinkPreviewHandler.php` | Relire le lien et appliquer l'aperçu sous son verrou, pour qu'une description de l'IA posée entre-temps soit conservée. |
| `src/Enum/Type/DescriptionOrigin.php` | Commentaire : `Ai` est désormais produite. |
| `mago.toml` | Exclure `src/Entity/` de `too-many-methods`, comme de `too-many-properties`. |
| `config/packages/lock.yaml` | Dossier de verrous propre au test. |
| `src/Repository/SourceRepository.php` | Ajouter `findByCategory()` pour la fusion. |
| `src/Repository/CategoryRepository.php` | Ajouter `remove()` pour la catégorie absorbée. |
| `src/Service/LinkClassifier.php` | Ajouter `classifyByAi(Link, list<string> $categoryNames, ?string $description, Closure $resolveCategories)` sous le verrou : relecture, refus si le lien a été classé ou décrit entre-temps, catégories résolues sous le verrou `categories`, description d'abord (pour que l'annonce la porte), puis `complete()` et le marqueur. Les classements des membres prennent aussi le verrou `categories`. |
| `src/Schedule.php` | Ajouter le `RecurringMessage::cron` du passage planifié, en jours ouvrés, heure de Paris. |
| `src/Service/LinkAnnouncementCard.php` | Ajouter le marqueur « IA » quand le lien a été classé par l'IA. |
| `templates/link/_card.html.twig` | Ajouter un badge « IA » discret (`data-test="link-ai"`), sur le modèle du badge « auto ». |
| `templates/admin_link/index.html.twig` | Ajouter le bouton « Lancer un passage » (`data-test="ai-pass-launch"`) et un lien vers le journal. |
| `templates/admin/_tabs.html.twig` | Ajouter l'onglet « Passages IA », visible de l'admin permanent. |
| `config/packages/messenger.yaml` | Router `App\Message\RunAiPass` vers `async`. |
| `config/packages/security.yaml` | Ajouter le pare-feu `mcp` (`^/mcp`, sans état, `access_token` avec `McpTokenHandler`), avant `main`. |
| `config/packages/rate_limiter.yaml` | Ajouter le limiteur `mcp_failure`. |
| `config/services.yaml` (`when@test`) | Les implémentations Symfony AI sont autoconfigurées ; en test, `LinkAdvisor` et `TaxonomyAdvisor` pointent sur les fakes. |
| `config/bundles.php`, `config/reference.php`, `composer.json`, `composer.lock`, `symfony.lock` | Ajouter `symfony/ai-bundle`, `symfony/ai-platform`, les bridges Anthropic et Ollama (0.15), `symfony/mcp-bundle`, `nyholm/psr7` et `dragonmantank/cron-expression`. |
| `.env`, `.env.test` | `ANTHROPIC_API_KEY=` (vide), `OLLAMA_HOST_URL=http://127.0.0.1:11434`, `AI_LINK_MODEL` et `AI_TAXONOMY_MODEL` (`qwen3:8b`), `RADAR_MCP_TOKEN=` (vide) ; jeton de test dans `.env.test`. |
| `environments/prod/.env.example` | `ANTHROPIC_API_KEY`, `AI_LINK_MODEL=claude-haiku-5-5`, `AI_TAXONOMY_MODEL=claude-sonnet-5-5`, `RADAR_MCP_TOKEN` (avec la consigne de générer 32 octets aléatoires). |
| `forge/story/024-f-classement-ia/pitch.md` | Questions ouvertes annotées « → tranché ». Accès depuis Claude Code par MCP ajouté au périmètre (user story, règles 25 à 28, critères). Règles 3, 18 et 22 complétées (file d'attente, plafond de fusions sur 24 h, priorité aux liens jamais tentés). |
| `tests/ScheduleTest.php`, `tests/Controller/AdminTabsTest.php`, `tests/Controller/LinkCardBadgeTest.php`, `tests/Entity/LinkTest.php`, `tests/Service/LinkClassifierTest.php`, `tests/MessageHandler/RefreshLinkPreviewHandlerTest.php` | Tests existants étendus ou adaptés (planning, cinquième onglet, badge « IA », garde de `applyPreview()`, nouveaux arguments). |

## Hors scope

- **Relance d'un passage échoué depuis le journal** : on relance avec le bouton, ce qui reprend les mêmes liens.
- **Réglage du plafond ou des horaires depuis l'interface** : constantes de code (30 liens ; 11 h et 16 h, du lundi au vendredi).
- **Ressources et invites MCP** (`resources`, `prompts`) : outils seulement. Claude Code apporte sa propre consigne.
- **Suivi du coût des appels** : non mesuré dans Radar, il se lit dans la console Anthropic.
- **Bascule automatique d'un fournisseur d'IA à l'autre** (`FailoverPlatform`) : un seul fournisseur par environnement.
- **Mise à jour de `forge/stack.md`** : faite par `/forge:sync` à la clôture.

## Impacts transverses

- **Cloisonnement des données** : aucun, tout est partagé (R8). Le contexte du posteur part vers Anthropic en prod (règle 14 du pitch), et vers Ollama, local, en dev.
- **Déclinaisons / thèmes** : non. Le badge « IA » suit les classes de thème de la carte par type, comme le badge « auto ».
- **Traduction / i18n** : libellés en français en dur, comme le reste de l'interface. Les consignes de l'IA sont en français et imposent une description en français.
- **API / exposition externe** : oui. Nouvelle route `/mcp` exposée sur internet derrière le jeton et le limiteur. Appels sortants vers l'API Anthropic en prod.
- **Droits d'accès** : `AdminVoter::PERMANENT_ADMIN` pour le lancement et le journal. Pare-feu `mcp` dédié, dont le seul utilisateur possible est l'admin permanent.
- **Emails / notifications** : annonce Google Chat par le chemin existant (`LinkAnnouncer`), avec le marqueur « IA ». Rien de nouveau côté transport.
- **Migration de données** : une colonne nullable sur `link`, sans reprise. Une table `ai_pass` neuve. Le stock existant est rattrapé par les passages, par lots de 30 liens.
- **Comportement par défaut** : sans `ANTHROPIC_API_KEY` en prod, le passage planifié se clôt en échec (« IA non configurée ») sans rien toucher. Sans `RADAR_MCP_TOKEN`, `/mcp` refuse tout.

## Stratégie de test

| Code | Type | Ce qu'on vérifie |
|---|---|---|
| `src/Service/AiLinkCurator.php`, `AiCategoryCurator.php` | functional | Classement d'un lien à classer : catégories posées, marqueur, annonce. Description seulement si absente. Refus si un membre a classé ou décrit entre-temps. Catégorie inconnue créée sans équipe. Plus de 3 catégories : échec journalisé. Lien d'amorçage décrit mais jamais annoncé. Chaque opération journalisée. |
| `src/Service/CategoryMerger.php` | functional | Liens déplacés sans doublon. Catégories des sources déplacées. Équipe de la cible conservée, ou héritée de l'absorbée. Catégorie absorbée supprimée. Une fusion n'augmente pas le nombre de catégories d'un lien. Fusion d'une catégorie avec elle-même refusée. |
| `src/Service/AiPassRunner.php`, `AiRadarPasses.php` | functional | Plafond de 30, les plus récents d'abord. Élément de réponse manquant : seul ce lien échoue. Erreur de l'IA : passage `failed`, liens intacts. Passage pendant un autre (verrou tenu) : `skipped`. Passage laissé ouvert clos en échec. Passage en file exécuté. Cohérence seulement en manuel, échec de la cohérence noté sans faire échouer le passage. Au plus trois fusions sur 24 h, tous passages confondus. |
| `src/Entity/Link.php` | unit | `applyPreview()` garde une description `Ai`, remplace une description `Page`. `describeByAi()` refuse d'écraser. |
| `src/Repository/AiLinkRepository.php` (`findEligible`) | functional | Liens à classer et liens sans description éligibles. Aperçu attendu exclu. Lien classé avec description exclu. Liens jamais tentés d'abord. Tri, pagination, résumés de catégories. |
| `src/Ai/PlatformLinkAdvisor.php` | unit | Avec `MockPlatformFactory` : la consigne contient les catégories et les liens, la réponse est convertie en DTO, une réponse invalide est rejetée. |
| `src/Schedule.php` | unit | `tests/ScheduleTest.php` étendu : déclenchements à 11 h et 16 h, du lundi au vendredi, heure de Paris. |
| `src/Controller/AdminAiPassController.php` | functional | Lancement par l'admin permanent (message envoyé, message flash). Refus pendant un passage en cours ou en attente. 403 pour un admin non permanent ou un membre. Journal listé et détaillé, « interrompu » affiché. CSRF invalide refusé (renvoi à la connexion). |
| `src/Mcp/RadarCurationTools.php` + `src/Security/McpTokenHandler.php` | functional | 401 sans jeton, avec un mauvais jeton, ou quand le secret est vide. Limiteur après 10 échecs. Outils `start_pass`, `list_eligible_links`, `classify_link`, `merge_categories` et `finish_pass` appelés en JSON-RPC sur `/mcp`, avec leurs effets en base. Écriture sans passage en cours refusée. |
| `src/Service/LinkAnnouncementCard.php`, `templates/link/_card.html.twig` | functional | Marqueur « IA » présent sur la carte et dans l'annonce d'un lien classé par l'IA, absent sinon (`tests/Controller/LinkCardBadgeTest.php` étendu). |
| `tests/E2E/AiPassTest.php` | E2E | Bouton et journal atteints depuis la liste des liens. L'E2E tourne sur le serveur de dev, qui appelle le vrai Ollama : le lancement est couvert par `AdminAiPassControllerTest`. |

**Hors scope tests** :
- Aucun appel réel à Anthropic ni à Ollama en test : l'adaptateur est couvert par `MockPlatformFactory`, et la qualité des classements se juge à l'œil sur le journal (question du pitch tranchée).
- Pas de test de la consigne elle-même, qui relève du réglage et non du code.
- Pas de test de charge de `/mcp` : un seul utilisateur.

## Ordre d'exécution

1. [x] **Dépendances et vérifications préalables**
   - Objectif : installer `symfony/ai-bundle`, les bridges Anthropic et Ollama, et `symfony/mcp-bundle`, avec des versions compatibles avec `symfony/ai-mate ^0.14`. Vérifier que `response_format` est pris en charge par les bridges Anthropic et Ollama (sinon, schéma JSON dans la consigne et décodage validé). Vérifier le transport HTTP du MCP bundle et son exposition dans le test client.
   - Fichiers : `composer.json`, `composer.lock`, `symfony.lock`, `config/bundles.php`, `config/packages/ai.yaml`, `config/packages/mcp.yaml`, `.env*`.
   - Vérification : `symfony console debug:container` liste la plateforme et le serveur MCP. Un appel manuel à Ollama en dev répond.
   - Commitable seule : oui.

2. [x] **Modèle : marqueur du lien et journal des passages**
   - Objectif : `Link` (champ, méthodes, garde de `applyPreview()`), `AiPass` et ses enums, migration générée et relue.
   - Fichiers : `src/Entity/Link.php`, `src/Entity/AiPass.php`, `src/Repository/AiPassRepository.php`, `src/Enum/Type/AiPass*.php`, `migrations/`.
   - Vérification : `symfony console doctrine:schema:validate`, tests unitaires de `Link`.
   - Commitable seule : oui.

3. [x] **Fusion et éligibilité**
   - Objectif : `CategoryMerger`, méthodes de dépôt (`findEligibleForAi`, `findByCategory` côté liens et sources, `remove`).
   - Fichiers : `src/Service/CategoryMerger.php`, `src/Repository/{Link,Source,Category}Repository.php`, tests associés.
   - Vérification : `CategoryMergerTest`, `LinkRepositoryAiTest`.
   - Commitable seule : oui.

4. [x] **Services métier (`AiLinkCurator`, `AiCategoryCurator`, `AiPassJournal`) et `classifyByAi()`**
   - Objectif : les quatre opérations sous leurs règles, journalisées.
   - Fichiers : `src/Service/AiCurator.php`, `src/Service/LinkClassifier.php`, `tests/Service/AiCuratorTest.php`.
   - Vérification : `AiCuratorTest` vert, annonce envoyée au premier classement (transport Chat de test).
   - Commitable seule : oui.

5. [x] **Interfaces d'IA et adaptateurs Symfony AI**
   - Objectif : `LinkAdvisor`, `TaxonomyAdvisor`, DTO validés, implémentations Symfony AI avec consignes en français, fakes de test.
   - Fichiers : `src/Ai/*`, `tests/Ai/*`, `config/services.yaml`, `config/services_test.yaml`.
   - Vérification : `PlatformLinkAdvisorTest`, puis un essai réel en dev sur Ollama avec deux liens.
   - Commitable seule : oui.

6. [x] **Passage Radar : runner, message, planning**
   - Objectif : `AiPassRunner`, `RunAiPass` et son handler, routage async, cron du lundi au vendredi.
   - Fichiers : `src/Service/AiPassRunner.php`, `src/Message/RunAiPass.php`, `src/MessageHandler/RunAiPassHandler.php`, `src/Schedule.php`, `config/packages/messenger.yaml`, tests.
   - Vérification : `AiPassRunnerTest`, `ScheduleTest`, puis un passage réel en dev (`messenger:consume async`) sur Ollama.
   - Commitable seule : oui.

7. [x] **Admin : lancement et journal, marqueurs**
   - Objectif : bouton, pages du journal, onglet, badge « IA » sur la carte et dans l'annonce.
   - Fichiers : `src/Controller/AdminAiPassController.php`, `templates/admin_ai_pass/*`, `templates/admin_link/index.html.twig`, onglets admin, `templates/link/_card.html.twig`, `src/Service/LinkAnnouncementCard.php`, tests.
   - Vérification : `AdminAiPassControllerTest`, `LinkCardBadgeTest`, rendu vérifié dans le navigateur.
   - Commitable seule : oui.

8. [x] **MCP : jeton, pare-feu, outils**
   - Objectif : `/mcp` authentifié, outils branchés sur `AiCurator` et `AiPass` (déclenchement `mcp`).
   - Fichiers : `src/Security/McpTokenHandler.php`, `src/Mcp/RadarCurationTools.php`, `config/packages/security.yaml`, `config/packages/rate_limiter.yaml`, `environments/prod/.env.example`, `tests/Controller/McpEndpointTest.php`.
   - Vérification : `McpEndpointTest`, puis une connexion réelle depuis Claude Code (`claude mcp add --transport http radar https://radar.wip/mcp --header "Authorization: Bearer …"`), avec une passe sur la base de dev.
   - Commitable seule : oui.

9. [x] **E2E et QA finale**
   - Objectif : scénario Playwright, suite complète.
   - Fichiers : `tests/E2E/AiPassTest.php`.
   - Vérification : `make phpunit`, `make playwright`, `make lint` (Mago à zéro finding).
   - Commitable seule : oui.

## Critères de sortie

- [x] Un passage planifié ou manuel sur des fakes classe et décrit au plus 30 liens éligibles, et journalise chaque opération.
- [x] Une description d'origine IA survit à une relance d'aperçu (test unitaire de `applyPreview()`).
- [x] Un lien classé ou décrit par un membre pendant un passage n'est pas modifié par l'IA (test sous verrou).
- [x] Une fusion déplace les liens et les catégories des sources, puis supprime la catégorie absorbée.
- [x] `/mcp` répond 401 sans jeton valide, et ses outils appliquent les mêmes règles qu'un passage Radar.
- [x] Le planning déclenche à 11 h et à 16 h, du lundi au vendredi, heure de Paris.
- [x] La migration est générée par `make:migration`, et `doctrine:schema:validate` est vert.
- [ ] `make phpunit` et `make playwright` sont verts, sans nouvelle régression.
- [x] Mago à zéro finding, sans baseline (`make lint`).
- [x] Sans `ANTHROPIC_API_KEY` ni `RADAR_MCP_TOKEN`, l'application démarre, et aucun lien n'est modifié.

## Risques et mitigations

| Risque | Probabilité | Mitigation |
|---|---|---|
| Versions de Symfony AI (0.x ou 1.0 bêta) incompatibles avec `ai-mate ^0.14`, ou API instable | moyenne | Étape 1 dédiée. Versions épinglées. Adaptateurs isolés derrière `LinkAdvisor` et `TaxonomyAdvisor`, ce qui limite un changement d'API à deux classes. |
| `response_format` non pris en charge par le bridge Anthropic ou Ollama | moyenne | Repli : schéma JSON dans la consigne, puis `json_decode` et validation des DTO. La validation existe dans les deux cas. |
| L'IA renvoie un identifiant de lien inconnu, des catégories en trop ou une description vide | moyenne | Validation par élément : l'élément est rejeté et journalisé en échec, les autres liens passent. |
| Fusion erronée et irréversible | moyenne | Cohérence au lancement manuel seulement, sur Sonnet 5.5. Chaque fusion est journalisée (catégorie absorbée, catégorie cible, liens déplacés). Une catégorie peut être recréée à la main. |
| Fusion concurrente d'un classement en cours | faible | Verrou `categories` pris par la fusion et par tout classement (les clés étrangères SQLite étant inactives, un classement concurrent laisserait sinon une liaison orpheline), plus la transaction de fusion. |
| Nouvelle tentative Messenger qui double un appel payant | faible | Le handler capture les erreurs de la plateforme et clôt le passage. Seule une erreur inattendue remonte, et elle trouve alors le passage déjà `running`, donc ignoré. |
| Fuite ou devinette du jeton MCP | faible | 32 octets aléatoires, comparaison en temps constant, limiteur par IP, HTTPS par Caddy, rotation par changement de `.env` et redéploiement. |
| Coût d'un premier rattrapage | faible | Plafond de 30 par passage avec Haiku 5.5 (quelques milliers de jetons par passage). Le MCP passe par Claude Code, sans coût d'API pour Radar. |
| Ollama absent sur le poste de dev | faible | Le passage se clôt en échec, sans effet. Les tests n'en dépendent pas. |

## Questions ouvertes

- **Modèle Ollama de dev** : options : (a) `qwen3:8b`, (b) `mistral-small`, (c) un autre modèle déjà installé. Recommandé : (a), bon suivi des schémas JSON pour sa taille. → tranché : `qwen3:8b`, déjà installé, fixé dans `.env`.
- **Titres d'exemple envoyés à la cohérence** : options : (a) 5 titres par catégorie, (b) tous les titres. Recommandé : (a), qui suffit à juger un quasi-doublon et borne la consigne. → tranché : (a), `AiTaxonomyPass::SAMPLE_TITLES`.
- **Nom de l'outil d'écriture de passage côté MCP** : `start_pass` / `finish_pass`, ou des noms en français. Recommandé : anglais, convention des outils MCP. → tranché : noms anglais.
