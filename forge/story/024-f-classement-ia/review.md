# Review — L'IA classe les liens « à classer », décrit ceux qui n'ont pas de description et garde les catégories cohérentes

> **But** : juger le diff au regard de l'intention — dire si on commite, et ce qui bloque.
> **Registre** : technique
> **Story** : `forge/story/024-f-classement-ia/`
> **Amont** : `plan.md` + `pitch.md`
> **Diff examiné** : working tree, 34 fichiers modifiés + 42 nouveaux (~2 800 lignes hors `composer.lock`), relu deux fois : par l'auteur, puis par un relecteur indépendant

## Synthèse

- **Bloquants restants** : 0 / 0
- **Importants restants** : 0 / 2
- **Mineurs restants** : 0 / 11
- **Statut** : **PRÊT À COMMITER**

Tous les findings sont corrigés (612 → 618 tests verts, Mago à zéro). Reste la section « Hors review » avant la prod. `/forge:sync`, puis `/forge:commit`.

## Bloquants

_(aucun)_

## Importants

- [x] **[ROBUSTESSE] Des écritures MCP concurrentes sur un même passage perdent des entrées du journal et dépassent le plafond de fusions** — `src/Service/AiPassJournal.php:79` et `src/Service/AiCategoryCurator.php:85`
  - Cause : `AiPass.entries` est un tableau JSON réécrit en entier à chaque flush. FrankenPHP sert en parallèle les appels d'outils que Claude Code lance en parallèle. Dans ce cas, la dernière écriture gagne : des liens classés et annoncés disparaissent du journal, et `finish_pass` rend un bilan faux (règle 24).
  - Deux `merge_categories` simultanés lisent tous deux 2 fusions et passent le plafond. Résultat : 4 fusions irréversibles (règle 18).
  - Corrigé : `session.lock` activé dans `config/packages/mcp.yaml` ; les requêtes d'une même session passent une à une.
- [x] **[BUG] Une catégorie créée par l'IA reste orpheline quand un membre classe le lien pendant l'appel à l'IA** — `src/Service/AiLinkCurator.php:55`
  - Cause : `resolveCategories()` crée la catégorie, l'enregistre et note « catégorie créée » au journal. Tout cela se passe avant `classifyByAi()`, qui seul relit le lien sous verrou. L'appel à l'IA dure jusqu'à 180 s en prod et 600 s en dev : pendant ce temps, un membre a pu classer le lien. On obtient alors une catégorie sans lien ni équipe, et un journal contradictoire (créée, puis lien ignoré).
  - Corrigé : `classifyByAi()` reçoit les noms et un résolveur, qu'il n'appelle qu'après les vérifications, sous le verrou du lien et celui du référentiel. Test `AiLinkCuratorConcurrencyTest`.

## Mineurs

- [x] **[ROBUSTESSE] Un passage tué en plein appel bloque les lancements pendant une heure** — `src/Service/AiPassJournal.php:38`, `src/Controller/AdminAiPassController.php:55`
  - Cause : un déploiement accorde 30 s d'arrêt, moins que le délai de 180 s accordé à Anthropic. Le passage tué reste « En cours », et le bouton répond « Passage en cours » pendant une heure.
  - Or, sous le verrou `ai-pass`, un passage de Radar encore ouvert est forcément mort.
  - Corrigé : `AiRadarPasses::open()` clôt sous le verrou tout passage de Radar encore « en cours » ; le contrôleur teste le verrou (`isBusy()`).
- [x] **[ROBUSTESSE] Une exception pendant la mise en cohérence laisse le passage « en cours »** — `src/Service/AiPassRunner.php:61`
  - Cause : `reorganize()` est hors du `try`.
  - Corrigé : `reorganize()` est dans le même `try` que le classement.
- [x] **[BUG] Un lien peut être enregistré classé et marqué « IA » sans jamais être annoncé** — `src/Service/LinkClassifier.php:93`
  - Cause : si `LinkManager::complete()` lève une exception (envoi Chat, `database is locked`), le lien reste modifié en mémoire. Le flush de `journal->fail()` l'enregistre alors sans `announcedAt`, et il n'est plus éligible (règle 8).
  - Corrigé : `classifyByAi()` relit le lien (`refresh`) avant de relancer toute exception.
- [x] **[ROBUSTESSE] Un double clic sur « Lancer un passage » met deux passages en file** — `src/Controller/AdminAiPassController.php:55`
  - Cause : le contrôleur ne voit que les passages déjà ouverts. On paie alors deux appels à l'IA et on peut faire jusqu'à 6 fusions en quelques minutes.
  - Corrigé : nouveau statut « En attente » ; le clic crée le passage, `RunAiPass` porte son id, et un passage en attente rend le bouton indisponible.
- [x] **[ARCHI] Le plafond de 3 fusions se contourne en ouvrant plusieurs passes MCP** — `src/Mcp/PassTools.php:28`
  - Le compteur vit dans le passage, et `start_pass` est illimité.
  - Corrigé : au plus 3 fusions sur 24 h glissantes, tous passages confondus (`AiPassRepository::countEntriesSince()`). Règle 18 du pitch mise à jour.
- [x] **[ROBUSTESSE] Avec les clés étrangères SQLite inactives, un classement concurrent d'une fusion laisse une ligne `link_category` orpheline** — `src/Service/CategoryMerger.php:30`
  - Le plan supposait l'inverse : « le classement échoue sur ce lien ».
  - Corrigé : verrou `categories` (`LinkLocks::acquireCategories()`), pris par la fusion et par tout classement (membre ou IA), après le verrou du lien.
- [x] **[ROBUSTESSE] Les liens que l'IA ne sait pas compléter repassent en tête à chaque passage et peuvent priver de traitement les liens plus anciens** — `src/Repository/AiLinkRepository.php:25`
  - Constaté en dev : 25 liens sans proposition sur 30.
  - Corrigé : colonne `link.ai_attempted_at` ; les liens jamais tentés passent d'abord. Règle 22 du pitch mise à jour.
- [x] **[PERF] Requêtes en boucle dans un passage** — `src/Ai/PlatformLinkAdvisor.php:56`, `src/Service/AiLinkCurator.php:107`
  - Les catégories de chaque lien sont chargées une par une, soit environ 30 requêtes.
  - `CategoryResolver::find()` relit toutes les catégories pour chaque nom.
  - Corrigé : `findEligible()` précharge les catégories, `CategoryResolver::resolveAll()` lit le référentiel une fois par lien.
- [x] **[ROBUSTESSE] Une relance d'aperçu concurrente peut remplacer une description de l'IA par celle de la page** — `src/MessageHandler/RefreshLinkPreviewHandler.php:29`
  - Cause : le handler n'est pas sous le verrou du lien.
  - Corrigé : `RefreshLinkPreviewHandler` relit le lien et applique l'aperçu sous son verrou (aperçu borné à 10 s).
- [x] **[TEST] Aucun test ne vérifie qu'un renommage n'est pas annoncé** — `tests/Service/AiCategoryCuratorTest.php:15`
  - Corrigé : `testRenamingAnnouncesNothing`.
- [x] **[DOC] Le commentaire du délai d'interruption ne parle que des passages MCP** — `src/Entity/AiPass.php:24`
  - Corrigé.

## Points positifs

- **Priorité à l'humain tenue sous verrou** : `classifyByAi()` relit le lien sous `LinkLocks` et vérifie tout avant de rien modifier. Les tests simulent un classement concurrent par un INSERT direct.
- **L'annonce porte le marqueur et la description** : description, puis catégories, puis annonce, dans cet ordre. `safeText` neutralise le balisage des textes produits par l'IA.
- **Accès MCP fermé par défaut** : le secret est comparé par `hash_equals`, le jeton vide et l'admin vide sont refusés. Un pare-feu sans état, un `access_control` réservé à l'admin permanent et un limiteur placé avant le pare-feu complètent l'ensemble. Le tout est testé jusqu'au 429.
- **Pas de double paiement** : `UnrecoverableMessageHandlingException` empêche Messenger de rejouer un passage.
- **Essai réel en dev** : il a révélé deux problèmes avant la prod, la base d'URL Ollama vide et les fusions agressives. Le plafond de fusions en est sorti.

## Hors review (à vérifier en environnement réel)

- **Connexion réelle de Claude Code à `/mcp`** : seul le client de test a été exercé. Commande :
  ```bash
  claude mcp add --transport http radar https://radar.wip/mcp --header "Authorization: Bearer <jeton>"
  ```
  Prévoir un `RADAR_MCP_TOKEN` dans `.env.local`.
- **Qualité des fusions proposées par Sonnet 5.5 en prod** : vérifier au premier passage manuel, sur le journal.
- **`RichCardTest` (E2E)** : il échoue à cause des liens E2E accumulés dans la base de dev. Le rejouer après `make db-reset`.
- **Prod** : renseigner `ANTHROPIC_API_KEY`, `AI_LINK_MODEL`, `AI_TAXONOMY_MODEL` et `RADAR_MCP_TOKEN` dans `environments/prod/.env`.
- **Base de dev** : la migration a été régénérée (une seule au lieu de deux) ; la table `ai_pass` de dev a été recréée vide.
