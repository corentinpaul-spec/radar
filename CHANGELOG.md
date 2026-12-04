# Changelog

Toutes les modifications notables de ce projet sont documentées dans ce fichier.

Le format est basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/),
et ce projet adhère au [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Chaque version porte un **titre** et distingue les **évolutions fonctionnelles**
(perceptibles à l'usage) des **évolutions techniques** (internes, outillage, plomberie).

## [Unreleased]

## [1.13.0] - 2026-12-04 — Correctifs de l'audit de sécurité

### ✨ Fonctionnel
- **Page « Mon mot de passe »** — chaque membre change lui-même son mot de passe (12 caractères minimum, refus des mots de passe déjà fuités). Un mot de passe provisoire donné par un admin doit être changé à la première connexion, et le changement révoque la clé d'extension.
- **Quotas** — 30 liens ajoutés par heure et par membre ; au plus 20 articles repris à chaque relève d'un flux RSS.
- **Connexion durcie** — limite de tentatives par adresse email en plus de l'adresse IP, déconnexion protégée contre les requêtes forgées, temps de réponse identique pour un email inconnu.
- **Extension Chrome 0.3.0** — la détection de doublon ne s'applique plus qu'aux pages publiques, et la clé est masquée à la saisie. **À réinstaller par les membres.**
- **Partage iOS** — un seul lien est partagé (le premier trouvé, 3 secondes pour annuler), et la clé reste sur l'appareil, avec un bouton « Oublier la clé ».
- **Pages réservées** — la reprise de l'historique Chat et le design system sont réservés à l'admin permanent.
- **Aide MCP** — le guide lance Claude Code en session isolée (sans outils locaux).

### 🔧 Technique
- **Dépendances** — Symfony 8.1.12, Twig 3.31, UX 3.8 et source-map-js mis à jour : 0 avis composer et npm (35 auparavant).
- **En-têtes de sécurité** — nosniff, Permissions-Policy, CSP en mode rapport avec nonce par session, et route `/csp-report`. Le passage en CSP bloquante viendra après une semaine sans violation.
- **Plafonds IA** — au plus 10 renommages de catégories et 50 révisions de liens par passage, 10 liens par lot de classement.
- **Messenger** — nouveau transport `announce`, consommé avant `async` par le worker.
- **Jeton MCP** — 32 caractères minimum, sinon refusé.
- **Image Docker** — l'application tourne en `www-data` (le service `migrate` réattribue les volumes existants).
- **Nettoyage** — suppression des visuels devenus orphelins avec le lien, `.mcp.json` épinglé, nom du serveur et compte SSH retirés des exemples.
- **Migration** — colonne `user.password_change_required`.

## [1.12.0] - 2026-12-02 — Channels d'annonce Google Chat

### ✨ Fonctionnel
- **Page « Channels » (admins)** — déclarer des channels Google Chat (un nom et l'adresse du webhook), les modifier, les supprimer, et envoyer un message de test pour vérifier qu'ils fonctionnent. L'adresse n'est jamais réaffichée. Un encart explique comment créer le webhook.
- **Channel par défaut** — le premier channel déclaré reçoit toutes les annonces ; il se modifie mais ne se supprime pas. Tant qu'il n'existe pas, aucune annonce ne part.
- **Routage des annonces** — un channel dédié peut être choisi pour les flux RSS et pour chaque type de source (GitHub, YouTube, X, Image, Article), pour que le flot des sources ne noie pas les trouvailles des collègues. Sans choix, l'annonce suit le channel par défaut.
- **Relance d'annonce** — elle suit le routage du moment, et affiche un message clair s'il n'y a pas de channel par défaut.

### 🔧 Technique
- **`GOOGLE_CHAT_DSN` supprimée** — plus aucune adresse dans la configuration serveur : les channels vivent en base (`AnnouncementChannel`, `AnnouncementRule`, migration de schéma), et le transport Google Chat est construit à l'envoi pour chaque channel. **Action au déploiement** : déclarer le channel par défaut dans l'onglet « Channels », sinon rien n'est annoncé.
- **Envoi par `SendAnnouncement`** — message asynchrone qui porte l'id du channel choisi à la mise en file ; l'ancien `ChatMessage` direct n'est plus routé.
- **Tests** — Google Chat simulé sur son seul transport, nouveaux tests de routage, de channel par défaut et scénario E2E.

## [1.11.0] - 2026-12-01 — Filtres cumulables, flux RSS masqués

### ✨ Fonctionnel
- **Plusieurs valeurs par filtre** — équipe, catégorie, famille et type acceptent plusieurs choix à la fois (Vidéos + Articles, Produit + QA…). Un clic sur une pastille l'ajoute ou la retire, « Toutes » vide le groupe, et le titre de la page les joint par « + ».
- **Flux RSS masqués par défaut** — sans filtre de famille, le fil et les catégories affichent tout sauf les flux RSS (une skill issue d'un flux reste visible). Cocher « Flux RSS », ou « Toutes », les fait réapparaître.
- **Indice dans la recherche** — quand une recherche écarte des liens de flux RSS, « Voir aussi N liens des flux RSS » permet de les inclure.
- **Plusieurs catégories sur le fil** — avec une seule catégorie on reste sur sa page ; avec plusieurs, le fil les combine.
- **Anciennes adresses conservées** — les favoris à une seule valeur (`?type=github`, `?famille=skill`, `?type=rss`) sont redirigés vers le nouveau format.

### 🔧 Technique
- **Filtres en listes** — `LinkFilter` et `FeedQuery` portent des listes de valeurs : OU dans un filtre, ET entre filtres. `LinkRepository::filtered` utilise des sous-requêtes `EXISTS` pour ne pas dupliquer un lien présent dans deux catégories choisies.
- **`FeedSelection` et `FeedLink`** — ils calculent l'adresse, l'état coché et le badge de chaque pastille ; le gabarit `LinkList` se contente d'afficher.
- **Famille par défaut** — `LinkFamily::byDefault()`.
- **Redirection historique** — `LegacyFeedTypeRedirectListener` devient `LegacyFeedQueryRedirectListener`.
- **Outil MCP `list_links`** — inchangé (une valeur par filtre, sans masquage RSS par défaut).
- **Tests** — nouveau `LinkMultiValueFilterTest`, tests de famille par défaut et d'indice RSS, parcours E2E multi-pastilles.

## [1.10.1] - 2026-12-01 — Filtres et cartes mieux rangés

### ✨ Fonctionnel
- **Tiroir des filtres stable** — en enchaînant plusieurs filtres, le tiroir reste ouvert et la page dessous ne clignote plus : fini les cartes qui passaient par-dessus le panneau, et le tiroir qui se refermait en revenant sur un filtre déjà visité.
- **Cartes posées d'emblée** — après un filtre, les cartes s'affichent directement au lieu de rejouer leur apparition une à une, ce qui donnait l'impression d'un rechargement.
- **Cartes rangées colonne par colonne** — dans le fil, chaque carte reste dans la colonne de sa position, de gauche à droite, au lieu de sauter vers la colonne la plus courte. L'ordre de lecture est préservé à toutes les largeurs.

### 🔧 Technique
- **Navigation Turbo du fil** — pas de View Transition pour les clics dans le tiroir, et `turbo-cache-control: no-preview` sur le fil et les catégories (nouveau bloc `turbo_meta` dans `base.html.twig`).
- **Contrôleur `masonry`** — colonnes attribuées explicitement, recalculées à chaque changement de largeur et une seule fois par lot de cartes.
- **Tests E2E** — `FilterTest::testChainingFiltersKeepsTheDrawerStill` et nouveau `MasonryTest`.

## [1.10.0] - 2026-12-01 — Filtres en tiroir latéral

### ✨ Fonctionnel
- **Filtres en tiroir** — la barre de filtres (équipe, catégorie, famille, type, « à classer ») ne prend plus cinq lignes en haut du fil : elle s'ouvre dans un panneau latéral depuis le bouton « Filtres », qui affiche le nombre de filtres actifs. Le panneau reste ouvert d'un filtre à l'autre, avec les compteurs à jour, et se ferme par Échap, la croix, un clic à côté ou « Voir N liens ».
- **Catégories plus faciles à parcourir** — elles sont triées par nombre de liens, une saisie filtre la liste, et celles sans lien sont masquées (sauf la catégorie active).
- **Page figée sous une fenêtre** — tant qu'une fenêtre est ouverte (filtres, ajout de lien, renommage de catégorie), la page dessous ne défile plus : une seule barre de défilement reste visible.

### 🔧 Technique
- **Contrôleur Stimulus `filter-drawer`** — ouverture et réouverture après navigation Turbo du tiroir, filtrage des catégories ; le tiroir est un `<dialog>` natif.
- **Verrou de défilement global** — une règle CSS `html:has(dialog:modal)` couvre toutes les modales.
- **Tests E2E** — helpers `openFilters()` / `closeFilters()`, nouveaux tests du tiroir et `ModalScrollLockTest`.

## [1.9.0] - 2026-11-30 — Familles de liens : flux RSS, skills IA, autres

### ✨ Fonctionnel
- **Filtre Famille** — le fil et la page d'une catégorie se filtrent par famille (Flux RSS, Skills IA, Autres), avec le nombre de liens de chaque option. Il se cumule avec l'équipe, la catégorie, le type, la recherche et « à classer », et se retrouve dans l'adresse de la page.
- **« Sources suivies » n'est plus un type** — un article venu d'un flux apparaît sous « Articles », et « Flux RSS » devient une famille. Les anciennes adresses `?type=rss` redirigent vers `?famille=rss`.
- **Skills marquées par les membres** — tout membre peut marquer un lien comme skill, ou retirer le marquage, depuis sa carte. La carte porte un badge « Skill » rangé avec ses catégories, et une pastille « + Skill » apparaît au survol.
- **Skills repérées par l'IA** — chaque lien est examiné une fois lors des passages de Radar. L'IA ne revient jamais sur le choix d'un membre. Elle journalise ses marquages et ses corrections.
- **Claude Code et les familles** — nouvel outil `set_skill` ; `list_links` indique la famille de chaque lien et se filtre par famille, type, équipe, catégorie, recherche et « à classer ». La page « Accès MCP » liste 13 outils.
- **Pied de carte plus lisible** — il ne déborde plus sur les cartes étroites : le nom du posteur se tronque, « Ouvrir » reste visible et le marqueur « IA » devient une icône.

### 🔧 Technique
- **Famille déduite** — deux colonnes sur les liens (`is_skill`, `skill_origin`), le service `LinkSkillMarker` sous verrou, et `FeedQuery` et `LinkFacetOptions` pour les paramètres et pastilles du fil.
- **Examen par l'IA** — le passage examine la famille « skill » dans le même appel que le classement, après les liens à classer ou sans description.

## [1.8.0] - 2026-11-30 — L'IA relit le stock de liens

### ✨ Fonctionnel
- **Relecture du stock par Claude Code** — l'admin permanent peut relire tous les liens depuis le MCP (catégories, description et son origine), reclasser un lien déjà classé, réécrire une description posée par l'IA et supprimer une catégorie vide. Aucune de ces opérations n'envoie d'annonce : un lien déjà annoncé ne l'est jamais deux fois.
- **Descriptions protégées** — une description venue de la page ou d'un membre n'est jamais réécrite ; seule celle de l'IA peut l'être, et l'ancienne reste au journal.
- **Journal et page d'aide à jour** — les passages affichent les liens reclassés, descriptions réécrites et catégories supprimées. La page « Accès MCP » liste les 12 outils.

### 🔧 Technique
- **4 nouveaux outils MCP** — `list_links`, `reclassify_link`, `redescribe_link`, `delete_category`, portés par `ReviewTools` et les services `AiLinkReviser` et `LinkReviser` (relecture sous le verrou du lien).
- **Suppression de catégorie** — `CategoryManager::remove()`, vérifiée sous le verrou `categories`.
- **Journal des passages** — trois nouveaux types d'entrée : lien reclassé, description réécrite, catégorie supprimée.

## [1.7.0] - 2026-11-30 — L'IA classe et décrit les liens

### ✨ Fonctionnel
- **Classement et description par l'IA** — les liens « à classer » ou sans description sont complétés automatiquement à 11 h et 16 h les jours ouvrés : catégories (une à trois), description courte, puis annonce dans Google Chat avec la mention « Complété par l'IA ». Ce qu'un membre a posé n'est jamais remplacé.
- **Catégories remises en ordre** — l'IA peut renommer des catégories et fusionner des doublons, sans annonce. Les fusions sont plafonnées à 3 par 24 h : une fusion ne se défait pas.
- **Passages IA** — l'admin permanent lance un passage à la demande depuis la liste des liens et relit le journal de chaque passage (onglet « Passages IA »). Les cartes complétées par l'IA portent un badge « IA ».
- **Accès MCP pour Claude Code** — l'admin permanent peut brancher Claude Code sur Radar pour classer, décrire et réorganiser les catégories avec les mêmes règles. Une page « Accès MCP » du menu explique la connexion et les outils.
- **Vue d'administration des liens** — l'admin permanent liste et supprime les liens en masse depuis Administration › Liens.

### 🔧 Technique
- **IA par Symfony AI** — Ollama en local, Anthropic en production (Haiku pour les liens, Sonnet pour la cohérence), via `ANTHROPIC_API_KEY`, `AI_LINK_MODEL` et `AI_TAXONOMY_MODEL`.
- **Passages asynchrones** — message `RunAiPass` planifié par le Scheduler et traité par le worker existant ; verrous `ai-pass` et `categories`, nouvelle table `ai_pass` (migration à jouer au déploiement).
- **Serveur MCP `/mcp`** — protégé par jeton (`RADAR_MCP_TOKEN`), réservé à l'admin permanent, avec limiteur d'échecs.

## [1.6.0] - 2026-11-29 — Partager depuis l'iPhone

### ✨ Fonctionnel
- **Partager vers Radar depuis l'iPhone** — une app Radar, installée hors App Store, ajoute Radar au menu Partager de Safari, YouTube, X et des autres apps : un geste envoie le lien, sans ouvrir Radar ni choisir de catégorie. L'app se configure une seule fois, en collant la clé personnelle de l'extension.
- **Liens « à classer »** — un lien partagé depuis l'iPhone arrive sans catégorie, avec un badge « À classer » visible de tous, et un filtre « À classer » dans le fil.
- **Classer un lien** — tout membre peut le classer en un clic (« Classer », une à trois catégories, création possible). Le lien est annoncé dans Google Chat à son premier classement, une seule fois.
- **Doublon signalé** — un lien déjà dans Radar affiche « Déjà dans Radar » dans la feuille de partage, sans créer de carte.

### 🔧 Technique
- **API `POST /api/extension/shared-links`** — extraction du lien côté serveur, canal d'entrée « app iPhone » (`ios`).
- **Verrou par lien (`symfony/lock`)** — le classement et la fin de l'aperçu ne peuvent plus se doubler : l'annonce part une seule fois. Le dossier `var/data/lock` doit être inscriptible en production.
- **Projet Xcode `ios/`** — app SwiftUI et Share Extension, signées avec un compte Apple gratuit (réinstallation tous les 7 jours), adresse de Radar fixée par le build.

## [1.5.1] - 2026-11-22 — Fin du zoom parasite sur iPhone

### ✨ Fonctionnel
- **Page qui ne déborde plus sur iPhone** — à la première connexion, toucher un champ zoomait la page et la laissait coupée à droite. Les champs sont désormais à 16 px sur écran tactile et le zoom est verrouillé.

## [1.5.0] - 2026-11-22 — Radar installable sur mobile

### ✨ Fonctionnel
- **Installer Radar sur son téléphone** — Android et iPhone : icône sur l'écran d'accueil, ouverture en plein écran, affichage correct sous l'encoche et au-dessus de la barre d'accueil.
- **Entrée « Installer l'app »** — dans le menu utilisateur, avec une page d'aide pas à pas pour iPhone, Android et ordinateur ; elle disparaît dans l'app installée.
- **Partager un lien vers Radar depuis Android** — Radar apparaît dans le menu Partager : le formulaire d'ajout s'ouvre avec le lien déjà rempli, il ne reste qu'à choisir les catégories. Sans lien dans le partage, un message l'indique.
- **Page « hors ligne »** — sans réseau, l'app affiche un écran clair au lieu de l'erreur du navigateur.

### 🔧 Technique
- **Canal d'entrée de chaque ajout** — Radar, extension ou partage mobile, enregistré pour compter les ajouts par canal (lecture agrégée uniquement).
- **Fichiers PWA statiques** — manifeste, service worker de repli hors ligne et icônes dans `public/`, lisibles sans session.

## [1.4.0] - 2026-11-22 — Cartes Chat typées et connexion mémorisée

### ✨ Fonctionnel
- **Annonces Chat par type de lien** — chaque carte reprend l'icône, la couleur et le bouton d'action de son type (YouTube, X, GitHub, article, RSS, image), sans bannière d'aperçu.
- **Titre en gras dans l'annonce** — le titre du lien ressort dans la carte Google Chat.
- **Se souvenir de moi** — la case à cocher à la connexion fonctionne : la session reste ouverte 30 jours et s'invalide au changement de mot de passe.

### 🔧 Technique
- **Carte d'annonce refactorée** — `LinkAnnouncementCard` simplifiée, bannières et recadrage d'image retirés, icônes de type publiées dans `public/chat/icons/`.
- **Tests de l'annonce renforcés** — échec d'envoi, retrait des bandeaux et échappement des hôtes hostiles couverts.
- **Atelier forge déplacé** — la documentation de pilotage passe de `docs/` à `forge/` ; le dossier `docs/redesign/` est supprimé.

## [1.3.0] - 2026-11-04 — Extension téléchargeable et cartes Chat

### ✨ Fonctionnel
- **Télécharger l'extension depuis Radar** — la page Extension navigateur propose le fichier, la procédure d'installation pas à pas et la génération de la clé.
- **Questions fréquentes** — installation, mises à jour et clé personnelle sont expliquées sur la même page.
- **Alerte de nouvelle version** — la bulle signale une version plus récente, sans empêcher d'ajouter un lien.
- **Annonces en carte dans Google Chat** — bandeau, contexte ou description, posteur et deux boutons ; une carte compacte prend le relais sans aperçu.
- **Annonces plus sûres** — un titre ne peut plus notifier tout l'espace ni déguiser un lien.
- **Connexion plus discrète** — la désactivation d'un compte n'est révélée qu'à son titulaire.

### 🔧 Technique
- **Protections du navigateur** — X-Frame-Options, frame-ancestors, Referrer-Policy et HSTS sur toute réponse, version de PHP masquée.
- **Dépendances Symfony** — montée en 8.1.x, qui corrige 2 avis de sécurité.
- **Paquet de l'extension** — assemblé à la demande, extension PHP zip ajoutée à l'image.
- **Tests de bout en bout** — clics fiabilisés sur mobile.

## [1.2.0] - 2026-11-04 — Suppression et relance admin

### ✨ Fonctionnel
- **Supprimer un lien** — un admin retire définitivement un lien depuis le bouton « … » de sa carte ; ses ouvertures sont effacées avec lui et son annonce reste dans Google Chat.
- **Relancer une annonce** — un admin renvoie l'annonce de n'importe quel lien dans Google Chat, y compris un lien repris de l'historique, en voyant la date de la dernière annonce.
- **Noms de dépôts longs** — le nom d'un dépôt sur deux lignes ne passe plus sous le badge de type.

### 🔧 Technique
- **Bandeaux d'annonce** — une adresse publique et non devinable est prête à servir les futures images des annonces Chat ; aucune image n'y est encore produite.
- **Logo public** — le logo de Radar est accessible par URL.

## [1.1.0] - 2026-11-03 — Nouveau design et filtres

### ✨ Fonctionnel
- **Une couleur par type de lien** — vidéos en rose, dépôts GitHub en violet, posts X en bleu ciel, sources suivies en orange, articles en turquoise : le liseré, le badge de type et « Ouvrir » disent tout de suite ce qu'est le lien.
- **Toute la carte ouvre le lien** — un clic n'importe où sur la carte ouvre le lien d'origine ; la vidéo YouTube se lit toujours dans la carte, et les catégories de la carte ne sont plus des liens.
- **Badge « Nouveau »** — les liens postés il y a moins de 72 h sont signalés sur leur carte.
- **Filtres en entonnoir** — une barre Équipe › Catégorie › Type remplace la barre latérale ; chaque pastille indique combien de liens on obtiendrait en la choisissant, le titre suit les filtres et « Réinitialiser » repart de zéro.
- **Sur téléphone** — cartes compactes, filtres qui défilent, recherche en pleine largeur et bouton flottant « Ajouter ».
- **Titres lisibles sans aperçu** — « @symfony sur X », « @SymfonyTV » ou le nom du dépôt plutôt que l'adresse brute.
- **Ajout plus direct** — l'adresse d'abord, avec le type reconnu dès la saisie, puis les catégories (la catégorie choisie porte une coche) et le « pourquoi ».
- **Animations discrètes** — apparition des cartes, survol, menu du compte et fenêtre d'ajout, coupées si votre système demande moins de mouvement.
- **Administration et connexion restylées** — onglets Sources · Comptes · Catégories en tête des pages admin, nouvelles pages Extension et Connexion.

### 🔧 Technique
- **Identifiants de test masqués hors développement** sur la page de connexion.

## [1.0.0] - 2026-11-03 — Menu allégé et reset de production

### ✨ Fonctionnel
- **Menu du compte allégé** — les entrées « Mon profil » et « Paramètres », qui ne menaient nulle part, disparaissent.

### 🔧 Technique
- **Remise à zéro de la production sur demande** — `./deploy.sh --reset`, confirmé en tapant le nom du site, efface la base, rejoue les migrations et recrée le compte admin défini dans le fichier de déploiement local ; `./deploy.sh` seul conserve les données.
- **`app:user:create --password-stdin`** — le mot de passe peut être lu sur l'entrée standard, sans apparaître dans la ligne de commande.

## [0.10.0] - 2026-11-03 — Comptes et équipes

### ✨ Fonctionnel
- **Gestion des comptes** — un admin crée les comptes depuis Radar (email, équipe, mot de passe provisoire affiché pour être transmis), les modifie, leur définit un nouveau mot de passe et leur donne ou retire le statut admin, sans passer par le serveur.
- **Désactivation d'un compte** — un collègue parti ne peut plus se connecter, sa session ouverte est coupée et sa clé d'extension refusée ; ses liens restent, à son nom. Un compte se réactive avec son mot de passe et son équipe.
- **Admins portés par le compte** — la page « Administrateurs » disparaît : les emails de l'ancienne liste qui ont un compte deviennent admins. Un admin ne peut ni se désactiver ni se retirer le statut, et l'admin permanent reste protégé.
- **Équipes** — chaque membre appartient à une équipe (Développement, Produit, QA ou Management). Une catégorie prend l'équipe de la personne qui la crée, et un admin peut la corriger depuis la page « Catégories ».
- **Sidebar centrée sur la lecture** — « Mon équipe » en tête avec les catégories de votre équipe, puis les autres catégories avec leur équipe, triées dans l'ordre alphabétique français. Sources, Comptes et Catégories passent dans une section « Administration » du menu du compte, visible des admins seulement.
- **Listes d'administration plus lisibles** — boutons d'action visibles, listes déroulantes au chevron bien placé, et pages Comptes, Catégories et Sources adaptées au mobile.

### 🔧 Technique
- **Migration des admins** — la liste `admin_email` est reprise dans les comptes puis supprimée ; les emails sans compte sont listés dans la sortie de la migration, à lire au déploiement.

## [0.9.3] - 2026-11-03 — Boutons radio noir et blanc

### ✨ Fonctionnel
- **Boutons radio assortis aux cases à cocher** — l'option choisie se repère d'un coup d'œil : rond noir avec un point blanc en thème clair, rond blanc avec un point foncé en thème sombre.

## [0.9.2] - 2026-11-03 — Cases à cocher noir et blanc

### ✨ Fonctionnel
- **Cases à cocher aux couleurs du site** — fini le bleu du navigateur : la case est noire une fois cochée en thème clair, blanche en thème sombre, comme le reste de l'interface (« Se souvenir de moi » à la connexion compris).

## [0.9.1] - 2026-11-02 — Extension branchée sur la production

### ✨ Fonctionnel
- **L'extension parle à la bonne instance** — la version distribuée vise radar.mustiere.fr ; la bulle affiche le serveur auquel elle est reliée, pour repérer d'un coup d'œil une extension mal branchée.
- **Clé plus simple à coller** — la clé collée dans l'extension reste lisible, et le curseur est déjà dans le champ.
- **Copie de la clé plus fiable** — la page « Extension navigateur » affiche la clé en entier et la laisse sélectionnée après « Copier » ; si le navigateur refuse la copie, un message invite à faire Cmd+C.

### 🔧 Technique
- **`make extension`** construit la version de production : un dossier à charger dans Chrome et un zip pour le Chrome Web Store ; le dossier `extension/` du dépôt reste réglé sur le serveur local.

## [0.9.0] - 2026-11-02 — Extension navigateur

### ✨ Fonctionnel
- **Extension navigateur** — ajouter la page que vous lisez à Radar sans quitter l'onglet, depuis l'icône de l'extension ou le clic droit « Ajouter cette page à Radar ». L'adresse est préremplie, avec les mêmes catégories, la même alerte de doublon et la même annonce dans Google Chat. La publication sur le Chrome Web Store est à venir.
- **Clé personnelle de l'extension** — elle se génère depuis le menu du compte (« Extension navigateur »), s'affiche une seule fois, et peut être régénérée ou révoquée. Elle ne sert qu'à ajouter des liens et expire après 90 jours sans usage.

### 🔧 Technique
- **API de l'extension** — API Platform sous `/api/extension`, derrière un pare-feu sans session authentifié par clé (seule son empreinte est conservée). Une adresse est bloquée après 10 clés refusées en 15 minutes.
- **Paquet de l'extension** — `make extension` produit le zip pour le Chrome Web Store, et une page de confidentialité publique est en ligne.

## [0.8.1] - 2026-11-02 — Cartes ajustées aux grands écrans

### ✨ Fonctionnel
- **Plus de colonnes sur grand écran** — le fil ajoute des colonnes au lieu d'étirer les cartes : 5 colonnes en 1920 px, 7 sur un écran 2K, une seule sur tablette étroite. Les cartes gardent une taille lisible et leurs visuels restent nets.
- **Pied de carte lisible sur les cartes étroites** — un lien publié par une source suivie affiche le nom de la source à la place de « radar », au lieu d'un badge tronqué ; « repris de Chat » devient une icône avec infobulle.

## [0.8.0] - 2026-11-02 — Catégories éditables

### ✨ Fonctionnel
- **Renommer une catégorie** — un admin corrige le libellé d'une catégorie depuis sa page, via un crayon à côté du titre qui ouvre une petite modale ; un nom déjà pris est refusé.
- **Bouton « + » pour créer une catégorie** — à côté du champ de saisie des catégories, il crée et sélectionne la catégorie d'un clic, comme Entrée.

## [0.7.0] - 2026-11-02 — Sources suivies & mise en production

### ✨ Fonctionnel
- **Interface en noir et blanc** — l'accent sarcelle disparaît, en clair comme en sombre ; seules les cartes gardent la couleur de leur plateforme (YouTube, GitHub, X).
- **Sources suivies** — un admin enregistre un flux RSS ou Atom avec ses catégories : chaque nouvel article est publié automatiquement, avec un badge « auto » et une carte orange, puis annoncé dans Google Chat. Relève toutes les heures, ou à la demande en reprenant les articles des dernières heures.
- **Gestion des admins** — la page « Administrateurs » liste les personnes autorisées à gérer les sources.
- **Formulaire d'ajout réorganisé** — on dit d'abord pourquoi c'est utile, puis on choisit les catégories, puis on colle l'adresse.
- **Catégories créées à la frappe** — taper un nom puis Entrée crée la catégorie, avec une majuscule initiale, et la sélectionne ; la saisie filtre aussi les catégories existantes.
- **Jusqu'à trois catégories** par lien et par source, au lieu de deux.
- **Compléter un lien déjà présent** — quand l'adresse existe déjà, l'alerte propose d'ajouter vos catégories au lien existant.
- **Ancres respectées** — deux adresses qui ne diffèrent que par leur ancre (`#…`) désignent désormais deux liens distincts.

### 🔧 Technique
- **Déploiement en production** — image FrankenPHP (PHP 8.5), Compose avec web, worker Messenger et migrations, volumes persistants, Caddy de l'hôte ; `deploy.sh` ne s'interrompt plus avant la configuration de Caddy.
- **Comptes et connexion en production** — commande `app:user:create` pour créer les comptes, tentatives de connexion limitées.
- **Relève par Symfony Scheduler** — un message par source sur le transport `async`, parseur RSS/Atom maison.
- **Saisie des catégories en Live Component** — les formulaires des liens et des sources partagent la même saisie ; celui des sources est réservé aux admins.

## [0.6.0] - 2026-10-30 — Fil en mosaïque

### ✨ Fonctionnel
- **Fil continu en mosaïque** — les cartes s'enchaînent sans séparation par jour et s'emboîtent selon leur hauteur, du plus récent au plus ancien, sur le fil comme dans les catégories.
- **Visuel des dépôts GitHub** — propriétaire, nom du dépôt, étoiles et langage à la place de l'image générique de GitHub.
- **Posts X mis en avant** — auteur, @compte et texte du post en tête de carte, plutôt qu'un visuel vide.
- **Barre latérale allégée** — « Design System » et « Tester l'email » n'y figurent plus ; les pages restent accessibles par leur adresse.

### 🔧 Technique
- **Mosaïque en Stimulus** — contrôleur `masonry` (rangées de 1 px, hauteur mesurée en continu) ; sans JS, la grille reste classique.
- **Catégories des fixtures à un mot** — Symfony, IA, Agents, Architecture.

## [0.5.0] - 2026-10-30 — Cartes adaptées à chaque source

### ✨ Fonctionnel
- **Cartes adaptées à la source** — une vidéo YouTube se lance depuis sa carte, un dépôt GitHub affiche ses étoiles et son langage, un article son auteur et sa date de publication, un post X son auteur et son texte.
- **Visuels conservés par Radar** — les images des cartes restent en place des mois plus tard, et le navigateur n'appelle plus les sites des liens.
- **Repli avec l'icône du site** — une carte sans image affiche la favicon du site.

### 🔧 Technique
- **Cascade de sources** — adaptateurs YouTube, GitHub et X, puis oEmbed, OpenGraph, Twitter Cards, JSON-LD et HTML, fusionnés champ par champ.
- **Visuels via Flysystem** — stockage local `var/storage/media` (à placer sur le volume persistant), servi par la route authentifiée `/media`.
- **Commande `app:links:enrich`** — rafraîchit les aperçus échus (`--dry-run`, `--force`), sans annonce ; à lancer après le déploiement.
- **Lecture vidéo mesurée** — lancer une vidéo dans sa carte compte comme une ouverture du lien.
- **Aperçus sécurisés** — réseau interne refusé à chaque redirection, limite par domaine, images vérifiées (5 Mo, 16 Mpx) ; étoiles GitHub si `GITHUB_TOKEN` est renseigné.

## [0.4.1] - 2026-10-29 — Jeu de données réaliste

### 🔧 Technique
- **Fixtures réalistes** — l'installation locale démarre avec 20 vrais liens (dépôts GitHub, vidéos YouTube, posts X, articles) sur Symfony, l'IA, Claude Code et l'architecture logicielle, avec leurs aperçus réels, classés dans 4 catégories-besoins.
- **Tests E2E sur de vrais liens** — l'ajout de lien est testé avec un catalogue de 20 autres liens réels plutôt qu'avec des adresses fictives ; le catalogue se renouvelle avec `make db-reset`.

## [0.4.0] - 2026-10-29 — Recherche intégrée à la liste

### ✨ Fonctionnel
- **Une seule barre de recherche** — la barre du haut filtre directement la liste affichée pendant la frappe, sans changer de page ; les cartes qui restent dans les résultats ne bougent pas, et le mot-clé reste dans l'adresse pour être partagé.
- **Recherche dans une catégorie** — sur la page d'une catégorie, la recherche ne porte que sur ses liens.
- **Recherche sur mobile** — la barre est désormais accessible sur petit écran.
- **Page « Recherche » retirée** — remplacée par le filtre de la liste ; les anciennes adresses `/recherche` ne fonctionnent plus.

### 🔧 Technique
- **Liste en Live Component** — le fil et les catégories partagent un composant `LinkList`, piloté par la barre du haut ; la recherche est intégrée aux requêtes du fil et des catégories.

## [0.3.0] - 2026-10-29 — Interface fluide

### ✨ Fonctionnel
- **Navigation sans à-coup** — les pages se préchargent au survol et le contenu change en fondu, la barre du haut et la barre latérale restent en place.
- **Recherche au fil de la frappe** — les résultats se mettent à jour pendant la saisie, le mot-clé reste dans l'adresse pour être partagé ; la touche « / » place le curseur dans la recherche.
- **Ajout de lien en modale** — « Ajouter un lien » ouvre le formulaire par-dessus la page ; une fois le lien ajouté, le fil s'affiche avec la confirmation. La reprise d'un lien de Chat s'ouvre dans la même modale.
- **Formulaire qui répond tout de suite** — un doublon est signalé dès que l'adresse est saisie, les catégories se grisent au-delà de deux, les erreurs apparaissent au fil de la saisie.
- **Cartes qui s'enrichissent seules** — une carte dont l'aperçu est en construction se met à jour sans recharger la page.

### 🔧 Technique
- **Symfony UX en place** — Live Components pour la recherche, le formulaire d'ajout et les cartes en attente ; Turbo Frame pour la modale ; contrôleurs Stimulus pour la modale et le raccourci clavier.
- **Rafraîchissement plafonné** — une carte en attente interroge le serveur toutes les 3 s et s'arrête au bout de 20 essais si aucun worker ne répond.

## [0.2.0] - 2026-10-29 — MVP de la veille partagée

### ✨ Fonctionnel
- **Ajout d'un lien en quelques secondes** — coller l'adresse, choisir une ou deux catégories-besoins (ou en créer une), ajouter un contexte si on veut.
- **Cartes enrichies** — titre, image et description de la source, type de source (GitHub, YouTube, X, image, article), posteur, date et catégories lisibles sans clic, avec une carte de repli soignée quand la source ne livre rien.
- **Doublons évités** — un lien déjà présent est refusé et sa carte est montrée ; chaque carte a sa propre page.
- **Reprise de l'historique Google Chat** — reprendre un lien avec sa date et son posteur d'origine, marqué « repris de Chat » et jamais réannoncé.
- **Exploration par catégorie** — les catégories-besoins et leur nombre de liens dans la barre latérale, une page par catégorie, et l'ouverture du lien d'origine depuis chaque carte.
- **Recherche par mot** — depuis la barre du haut, dans les titres, descriptions, contextes, adresses et catégories.
- **Annonces Google Chat** — chaque nouveau lien est annoncé une fois dans l'espace de l'équipe avec un accès à sa carte (à activer en renseignant l'espace).
- **Fil des derniers liens** — l'accueil regroupe les liens par jour, page par page ; catégories et recherche sont paginées aussi.
- **Nouvelle apparence** — interface claire et sombre inspirée de Markit, avec des illustrations pour l'accueil et la connexion.

### 🔧 Technique
- **Mesure de la North Star** — chaque ouverture d'un lien depuis Radar est enregistrée avec l'âge du lien, en vue des indicateurs mensuels.
- **Outillage qualité Mago** — formateur, linter et analyse statique uniques à la place de PHPStan, PHP-CS-Fixer et PHP Insights ; les cibles `make phpstan`, `php-cs-fix`, `php-cs-check` et `insights` sont remplacées par `make lint` et `make quality`.
- **Aperçus en tâche de fond** — construction des aperçus et envoi des annonces via Messenger, client HTTP interdit au réseau interne.
- **Interface et messages en français** — locale par défaut `fr`.

## [0.1.0] - 2026-10-29 — Socle applicatif & outillage qualité

### ✨ Fonctionnel
- **Connexion par email et mot de passe** — accès à l'outil réservé aux comptes enregistrés.
- **Tableau de bord** — page d'accueil après connexion, avec le menu utilisateur et la déconnexion.

### 🔧 Technique
- **Socle Symfony 8.1 / PHP 8.5** — SQLite, Messenger, Tailwind CSS 4, Symfony UX et design system « Paper » avec sa page de démonstration.
- **Outillage qualité** — PHPUnit 13, PHPStan level 10, PHP-CS-Fixer, PHP Insights et Symfony AI Mate.
- **Tests E2E en PHP** — Playwright PHP remplace Playwright JS : les tests tournent avec PHPUnit (testsuite `e2e`, `make playwright`).

[Unreleased]: https://github.com/gabrielmustiere/radar/compare/v1.13.0...HEAD
[1.13.0]: https://github.com/gabrielmustiere/radar/compare/v1.12.0...v1.13.0
[1.12.0]: https://github.com/gabrielmustiere/radar/compare/v1.11.0...v1.12.0
[1.11.0]: https://github.com/gabrielmustiere/radar/compare/v1.10.1...v1.11.0
[1.10.1]: https://github.com/gabrielmustiere/radar/compare/v1.10.0...v1.10.1
[1.10.0]: https://github.com/gabrielmustiere/radar/compare/v1.9.0...v1.10.0
[1.9.0]: https://github.com/gabrielmustiere/radar/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/gabrielmustiere/radar/compare/v1.7.0...v1.8.0
[1.7.0]: https://github.com/gabrielmustiere/radar/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/gabrielmustiere/radar/compare/v1.5.1...v1.6.0
[1.5.1]: https://github.com/gabrielmustiere/radar/compare/v1.5.0...v1.5.1
[1.5.0]: https://github.com/gabrielmustiere/radar/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/gabrielmustiere/radar/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/gabrielmustiere/radar/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/gabrielmustiere/radar/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/gabrielmustiere/radar/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/gabrielmustiere/radar/compare/v0.10.0...v1.0.0
[0.10.0]: https://github.com/gabrielmustiere/radar/compare/v0.9.3...v0.10.0
[0.9.3]: https://github.com/gabrielmustiere/radar/compare/v0.9.2...v0.9.3
[0.9.2]: https://github.com/gabrielmustiere/radar/compare/v0.9.1...v0.9.2
[0.9.1]: https://github.com/gabrielmustiere/radar/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/gabrielmustiere/radar/compare/v0.8.1...v0.9.0
[0.8.1]: https://github.com/gabrielmustiere/radar/compare/v0.8.0...v0.8.1
[0.8.0]: https://github.com/gabrielmustiere/radar/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/gabrielmustiere/radar/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/gabrielmustiere/radar/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/gabrielmustiere/radar/compare/v0.4.1...v0.5.0
[0.4.1]: https://github.com/gabrielmustiere/radar/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/gabrielmustiere/radar/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/gabrielmustiere/radar/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/gabrielmustiere/radar/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/gabrielmustiere/radar/releases/tag/v0.1.0
