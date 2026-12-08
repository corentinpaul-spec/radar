# Product Backlog — Radar

> Carte des capacités fonctionnelles et backlog priorisé dérivé de `forge/vision.md`.

_Document vivant — enrichi/édité au fil du cycle de vie, refondu lors d'un pivot. Date de dernière mise à jour : 2026-12-08._

## Changelog

Historique des évolutions structurantes (création, enrichissements, éditions ciblées, pivots). Lecture chronologique. Détails fins dans `git log`.

| Date | Nature | Éléments | Motif |
|------|--------|----------|-------|
| 2026-10-29 | Création | — | Backlog initial dérivé de la vision |
| 2026-10-30 | Enrichir | C1.6, C1.7, C1.8, P8, R13, `sources-automatiques` | Sources suivies publiées automatiquement (édition ciblée du principe 4) |
| 2026-10-30 | Éditer | C1.6 | Relève d'une source à la demande, avec antériorité — sync post-livraison de la story 012-f-sources-automatiques |
| 2026-11-02 | Éditer | C1.1, C1.3, C1.6, R4 | Une à trois catégories par lien et par source, complément des catégories d'un lien existant depuis l'alerte de doublon — sync post-livraison de la story 013-f-saisie-categories-ajout |
| 2026-11-02 | Enrichir | C1.9, P1, `extension-navigateur` | Ajout depuis le navigateur par une extension à clé personnelle — sync post-livraison de la story 014-f-extension-navigateur |
| 2026-11-03 | Éditer | C1.8, R2, R13 | Statut admin porté par le compte (fin de la liste d'emails), gestion des comptes et de l'équipe des catégories réservée aux admins — sync post-livraison de la story 015-f-gestion-comptes |
| 2026-11-03 | Enrichir | C3.5, C4.7, `gestion-comptes` | Comptes gérés depuis Radar, équipes sur les comptes et les catégories, sidebar « Mon équipe » — sync post-livraison de la story 015-f-gestion-comptes |
| 2026-11-03 | Éditer | C4.7, `gestion-comptes` | Sidebar « Mon équipe » remplacée par le filtre Équipe de la barre de filtres — sync post-livraison de la story 016-r-cartes-typees |
| 2026-11-04 | Enrichir | C1.10, `telechargement-extension` | Téléchargement de l'extension depuis Radar, procédure d'installation, FAQ et alerte de nouvelle version — sync post-livraison de la story 019-f-telechargement-extension |
| 2026-11-22 | Enrichir | C1.11, C6.3, P1, `app-mobile-installable` | Radar installable sur téléphone, partage Android vers le formulaire d'ajout prérempli, canal d'entrée de chaque ajout — sync post-livraison de la story 021-f-app-mobile-installable |
| 2026-11-29 | Enrichir | C1.12, C3.6, P1, `app-iphone-partage` | Partage en un geste depuis le menu Partager de l'iPhone par une app native, lien « à classer » classé ensuite par tout membre — sync post-livraison de la story 022-f-app-iphone-partage |
| 2026-11-29 | Éditer | C6.3, R4, R5, R7 | Exception du partage iPhone : un lien peut naître sans catégorie, il est annoncé à son premier classement ; canal « app iPhone » — sync post-livraison de la story 022-f-app-iphone-partage |
| 2026-11-29 | Enrichir | C1.13, `vue-admin-liens` | Liste d'administration des liens (état, filtres, tri, suppression multiple) et provenance de la description, réservées à l'admin permanent — sync post-livraison de la story 023-f-vue-admin-liens |
| 2026-11-29 | Éditer | C1.8, R13 | Gestion des comptes réservée à l'admin permanent, fin du verrou « soi-même » ; les admins par statut gardent sources, équipe des catégories, suppression et relance depuis la carte — sync post-livraison de la story 023-f-vue-admin-liens |
| 2026-11-29 | Enrichir | C2.6, C3.7, C3.8, R14, P1, P5, `classement-ia` | L'IA classe les liens « à classer », décrit les liens sans description et, à la demande de l'admin permanent, met les catégories en cohérence — éditions de la vision du 2026-11-29, story 024-f-classement-ia |
| 2026-11-29 | Éditer | R2, R4, R5, R13 | L'IA comme acteur du classement : premier classement d'un lien « à classer », renommage et fusion à la demande de l'admin permanent — éditions de la vision du 2026-11-29 |
| 2026-11-30 | Éditer | C3.8 | Mise en cohérence aussi depuis Claude Code (accès MCP par jeton) et plafond de trois fusions par 24 h — sync post-livraison de la story 024-f-classement-ia |
| 2026-11-30 | Enrichir | C4.8, `familles-liens` | Filtre par famille (flux RSS, skills IA, autres) cumulé aux autres filtres, marquage des skills par les membres et l'IA, accès par MCP — sync post-livraison de la story 025-f-familles-liens |
| 2026-12-02 | Enrichir | C5.1, C5.3, `channels-annonce` | Channels Google Chat déclarés dans Radar par les admins : channel par défaut permanent, channel dédié aux flux RSS ou à un type de source, plus de DSN en configuration — sync post-livraison de la story 026-f-espaces-annonce-chat |
| 2026-12-08 | Enrichir | C4.9, C5.4, `votes-liens` | « J'aime » anonyme sur les liens, tri « Plus appréciés » cumulé aux filtres, top 5 hebdo facultatif dans Google Chat le lundi à 10 h — sync post-livraison de la story 028-f-votes-liens |

## Domaines fonctionnels

| # | Domaine | Résumé en une ligne |
|---|---------|---------------------|
| D1 | Contribution | Ajouter un lien en moins de 15 secondes, y compris la reprise sélective de l'historique Chat |
| D2 | Cartes | Rendre chaque lien lisible sans clic, quelle que soit la source |
| D3 | Classement | Classer les liens par besoin, collectivement et sans curateur |
| D4 | Exploration | Retrouver un lien par besoin ou par mot, et découvrir les nouveautés |
| D5 | Diffusion Chat | Annoncer chaque ajout dans Google Chat, où la discussion continue |
| D6 | Mesure | Mesurer en volumes agrégés si l'équipe retrouve ses liens anciens |

## Capacités

### D1 — Contribution

- **C1.1** — Un membre peut ajouter un lien en collant son URL et en choisissant une à trois catégories, en moins de 15 secondes.
- **C1.2** — Un membre peut joindre à son lien une phrase de contexte facultative (pour dire pourquoi c'est utile).
- **C1.3** — Le système peut signaler qu'un lien existe déjà, renvoyer vers sa carte et proposer d'y ajouter les catégories choisies, dans la limite de trois (pour éviter deux cartes classées différemment).
- **C1.4** — Un contributeur peut reprendre un lien de l'historique Chat en conservant sa date et son posteur d'origine (pour amorcer la base avant l'ouverture).
- **C1.5** — Le posteur peut corriger le contexte de son lien ou retirer ce lien.
- **C1.6** — Un admin peut enregistrer ou retirer une source (flux RSS ou Atom) avec une à trois catégories, consulter son état de relève et la relever à la demande (en reprenant au besoin les articles des dernières heures).
- **C1.7** — Le système peut publier automatiquement, avec les catégories de la source et un marqueur « auto », chaque nouvel article d'une source suivie.
- **C1.8** — L'admin permanent peut créer un compte (email, équipe, mot de passe provisoire), le modifier, le désactiver puis le réactiver, et lui donner ou retirer le statut admin (pour ouvrir Radar à un collègue et partager l'administration sans passer par le serveur, en gardant seul la main sur les comptes).
- **C1.9** — Un membre peut ajouter la page qu'il lit depuis son navigateur (icône ou clic droit), avec les mêmes règles qu'un ajout dans Radar, grâce à une clé personnelle limitée à l'ajout, révocable et expirant après 90 jours sans usage.
- **C1.10** — Un membre peut télécharger l'extension depuis Radar, suivre sa procédure d'installation, consulter une FAQ et être prévenu dans la bulle qu'une nouvelle version est disponible.
- **C1.11** — Un membre peut installer Radar sur l'écran d'accueil de son téléphone (Android ou iPhone) et, sur Android, y partager un lien depuis n'importe quelle app : le formulaire d'ajout s'ouvre avec le lien prérempli, aux mêmes règles qu'un ajout dans Radar.
- **C1.12** — Un membre peut envoyer un lien dans Radar en un geste depuis le menu Partager de n'importe quelle app de son iPhone, grâce à une app native installée hors App Store et à sa clé personnelle : le lien arrive « à classer », sans catégorie ni ouverture de Radar.
- **C1.13** — L'admin permanent peut parcourir tous les liens et voir pour chacun son annonce, ses catégories, sa description et sa provenance (page, IA, saisie à la main), son contexte, son origine et l'état de son aperçu, les filtrer et les trier, et en supprimer une sélection (pour garder une base fiable).

### D2 — Cartes

- **C2.1** — Le système peut construire l'aperçu d'un lien (titre, visuel, description) à partir de ce que la source expose.
- **C2.2** — Le système peut adapter la carte au type de source : dépôt GitHub, vidéo YouTube, post ou compte X, image, article.
- **C2.3** — Le système peut afficher une carte de repli soignée quand la source ne fournit pas d'aperçu.
- **C2.4** — Un membre peut lire sur la carte le type de source, le posteur, la date et les catégories sans cliquer (pour décider si le lien vaut le clic).
- **C2.5** — Un membre peut relancer l'aperçu d'un lien dont l'enrichissement a échoué ou vieilli.
- **C2.6** — Le système peut écrire par IA une phrase de description en français pour un lien qui n'en a pas, sans jamais remplacer une description existante ; la carte la signale « IA ».

### D3 — Classement

- **C3.1** — Un membre peut créer une catégorie-besoin au moment de l'ajout, quand aucune ne convient.
- **C3.2** — Un membre peut reclasser n'importe quel lien ou lui ajouter une catégorie.
- **C3.3** — Un membre peut décrire en une phrase le besoin que couvre une catégorie (pour que chacun classe de la même façon).
- **C3.4** — Un membre peut renommer une catégorie ou en fusionner deux quasi-doublons.
- **C3.5** — Le système peut attribuer à une nouvelle catégorie l'équipe de son créateur (Développement, Produit, QA ou Management) ; un admin peut la changer ou la retirer.
- **C3.6** — Un membre peut repérer les liens « à classer » (badge sur la carte, filtre du fil) et classer l'un d'eux avec une à trois catégories, existantes ou créées sur le moment ; le lien est alors annoncé dans Chat.
- **C3.7** — Le système peut classer par IA, deux fois par jour ou à la demande de l'admin permanent, les liens « à classer » dans une à trois catégories, existantes ou créées par l'IA (sans équipe) quand aucune ne convient ; le lien est alors annoncé dans Chat avec un marqueur « IA ».
- **C3.8** — L'admin permanent peut lancer à la demande la mise en cohérence des catégories par l'IA (renommage, fusion de quasi-doublons, appliqués directement, au plus trois fusions par 24 h) depuis l'administration ou depuis Claude Code par un accès MCP protégé, et consulter le journal de chaque passage de l'IA.

### D4 — Exploration

- **C4.1** — Un membre peut parcourir les liens d'une catégorie-besoin.
- **C4.2** — Un membre peut rechercher par mot dans les titres, descriptions, contextes et catégories.
- **C4.3** — Un membre peut ouvrir le lien d'origine depuis sa carte.
- **C4.4** — Un membre peut consulter le fil des derniers liens ajoutés.
- **C4.5** — Un membre peut filtrer les liens par type de source (vidéos, dépôts, articles…).
- **C4.6** — Un membre peut voir ce qui a été ajouté depuis sa dernière visite.
- **C4.7** — Un membre peut filtrer le fil par équipe (un lien en fait partie si l'une de ses catégories a cette équipe) et ne voir alors que les catégories de cette équipe.
- **C4.8** — Un membre peut filtrer les liens par famille (flux RSS, skills IA, autres), en cumul avec les autres filtres, et marquer ou démarquer un lien comme skill ; l'IA examine chaque lien une fois sans revenir sur la décision d'un membre, et l'admin permanent marque et liste les liens filtrés depuis Claude Code (MCP).
- **C4.9** — Un membre peut aimer un lien qu'il n'a pas posté, ou retirer son « j'aime », voir sur chaque carte le nombre de « j'aime » sans savoir qui a aimé (R9), et trier le fil par « Plus appréciés » en cumul avec la recherche et les filtres.

### D5 — Diffusion Chat

- **C5.1** — Le système peut annoncer chaque nouveau lien dans un channel Google Chat, choisi par le routage (C5.3) (titre, catégories, posteur, contexte).
- **C5.2** — Un membre peut ouvrir la carte Radar depuis l'annonce, là où le lien est classé et retrouvable.
- **C5.3** — Un admin peut déclarer les channels Google Chat dans Radar et router les annonces : un channel par défaut, permanent et référent, et au besoin un channel dédié aux flux RSS ou à un type de source ; il teste chaque channel depuis Radar.
- **C5.4** — Un admin peut activer, dans le channel de son choix, l'envoi chaque lundi à 10 h des cinq liens de la semaine précédente les plus aimés, sans nom de posteur ni de votant ; rien ne part si aucun lien n'a de « j'aime ».

### D6 — Mesure

- **C6.1** — Le système peut enregistrer chaque ouverture d'un lien d'origine avec l'âge du lien à ce moment-là.
- **C6.2** — L'équipe peut consulter les indicateurs agrégés du mois : liens de plus de 30 jours rouverts, visiteurs distincts, contributeurs distincts.
- **C6.3** — Le système peut retenir par quel canal chaque nouveau lien est entré (Radar, extension, partage mobile, app iPhone), lu seulement en volumes agrégés (R9).

## Parcours utilisateurs principaux

### P1 — Partager une trouvaille

- **Acteur** : tout contributeur (développeur, producteur, QA, manager).
- **Déclencheur** : il tombe sur un lien utile.
- **Étapes** : C1.1, C1.9 depuis le navigateur ou C1.11 depuis le téléphone (+ C3.1 si aucune catégorie ne convient), ou C1.12 depuis l'app iPhone sans catégorie, puis C3.6 par n'importe quel membre ou C3.7 par l'IA → C1.3 si le lien existe déjà → C1.2 → C2.1 / C2.2 / C2.3 → C5.1.
- **État final** : le lien est classé, sa carte est enrichie et l'annonce est postée dans Chat.
- **Fréquence** : 5 à 20 fois par semaine.

### P2 — Retrouver pour décider

- **Acteur** : le développeur face à un choix technique (utilisateur principal).
- **Déclencheur** : « on avait vu un truc là-dessus… ».
- **Étapes** : C4.1 ou C4.2 → C4.5 → C2.4 → C4.3 → C6.1.
- **État final** : un lien ancien est rouvert et sert la décision (North Star).
- **Fréquence** : cible de 20 liens anciens rouverts par mois à 6 mois, 40 à 1 an.

### P3 — Rebondir sur une annonce

- **Acteur** : tout membre.
- **Déclencheur** : une annonce Radar apparaît dans Google Chat.
- **Étapes** : C5.1 → C5.2 → C2.4 → C4.3, ou C3.2 si le lien est mal classé.
- **État final** : le lien est lu ou mieux classé ; la discussion continue dans Chat.
- **Fréquence** : à chaque ajout.

### P4 — Faire le tour des nouveautés

- **Acteur** : tout membre.
- **Déclencheur** : visite spontanée de Radar.
- **Étapes** : C4.6 ou C4.4 → C2.4 → C4.3.
- **État final** : le membre a rattrapé ce que l'équipe a partagé.
- **Fréquence** : environ une fois par semaine et par personne.

### P5 — Entretenir le classement

- **Acteur** : tout membre ; l'IA, à la demande de l'admin permanent.
- **Déclencheur** : un lien mal classé ou deux catégories quasi-doublons.
- **Étapes** : C3.2 → C3.3 → C3.4, ou C3.8.
- **État final** : les catégories restent cohérentes (hypothèse 3 de la vision).
- **Fréquence** : quelques fois par mois.

### P6 — Amorcer la base

- **Acteur** : les contributeurs habituels.
- **Déclencheur** : avant l'ouverture à toute l'organisation.
- **Étapes** : C3.1 → C1.4 → C1.3 si le lien a déjà été repris → C3.3.
- **État final** : 50 à 100 liens classés ; la première recherche par besoin trouve déjà quelque chose et les catégories sont éprouvées.
- **Fréquence** : une fois.

### P7 — Suivre la North Star

- **Acteur** : le porteur du projet.
- **Déclencheur** : début de mois.
- **Étapes** : C6.2.
- **État final** : les seuils et le signal d'arrêt sont évalués.
- **Fréquence** : une fois par mois.

### P8 — Suivre une source

- **Acteur** : un admin.
- **Déclencheur** : une source publie régulièrement des articles utiles à l'équipe (blog, notes de version).
- **Étapes** : C1.6 → C1.7 → C2.1 / C2.2 → C5.1.
- **État final** : chaque nouvel article de la source entre dans Radar, classé, et est annoncé dans Chat.
- **Fréquence** : quelques sources au total ; chacune publie de quelques articles par semaine à quelques-uns par jour.

## Règles métier transverses

### Permissions et rôles

- **R1 — Interne** : rien n'est visible sans être connecté comme membre de l'organisation.
- **R2 — Pas de curateur** : tous les membres ont les mêmes droits pour ajouter, classer, reclasser, créer, renommer ou fusionner une catégorie. Seul l'admin change l'équipe d'une catégorie (R13). Exception : à la demande de l'admin permanent, l'IA renomme ou fusionne des catégories, et chaque passage est journalisé (R14).
- **R3 — Attribution** : chaque lien porte son posteur, affiché sur la carte.
- **R12 — Retrait réservé au posteur** : seul le posteur corrige ou retire son lien ; un lien problématique se signale au posteur dans Chat.
- **R13 — Admins** : seuls les admins (comptes au statut admin, plus un admin permanent par configuration que l'interface ne peut ni désactiver ni priver du statut) gèrent les sources et l'équipe des catégories, et suppriment un lien ou relancent son annonce depuis sa carte ; ce sont les seules exceptions à R2. Seul l'admin permanent gère les comptes et la liste d'administration des liens, avec sa suppression multiple, ainsi que le lancement à la demande des passages de l'IA et leur journal. Les liens des sources ont pour posteur le compte système « Radar » (R3).

### Workflows et états

- **R4 — Toujours classé** : un lien naît avec une à trois catégories et n'en a jamais zéro ; on peut en ajouter après coup. Seule exception : un lien partagé depuis l'app iPhone naît sans catégorie, signalé « à classer », jusqu'à ce qu'un membre ou l'IA le classe.
- **R5 — Une seule annonce** : un lien est annoncé une fois, à son ajout, ou à son premier classement, par un membre ou par l'IA, s'il est arrivé « à classer » ; un lien jamais classé n'est jamais annoncé. Reclassements, corrections et descriptions ajoutées par l'IA ne sont pas annoncés, et les liens d'amorçage ne le sont jamais.

### Contraintes de gestion

- **R6 — Unicité** : un même lien n'existe qu'une fois dans Radar.
- **R7 — Ajout minimal** : seuls l'URL et une catégorie sont obligatoires (l'URL seule pour le partage depuis l'app iPhone) ; aucune feature n'ajoute de champ obligatoire à l'ajout (principe 1).
- **R8 — Tout est partagé** : pas de collection privée et pas de fil de commentaires (anti-objectifs).
- **R9 — Mesure agrégée** : les indicateurs sont des volumes ; aucune vue « qui a contribué combien » (anti-objectif « outil de reporting »).
- **R14 — Borne de l'IA** : l'IA ne comble que ce qui manque (catégories d'un lien « à classer », description absente) et, à la demande de l'admin permanent, met le référentiel de catégories en cohérence. Elle ne retire pas à un lien une catégorie posée par un membre (hors fusion), et ne touche ni au contexte du posteur ni à une description saisie à la main.

### Exigences réglementaires

- Aucune exigence identifiée : outil strictement interne.

### Conventions transverses

- **R10 — Date d'origine** : l'âge d'un lien se compte depuis sa date d'origine ; un lien d'amorçage repris de Chat compte comme ancien pour la North Star.
- **R11 — Langue et heure** : interface en français, dates à l'heure de Paris.

## Backlog priorisé

> Les cases sont **dérivées** de `forge/story/*/metadata.json` (champ `backlog` + `delivery`) — ne les coche pas à la main, la prochaine passe les recalculerait. Une case est cochée quand la story est **livrée** (`delivery.commit` renseigné) ; les états intermédiaires se lisent sur la ligne « Story ».

### MVP — Lancement initial · `9/9 livrées`

- [x] `ajout-lien` — Permettre à un membre d'ajouter un lien en moins de 15 secondes (URL, une ou deux catégories existantes ou nouvelles, contexte facultatif) pour que la veille entre dans Radar plutôt que dans Chat.
  - Story `002-f-ajout-lien` · **livrée** v0.2.0
  - C1.1, C1.2, C3.1 · P1, P6 · dép. — · Vision : principe 1 / signal d'arrêt « ajout trop coûteux »
- [x] `carte-apercu` — Permettre à un membre de juger un lien sans cliquer grâce à une carte (aperçu générique, type de source, posteur, date, catégories) et à une carte de repli soignée.
  - Story `003-f-carte-apercu` · **livrée** v0.2.0
  - C2.1, C2.3, C2.4 · P1, P2, P3, P4 · dép. `ajout-lien` · Vision : principe 2 / risque « sources fermées aux aperçus »
- [x] `doublon-lien` — Permettre à un membre d'être averti qu'un lien existe déjà et d'atteindre sa carte pour éviter deux cartes classées différemment.
  - Story `004-f-doublon-lien` · **livrée** v0.2.0
  - C1.3 · P1, P6 · dép. `ajout-lien` · Vision : hypothèse 3 / règle R6
- [x] `amorcage-historique` — Permettre aux contributeurs habituels de reprendre un lien de l'historique Chat avec sa date et son posteur d'origine, sans annonce, pour amorcer la base avant l'ouverture.
  - Story `005-f-amorcage-historique` · **livrée** v0.2.0
  - C1.4 · P6 · dép. `ajout-lien` · Vision : horizon 3-6 mois (amorçage) / anti-objectif « importer tout l'historique »
- [x] `exploration-categories` — Permettre à un membre de parcourir les liens d'une catégorie-besoin et d'ouvrir le lien d'origine pour retrouver ce que l'équipe a repéré sur un sujet.
  - Story `006-f-exploration-categories` · **livrée** v0.2.0
  - C4.1, C4.3 · P2 · dép. `carte-apercu` · Vision : problème central / principe 3
- [x] `recherche-mot-cle` — Permettre à un membre de rechercher par mot dans les titres, descriptions, contextes et catégories pour retrouver un lien dont il se souvient vaguement.
  - Story `007-f-recherche-mot-cle` · **livrée** v0.2.0
  - C4.2 · P2 · dép. `carte-apercu` · Vision : problème central / audience principale
- [x] `annonce-google-chat` — Permettre à l'équipe de voir chaque nouveau lien annoncé dans Google Chat, avec un accès direct à sa carte Radar, pour que Chat reste le haut-parleur.
  - Story `008-f-annonce-google-chat` · **livrée** v0.2.0
  - C5.1, C5.2 · P1, P3 · dép. `ajout-lien` · Vision : principe 4 / risque « webhooks bloqués »
- [x] `mesure-clics-sortants` — Permettre à l'équipe de compter chaque ouverture de lien avec l'âge du lien pour mesurer la North Star dès le lancement.
  - Story `009-f-mesure-clics-sortants` · **livrée** v0.2.0
  - C6.1 · P2 · dép. `exploration-categories` · Vision : North Star
- [x] `fil-derniers-ajouts` — Permettre à un membre de consulter le fil des derniers liens ajoutés pour nourrir la curiosité au quotidien.
  - Story `010-f-fil-derniers-ajouts` · **livrée** v0.2.0
  - C4.4 · P4 · dép. `carte-apercu` · Vision : « la curiosité est le moteur de l'usage »

### V2 — Court terme post-lancement · `9/20 livrées`

- [ ] `indicateurs-mensuels` — Permettre au porteur du projet de consulter les indicateurs agrégés du mois pour évaluer les seuils et le signal d'arrêt à 3 mois.
  - Pas encore cadrée
  - C6.2 · P7 · dép. `mesure-clics-sortants` · Vision : seuils / signal d'arrêt / règle R9
- [ ] `reclassement-collectif` — Permettre à un membre de reclasser n'importe quel lien ou de lui ajouter une catégorie pour que le classement reste collectif.
  - Pas encore cadrée
  - C3.2 · P3, P5 · dép. `ajout-lien` · Vision : principe 5
- [ ] `fusion-categories` — Permettre à un membre de renommer une catégorie ou d'en fusionner deux quasi-doublons pour garder un classement cohérent.
  - Pas encore cadrée
  - C3.4 · P5 · dép. `reclassement-collectif` · Vision : hypothèse 3 / principe 3
- [ ] `description-categorie` — Permettre à un membre de décrire le besoin couvert par une catégorie pour que chacun classe de la même façon.
  - Pas encore cadrée
  - C3.3 · P5, P6 · dép. `ajout-lien` · Vision : principe 3 / hypothèse 3
- [x] `cartes-par-source` — Permettre à un membre de lire une carte adaptée à la source (dépôt GitHub, vidéo YouTube, post ou compte X, image, article) pour juger un lien d'un coup d'œil.
  - Story `011-f-cartes-par-source` · **livrée** v0.5.0
  - C2.2 · P1, P2, P3, P4 · dép. `carte-apercu` · Vision : principe 2
- [ ] `relance-apercu` — Permettre à un membre de relancer l'aperçu d'un lien dont l'enrichissement a échoué ou vieilli pour rattraper une carte dégradée.
  - Pas encore cadrée
  - C2.5 · P1 · dép. `carte-apercu` · Vision : principe 2 / risque « sources fermées aux aperçus »
- [ ] `correction-retrait-lien` — Permettre au posteur de corriger le contexte de son lien ou de le retirer pour garder une base fiable.
  - Pas encore cadrée
  - C1.5 · P1 · dép. `ajout-lien` · Vision : règle R12
- [ ] `filtre-type-source` — Permettre à un membre de filtrer les liens par type de source pour cibler vidéos, dépôts ou articles.
  - Pas encore cadrée
  - C4.5 · P2 · dép. `cartes-par-source` · Vision : problème central
- [ ] `nouveautes-depuis-derniere-visite` — Permettre à un membre de voir ce qui a été ajouté depuis sa dernière visite pour rattraper la veille sans tout relire.
  - Pas encore cadrée
  - C4.6 · P4 · dép. `fil-derniers-ajouts` · Vision : « la curiosité est le moteur de l'usage »
- [x] `sources-automatiques` — Permettre à un admin de faire suivre une source (flux RSS ou Atom) dont chaque nouvel article est publié automatiquement, classé et annoncé, pour que la veille des sources suivies entre dans Radar sans effort.
  - Story `012-f-sources-automatiques` · **livrée** v0.7.0
  - C1.6, C1.7, C1.8 · P8 · dép. `cartes-par-source`, `annonce-google-chat` · Vision : principe 4 (édition ciblée du 2026-10-30)
- [x] `extension-navigateur` — Permettre à un membre d'ajouter la page qu'il lit depuis son navigateur (icône ou clic droit), avec une clé personnelle limitée à l'ajout, pour que partager dans Radar coûte moins qu'un post Chat.
  - Story `014-f-extension-navigateur` · **livrée** v0.9.0
  - C1.9 · P1 · dép. `ajout-lien`, `doublon-lien` · Vision : principe 1 / signal d'arrêt « ajout trop coûteux »
- [x] `gestion-comptes` — Permettre à un admin de gérer les comptes et les équipes depuis Radar, et à chaque membre de filtrer le fil par équipe, pour ouvrir Radar aux métiers non-développeurs.
  - Story `015-f-gestion-comptes` · **livrée** v0.10.0
  - C1.8, C3.5, C4.7 · P2 · dép. `exploration-categories` · Vision : utilisateurs secondaires / seuil à 1 an « 3 contributeurs non-développeurs »
- [x] `telechargement-extension` — Permettre à un membre de télécharger et d'installer l'extension depuis Radar, avec une FAQ sur la même page et une alerte de nouvelle version, pour s'équiper sans dépendre du Chrome Web Store.
  - Story `019-f-telechargement-extension` · **livrée** v1.3.0
  - C1.10 · P1 · dép. `extension-navigateur` · Vision : principe 1 / signal d'arrêt « ajout trop coûteux »
- [x] `app-mobile-installable` — Permettre à un membre d'installer Radar sur son téléphone et, sur Android, d'y partager un lien depuis n'importe quelle app, pour que capter une trouvaille sur mobile coûte moins qu'un post Chat.
  - Story `021-f-app-mobile-installable` · **livrée** v1.5.0
  - C1.11, C6.3 · P1, P7 · dép. `ajout-lien`, `doublon-lien` · Vision : principe 1 / hypothèse 2
- [x] `app-iphone-partage` — Permettre au porteur du projet d'envoyer un lien dans Radar en un geste depuis le menu Partager de son iPhone, et à tout membre de classer ensuite les liens arrivés « à classer », pour que capter une trouvaille sur iPhone coûte autant qu'un partage vers Chat.
  - Story `022-f-app-iphone-partage` · **livrée** v1.6.0
  - C1.12, C3.6, C6.3 · P1 · dép. `extension-navigateur`, `app-mobile-installable` · Vision : principes 4 et 5 (édition du 2026-11-29) / hypothèses 2 et 4
- [x] `vue-admin-liens` — Permettre à l'admin permanent de juger d'un coup d'œil l'état de tous les liens, de les filtrer, les trier et d'en supprimer une sélection, et lui réserver la gestion des comptes, pour garder une base fiable et la main sur qui administre.
  - Story `023-f-vue-admin-liens` · **livrée** v1.7.0
  - C1.8, C1.13 · — · dép. `gestion-comptes` · Vision : problème central (retrouver des mois plus tard) / hypothèse 4
- [x] `classement-ia` — Permettre à l'IA de classer les liens « à classer », de décrire les liens sans description et, à la demande de l'admin permanent, de remettre les catégories en cohérence, pour que chaque lien soit retrouvable par besoin sans attendre un collègue.
  - Story `024-f-classement-ia` · **livrée** v1.7.0
  - C2.6, C3.7, C3.8 · P1, P5 · dép. `app-iphone-partage`, `vue-admin-liens` · Vision : principes 4 et 5 (éditions du 2026-11-29) / hypothèses 3 et 4
- [ ] `familles-liens` — Permettre à un membre de filtrer les liens par famille (flux RSS, skills IA, autres) en cumul avec les autres filtres, et de marquer les skills avec l'IA, aussi depuis Claude Code, pour retrouver d'un geste les skills repérées et isoler ou écarter ce qui vient des flux.
  - Story `025-f-familles-liens` · **clôture en cours**
  - C4.8 · P2 · dép. `sources-automatiques`, `classement-ia` · Vision : problème central / principe 5 / anti-objectif IA (édition du 2026-11-30)
- [ ] `channels-annonce` — Permettre à un admin de déclarer les channels Google Chat dans Radar et de router les annonces (channel par défaut, flux RSS, type de source) pour que le flot des sources suivies ne noie pas les trouvailles des collègues.
  - Story `026-f-espaces-annonce-chat` · **clôture en cours**
  - C5.3 · P1, P3, P8 · dép. `annonce-google-chat`, `sources-automatiques` · Vision : principe 4 / « la curiosité est le moteur de l'usage »
- [ ] `votes-liens` — Permettre à un membre d'aimer un lien, de trier le fil par « Plus appréciés » et, si un admin l'active, de recevoir chaque lundi dans Google Chat le top 5 de la semaine, pour que l'avis collectif fasse remonter les liens utiles.
  - Story `028-f-votes-liens` · **clôture en cours**
  - C4.9, C5.4 · P2, P4 · dép. `fil-derniers-ajouts`, `channels-annonce` · Vision : problème central / principe 4 / règle R9

### V3 — Long terme

_Vide volontairement : la vision ne fixe pas d'horizon à 3 ans et refuse le radar techno avant le seuil à 1 an._

## Couverture

_(dérivé — recalculé à chaque passe, ne pas maintenir à la main)_

### Capacités par horizon

- **MVP** — livrées : C1.1, C1.2, C1.3, C1.4, C2.1, C2.3, C2.4, C3.1, C4.1, C4.2, C4.3, C4.4, C5.1, C5.2, C6.1 · planifiées : —
- **V2** — livrées : C1.6, C1.7, C1.8, C1.9, C1.10, C1.11, C1.12, C1.13, C2.2, C2.6, C3.5, C3.6, C3.7, C3.8, C4.7, C6.3 · planifiées : C1.5, C2.5, C3.2, C3.3, C3.4, C4.5, C4.6, C4.8, C4.9, C5.3, C5.4, C6.2
- **V3** — livrées : — · planifiées : —

### Capacités non couvertes (à challenger)

- Aucune.

### Parcours supportés

- **P1** : entièrement supporté en MVP ; cartes par source (C2.2), ajout depuis le navigateur (C1.9) et téléchargement de l'extension (C1.10) livrés en V2 ; installation mobile et partage Android (C1.11) livrés en V2 ; partage depuis l'app iPhone (C1.12, puis classement C3.6) livré en V2 ; classement par l'IA (C3.7) et description par l'IA (C2.6) livrés en V2.
- **P2** : entièrement supporté en MVP ; filtre par équipe (C4.7) livré en V2 (filtre par type de source C4.5, filtre par famille C4.8 et tri « Plus appréciés » C4.9 planifiés en V2).
- **P3** : partiellement supporté en MVP (reclassement C3.2 reporté en V2).
- **P4** : entièrement supporté en MVP via le fil C4.4 (C4.6 et top hebdo C5.4 en V2).
- **P5** : non supporté en MVP ; mise en cohérence par l'IA (C3.8) livrée en V2 (C3.2, C3.3, C3.4 planifiés en V2).
- **P6** : entièrement supporté en MVP (description de catégorie C3.3 reportée en V2).
- **P7** : non supporté en MVP (C6.2 en V2) ; les données sont collectées dès le MVP par C6.1.
- **P8** : non supporté en MVP ; sources suivies (C1.6, C1.7, C1.8) livrées en V2.

## Notes pour `/feature-pitch`

- `annonce-google-chat` : vérifier auprès de l'administrateur Workspace que les webhooks entrants sont autorisés sur l'espace, avant tout cadrage (risque externe de la vision).
- `indicateurs-mensuels` doit être livré avant la revue à 3 mois : c'est elle qui évalue le signal d'arrêt « moins de 5 contributeurs distincts par mois ».
- Deux indicateurs restent hors outil, comptés à la main : les contributeurs non-développeurs (seuil à 1 an) et la part de liens de veille encore postés directement dans Chat (signal d'arrêt).
- `ajout-lien` : la création de catégorie se fait dans le formulaire d'ajout ; les doublons de catégories se corrigent ensuite par fusion (`fusion-categories`).
- `amorcage-historique` : plusieurs contributeurs risquent de reprendre les mêmes « meilleurs liens » — `doublon-lien` doit être livré avant l'amorçage.
- `carte-apercu` : X/Twitter restreint l'accès anonyme aux métadonnées ; la carte de repli est le cas nominal pour cette source au lancement.
- Écarté : filtre « liens d'un posteur » (porte d'entrée du reporting, règle R9).
- À reconsidérer si le classement collectif dérape : historique des reclassements d'un lien.
- Piste conditionnée à la revue à 1 an : radar techno (statut adopté / écarté, et pourquoi).
- `correction-retrait-lien` : les liens de `sources-automatiques` ont pour posteur le compte « Radar », qui ne se connecte pas ; décider qui peut retirer un lien automatique (R12).
- `fusion-categories` : la fusion par l'IA (`classement-ia`, C3.8) arrivera avant la fusion par les membres, qui pourra s'appuyer dessus.
- `reclassement-collectif` : trancher le sort du marqueur « IA » quand un membre corrige un classement de l'IA (question ouverte de la story 024-f-classement-ia).
