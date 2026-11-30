# Report — Filtrer les liens par famille — flux RSS, skills IA et autres — dans le fil comme par MCP

> **But** : garder la trace de ce qui a dérivé entre l'intention et le livré, et de ce qui reste à faire.
> **Registre** : factuel
> **Story** : `forge/story/025-f-familles-liens/`
> **Amont** : `pitch.md` · `plan.md` · `review.md`

## Synthèse

- **Écarts** : 10 — 8 réalignés dans `plan.md`/`pitch.md`, 2 laissés tels quels.
- **Critères** : 17 / 17 atteints, cochés dans `pitch.md` ; 6 / 7 critères de sortie cochés dans `plan.md`.
- **Non livré** : 2 (fixtures de démonstration, vérification `schema:validate` non consignée).
- **Dette** : 3 items, dont 1 critique.

Le découpage du code a suivi les seuils de Mago (objet `FeedQuery`, service `LinkFacetOptions`, délégation par `AiLinkCurator`), et la carte compacte du téléphone ne propose pas le marquage. Reste à vérifier en prod la qualité du tri « skill » de l'IA, mesurée seulement avec le modèle de dev.

## Écarts avec le plan

### Écarts volontaires

| Prévu | Réalisé | Raison | Réaligné dans |
|---|---|---|---|
| `#[MapQueryParameter(name: 'famille')]` dans `PageController` et `CategoryController` | `#[MapQueryString] FeedQuery` porte tous les paramètres du fil | Un sixième ou septième paramètre dépassait le seuil `excessive-parameter-list` de Mago (implémentation, arbitré par l'utilisateur : « refacto ciblé + 1 exclusion ») | `plan.md` §Mécanismes mobilisés, §Périmètre |
| `LinkList::getFamilyOptions()` | `LinkList::getFacets()` délègue à `LinkFacetOptions`, qui calcule toutes les rangées | Seuil `too-many-methods` de Mago sur `LinkList` (implémentation) | `plan.md` §Mécanismes mobilisés, §Périmètre |
| `LinkFilter::withoutFamily()` et `withFamily()` | `withFamily(?LinkFamily)` seul, `null` retire le critère | Une méthode de moins pour le même usage (implémentation) | `plan.md` §Mécanismes mobilisés, §Périmètre |
| `AiLinkPass` appelle `LinkSkillMarker::markByAi()` | `AiLinkPass` et `set_skill` passent par `AiLinkCurator::markSkill()`, qui délègue | Garder `AiLinkPass` sous le seuil de paramètres de Mago (implémentation) | `plan.md` §Périmètre |
| Exclusion de Mago non prévue | `LinkFilter` exclu d'`excessive-parameter-list` dans `mago.toml` ; pragma `@mago-expect` sur `ReadTools::links()` | Objet-valeur à arguments nommés, comme `LinkPreview` ; schéma MCP tiré des paramètres. Le pragma remplace l'exclusion de tout `ReadTools` : review [CONV] corrigé | `plan.md` §Périmètre |
| Tests dans `LinkFilterTest` et `LinkTest` | `LinkFamilyFilterTest` et `LinkFamilyTest` ; `chip()` et `labels()` remontés dans `LinkWebTestCase` | Seuil `too-many-methods` de Mago sur les classes de test (implémentation) | `plan.md` §Périmètre, §Ordre d'exécution |
| Consigne de l'IA : périmètre et exemples | Contre-exemples explicites (dépôt de code applicatif, librairie, framework, article, note de version) et `false` en cas de doute | Premier essai sur Ollama : 5 faux positifs sur 60 liens (implémentation) | `plan.md` §Périmètre |
| Badge et formulaire de marquage sur les deux variantes de carte | Sur la carte compacte du téléphone, « Skill » en texte, sans bouton | Pied de carte masqué sur téléphone (implémentation) ; écart accepté par l'utilisateur en review | `plan.md` §Périmètre, §Impacts transverses ; `pitch.md` §Règles métier (8), §Impacts transverses |
| Test du passage : un lien à examiner traité dans le passage | Le test enchaîne jusqu'à 20 passages | Les liens à compléter passent devant : un lien complet attend son tour derrière ceux des autres tests (implémentation) | — |
| `LinkSkillTest` vérifie qu'un lien de source suivie reste RSS | Vérifié par `LinkFamilyTest`, au niveau de l'entité | La famille RSS se déduit de `source`, aucun marquage ne la touche (implémentation) | — |

### Non implémenté

| Élément prévu | Raison | Action requise |
|---|---|---|
| `fixtures/AppFixtures.php` : `anthropics/skills` marqué skill par un membre | Abandonné : un marquage de membre empêcherait de vérifier l'examen par l'IA sur ce lien (implémentation) | aucune |
| Critère de sortie `doctrine:schema:validate` OK | Non consigné par l'implémentation ni la review ; migration générée par `make:migration` et appliquée en dev, `down()` qui retire les deux colonnes lisible dans le diff | Vérifier au déploiement (dette n°2) |

### Ajouts non prévus

| Élément ajouté | Raison | Réaligné dans |
|---|---|---|
| `src/Search/FeedQuery.php` | Seuil de paramètres de Mago sur les contrôleurs | `plan.md` §Périmètre |
| `src/Search/LinkFacetOptions.php` | Seuil de méthodes de Mago sur `LinkList` | `plan.md` §Périmètre |
| `AiLinkCurator::markSkill()` | Seuil de paramètres de Mago sur `AiLinkPass` | `plan.md` §Périmètre |
| Tests MCP des filtres équipe, type, à classer et des valeurs inconnues | Review [TEST] corrigé | `plan.md` §Périmètre |

## Dette technique identifiée

1. **Qualité du tri « skill » par l'IA non vérifiée avec le modèle de prod** — dès le déploiement, les passages planifiés examinent tous les liens existants (30 par passage, Claude Haiku 5.5) ; avec `qwen3:8b`, une douzaine de dépôts de code sur 89 liens sont marqués à tort. Relire le journal des premiers passages et la page « Skills IA », corriger par les membres ou via `set_skill`. **Critique** au premier passage en prod.
2. **Migration non validée par `doctrine:schema:validate`** — `migrations/Version20261130140913.php` — lancer `symfony console doctrine:schema:validate` et vérifier la migration sur la base de prod.
3. **[UX] Pas de bouton de marquage « skill » sur téléphone** — `templates/link/_card.html.twig:160` — le pied de carte est masqué en mobile, donc le critère « un membre marque un lien depuis sa carte » n'est couvert que sur ordinateur ; seul le mot « Skill » s'affiche. Écart tracé à l'implémentation : à arbitrer (accepter, ou ajouter le bouton à la ligne mobile).

## Leçons apprises

- **Les seuils de Mago dessinent le code des filtres du fil** : ajouter un filtre de plus a imposé un objet de paramètres (`FeedQuery`) et un service de facettes (`LinkFacetOptions`). Le prochain filtre s'ajoute à ces deux classes et à `LinkFilter`, pas aux contrôleurs ni à `LinkList`.
- **Un petit modèle confond « parle de X » et « est un X »** : la consigne de classification doit porter des contre-exemples explicites et une règle de doute, et se vérifier sur la base de dev avant livraison.
- **Changer l'ordre d'éligibilité de l'IA casse les tests qui supposent qu'un lien passe au premier passage** : base de test partagée entre classes, un test doit enchaîner les passages ou utiliser un lien prioritaire.
- **Le scénario E2E modifie la base de dev** : la vidéo `gv0WHhKelSE` reste démarquée par un membre, ce qui la sort de l'examen par l'IA lors des essais suivants.
