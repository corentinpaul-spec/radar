# Review — Filtrer les liens par famille — flux RSS, skills IA et autres — dans le fil comme par MCP

> **But** : juger le diff au regard de l'intention — dire si on commite, et ce qui bloque.
> **Registre** : technique
> **Story** : `forge/story/025-f-familles-liens/`
> **Amont** : `plan.md` + `pitch.md`
> **Diff examiné** : working tree, 32 fichiers modifiés + 14 nouveaux (hors story), ~525 lignes ajoutées et 232 retirées dans les fichiers suivis

## Synthèse

- **Bloquants restants** : 0 / 0
- **Importants restants** : 0 / 0
- **Mineurs restants** : 1 / 3
- **Statut** : **PRÊT À COMMITER**

Le mineur [UX] reste à arbitrer et part en dette sinon ; prochaine étape : `/forge:sync`, puis `/forge:commit`.

## Bloquants

_(aucun)_

## Importants

_(aucun)_

## Mineurs

- [x] **[CONV] `ReadTools` exclu en entier de `excessive-parameter-list`** — `mago.toml:23` — l'exclusion vaut pour tout futur outil du fichier, alors que seul `list_links` en a besoin. Le projet a déjà des pragmas ciblés (`@mago-expect` dans `User.php`, `HtmlParser.php`) : un `@mago-expect lint:excessive-parameter-list` sur `ReadTools::links()` suffit. L'exclusion de `LinkFilter` suit le précédent de `LinkPreview` et peut rester. Corrigé : exclusion retirée, pragma posé sur `links()` (vérifié actif).
- [x] **[TEST] Filtres `team`, `type`, `unclassified` et `categoryId` inconnu de `list_links` non testés via MCP** — `tests/Controller/McpSkillTest.php:55` — seuls `family`, `categoryId` et `query` sont exercés, et seule une famille inconnue est testée en erreur. Ajouter un appel cumulant équipe et type, et les erreurs sur un type, une équipe et une catégorie inconnus. Corrigé : `testTeamTypeAndUnclassifiedFiltersAddUp` et un fournisseur de données pour les quatre valeurs inconnues.
- [ ] **[UX] Pas de bouton de marquage « skill » sur téléphone** — `templates/link/_card.html.twig:160` — le pied de carte est masqué en mobile, donc le critère « un membre marque un lien depuis sa carte » n'est couvert que sur ordinateur ; seul le mot « Skill » s'affiche. Écart tracé à l'implémentation : à arbitrer (accepter, ou ajouter le bouton à la ligne mobile).

## Points positifs

- **Une seule définition des filtres** : `LinkRepository::filtered()` sert le fil, la page d'une catégorie, les compteurs et `list_links` ; les conditions de famille ne sont écrites qu'une fois, et les sous-requêtes `EXISTS` évitent les doublons sous `LIMIT` dans `findFilteredPage()`.
- **Concurrence traitée** : `LinkSkillMarker` relit le lien sous `LinkLocks` avant d'écrire, et le membre gagne toujours, que l'écriture concurrente vienne de Radar ou de Claude Code.
- **Formulaire idempotent et sûr** : l'état voulu est envoyé plutôt qu'une bascule, le jeton CSRF est vérifié, et la redirection 303 n'accepte qu'un `Referer` du même hôte suivi d'un `/`, ce qui écarte `radar.wip.autre-site`.
- **Rétrocompatibilité des adresses** : la redirection 301 de `?type=rss` garde les autres paramètres et la catégorie ; elle est testée sur les deux routes.
- **Journal non noyé** : un « non » au premier examen n'est pas journalisé, ce qui garde lisible le rattrapage de toute la base.

## Hors review (à vérifier en environnement réel)

- Dès le déploiement, les passages planifiés de Radar examinent tous les liens existants (30 par passage, avec Claude Haiku 5.5) en parallèle du rattrapage prévu via Claude Code. Il n'y a pas de conflit, grâce au verrou, mais il faut relire le journal des premiers passages et la page « Skills IA » pour vérifier la qualité du tri avec Haiku : il n'a été mesuré qu'avec `qwen3:8b`, qui marque à tort une douzaine de dépôts de code sur 89 liens.
- Vérifier que la migration `Version20261130140913` passe sur la base de prod (deux `ALTER TABLE ADD COLUMN`, sans reprise).
- `RichCardTest::testLongRepositoryNameStaysClearOfTheTypeBadge` échoue en E2E avant cette story (données de dev, déjà relevé en story 024).
