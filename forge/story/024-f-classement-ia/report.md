# Report — L'IA classe les liens « à classer », décrit ceux qui n'ont pas de description et garde les catégories cohérentes

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/024-f-classement-ia/`
> **Amont** : `pitch.md` · `plan.md` · `review.md`

## Synthèse

- **Écarts** : 10. Tous réalignés dans `plan.md` et, pour 3 d'entre eux, dans `pitch.md`.
- **Critères** : 20 / 20 atteints, cochés dans `pitch.md`. Côté `plan.md`, 9 / 10 critères de sortie.
- **Non livré** : 2 : la suite E2E entièrement verte, et l'essai réel de Claude Code sur `/mcp`.
- **Dette** : 5 items, dont 1 critique.

**Ce qui a dérivé.** Le découpage en services suit les seuils de Mago. La validation se fait par Radar, élément par élément. La review a durci le comportement : file d'attente, verrous, plafond de fusions sur 24 h, priorité aux liens jamais tentés.

**Ce qui reste.** Tout reste à vérifier en conditions réelles : Claude Code branché sur `/mcp`, et des fusions de Sonnet 5.5 sur les données de prod.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| Un service unique `AiCurator` | `AiLinkCurator`, `AiCategoryCurator`, `AiPassJournal`, `AiLinkProposal` | Seuils de Mago (`too-many-methods`, `cyclomatic-complexity`, `excessive-parameter-list`). Consigné par l'implémentation. | `plan.md` §Approche retenue, §Périmètre |
| `AiPassRunner` porte sélection, appel et application | `AiPassRunner`, `AiLinkPass`, `AiTaxonomyPass`, `AiRadarPasses` | Mêmes seuils de Mago | `plan.md` §Approche retenue, §Périmètre |
| Une classe `RadarCurationTools` | `PassTools`, `ReadTools`, `WriteTools`, `McpPasses` | Mêmes seuils de Mago | `plan.md` §Périmètre |
| Requêtes de l'IA dans `LinkRepository` | `AiLinkRepository` dédié | `too-many-methods`. Même découpage existant que `AdminLinkRepository`. | `plan.md` §Périmètre |
| DTO de réponse validés par le Validator, élément par élément | `AiLinkProposal` et les curateurs contrôlent ; les contraintes ne décrivent que le schéma | Le `ValidatorSubscriber` de Symfony AI aurait rejeté toute la réponse pour un seul élément invalide | `plan.md` §Mécanismes mobilisés |
| E2E : lancement, puis lien classé et marqueur « IA » | E2E limité à l'accès au bouton et au journal | L'E2E tourne sur le serveur de dev, qui appelle le vrai Ollama, lent et auteur de fusions. Le lancement est couvert en fonctionnel. | `plan.md` §Périmètre, §Stratégie de test |
| Passage en cours = `AiPass` `running` en base, refus pendant une heure | Verrou `ai-pass` qui fait foi. Statut « En attente » posé au clic, et passage laissé ouvert clos tout de suite | Review [ROBUSTESSE] « passage tué bloquant 1 h » et « double lancement » | `plan.md` §Approche retenue, §Modèle de données ; `pitch.md` §Règles métier (3) |
| Fusions sans plafond | Au plus 3 fusions sur 24 h, tous passages confondus | En dev, `qwen3:8b` a fusionné « Architecture » puis « Agents » dans « IA ». Plafond par passage décidé par l'utilisateur, étendu à 24 h par la review [ARCHI] « plafond contournable par plusieurs passes MCP ». | `plan.md` §Approche retenue ; `pitch.md` §Règles métier (18) |
| Liens éligibles, les plus récents d'abord | Les liens jamais tentés d'abord (`link.ai_attempted_at`), puis les plus récents | Review [ROBUSTESSE] : liens que l'IA ne sait pas compléter repassant en tête (25 sur 30 en dev) | `plan.md` §Modèle de données ; `pitch.md` §Règles métier (22) |
| Catégories résolues avant `classifyByAi()` | Résolues sous le verrou du lien et le verrou `categories` | Review [BUG] « catégorie créée hors verrou » | `plan.md` §Mécanismes mobilisés, §Périmètre |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| Critère de sortie « `make playwright` vert » | `RichCardTest` échoue. Les liens accumulés par les E2E précédents dans la base de dev repoussent les cartes GitHub en page 2. Le code de la story n'est pas en cause. | Dette n° 2 |
| Vérification réelle de l'étape 8 : connexion de Claude Code et passe sur la base de dev | Non faite. Seul le client de test a été exercé (`McpPassTest`). | Dette n° 3 |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| `nyholm/psr7`, `dragonmantank/cron-expression` | Le contrôleur MCP exige une implémentation PSR-7, et `RecurringMessage::cron` exige la bibliothèque de cron | `plan.md` §Périmètre ; `stack.md` |
| Clients HTTP dédiés (Ollama 600 s, Anthropic 180 s) et `endpoint` Ollama obligatoire | Un passage de 30 liens dépasse le délai de 60 s. Un `endpoint` nul donnait une URL de base vide (essai en dev). | `stack.md` §Backend |
| Verrou `categories` | Review [ROBUSTESSE] : clés étrangères SQLite inactives, liaison orpheline possible pendant une fusion | `plan.md` §Mécanismes mobilisés ; `stack.md` |
| Verrou de session MCP (`session.lock`) | Review [ROBUSTESSE] : écritures MCP concurrentes perdant des entrées du journal | `plan.md` §Approche retenue ; `stack.md` |
| Relance d'aperçu sous le verrou du lien | Review [ROBUSTESSE] : une relance concurrente remplaçait une description de l'IA | `plan.md` §Périmètre |
| `LinkAlreadyDescribedException`, `CategoryResolver::resolveAll()`, `Source::replaceCategory()` | Règle 15 (description posée entre-temps), résolution groupée (review [PERF]), fusion des sources | `plan.md` §Périmètre |
| Dossier de verrous propre au test | Un passage en cours en dev bloquait les tests | `plan.md` §Périmètre ; `stack.md` |
| Exclusion de `src/Entity/` de `too-many-methods` dans `mago.toml` | `Link` dépassait le seuil. Même raison que l'exclusion existante de `too-many-properties`. | `plan.md` §Périmètre |

## Dette technique identifiée

1. **Fusions de Sonnet 5.5 non vérifiées sur la prod** — au premier passage manuel, relire le journal. Une fusion ne se défait pas, et `qwen3:8b` a fusionné en dev des catégories distinctes. Le plafond de 3 fusions sur 24 h borne les dégâts sans les empêcher. **Critique** au premier passage manuel en prod.
2. **`RichCardTest` (E2E)** — le rejouer après `make db-reset` sur la base de dev, pour fermer le critère de sortie E2E. Point « Hors review ».
3. **Connexion réelle de Claude Code à `/mcp` non testée** — poser un `RADAR_MCP_TOKEN` dans `.env.local`, puis `claude mcp add --transport http radar https://radar.wip/mcp --header "Authorization: Bearer <jeton>"`. Point « Hors review ».
4. **Variables de prod** — renseigner `ANTHROPIC_API_KEY`, `AI_LINK_MODEL`, `AI_TAXONOMY_MODEL` et `RADAR_MCP_TOKEN` dans `environments/prod/.env`. Sans elles, les passages s'inscrivent en échec et `/mcp` refuse tout. Point « Hors review ».
5. **Renommages sans plafond** — la mise en cohérence applique sans relecture des renommages en nombre illimité, nourris en partie de titres d'articles venus de l'extérieur. Un plafond comme celui des fusions limiterait l'effet d'une injection de consigne. Relevé par la relecture indépendante de la review, hors des findings.

## Leçons apprises

- **Les seuils de Mago dessinent les services** : à 5 dépendances ou à quelques méthodes, un service métier « unique » ne passe pas. Un plan sur une logique riche gagne à prévoir d'emblée des services fins : journal, curateur par objet, orchestrateur.
- **L'E2E tourne sur le serveur de dev, pas en environnement de test** : une action qui appelle un service externe lent ou payant (ici Ollama) ne s'y teste pas. Il faut le prévoir au plan, et couvrir l'action en fonctionnel.
- **SQLite sans clés étrangères actives** : supprimer une entité liée par un ManyToMany demande de sérialiser les écritures concurrentes sur la table de liaison (verrou), faute de cascade.
- **Essayer le vrai modèle tôt** : l'essai sur Ollama a révélé une URL de base vide et des fusions destructrices, invisibles avec les conseillers simulés.
- **Verrous flock partagés entre dev et test** : un même dossier fait dépendre les tests de ce qui tourne en dev. Il faut un dossier par environnement.
