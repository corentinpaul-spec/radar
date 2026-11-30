# Filtrer les liens par famille — flux RSS, skills IA et autres — dans le fil comme par MCP

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/025-f-familles-liens/`
> **Amont** : aucun

Chaque lien appartient désormais à une ou deux familles : « Flux RSS » (publié par une source suivie), « Skills IA » (une skill installable) ou « Autres ». Un nouveau filtre se cumule avec ceux du fil, et l'IA marque les skills et lit les liens avec les mêmes filtres via MCP. Le but : retrouver en un geste toutes les skills que l'équipe a repérées, et isoler ou écarter ce qui vient des flux.

## Contexte

Le fil combine déjà en ET la recherche, l'équipe, la catégorie, le type et « à classer ». Le filtre Type mélange cependant deux axes. Il propose les plateformes (Vidéos, Dépôts GitHub, Posts X, Articles) et, au même rang, « Sources suivies ». Ces choix s'excluent : un article venu d'un flux n'apparaît pas sous « Articles », et l'on ne peut pas demander « les articles qui ne viennent pas des flux » ni « les dépôts venus des flux ».

Les skills d'assistants IA (skills, plugins, catalogues installables) arrivent en nombre dans la veille de l'équipe. Elles se perdent pourtant au milieu des articles et des posts qui en parlent. Aujourd'hui, rien ne distingue le dépôt `anthropics/skills`, qu'on installe, de l'article de blog qui le commente. Une catégorie « Skills » ne règle rien : les catégories sont des besoins (« tester une app mobile »), pas la nature d'un lien, et une skill relève d'abord du besoin qu'elle sert.

Côté MCP, l'IA lit tous les liens sans aucun filtre et ne sait rien de leur nature. Sans cette feature, retrouver les skills reste une recherche par mot au hasard du vocabulaire, et le filtre Type continue de cacher les liens des flux à qui filtre par plateforme.

## Alignement vision

- **Problème adressé** : retrouver ce que l'équipe a repéré au moment d'un choix. Ici, retrouver d'un geste toutes les skills partagées quand on outille son assistant IA, sans dépendre du mot qu'a choisi le posteur.
- **Audience servie** : l'utilisateur principal, le développeur, au moment de choisir ou d'installer une skill ; ensuite tout membre qui veut lire la veille sans le bruit des flux, ou au contraire ne lire que les flux.
- **Principes respectés** : principe 1 (rien de plus à l'ajout : la famille ne se choisit pas au formulaire) ; principe 3 (la famille dit ce qu'est un lien, jamais son sujet, qui reste aux catégories-besoins) ; principe 5 (le marquage est collectif : tout membre corrige, y compris ce que l'IA a posé). **Mis sous tension** : l'anti-objectif « Laisser l'IA remplacer le jugement de l'équipe » borne l'IA aux catégories des liens à classer et aux descriptions absentes, alors qu'elle marquera ici les skills sur n'importe quel lien. Assumé : c'est encore combler une information manquante, et le membre garde le dernier mot. L'anti-objectif sera complété par une édition ciblée de la vision (`/vision`) après la livraison.
- **Hypothèse testée** : aucune directement. La feature allège indirectement l'hypothèse 3 en évitant qu'une catégorie-rubrique « Skills » ne s'installe dans le référentiel.
- **Impact North Star** : indirect. Une skill retrouvée en un filtre a plus de chances d'être rouverte des mois après son ajout.

## Utilisateurs concernés

- **Membre** (tout compte connecté) : filtre le fil et la page d'une catégorie par famille ; marque ou démarque un lien comme skill depuis sa carte ; voit un badge « Skill » sur les cartes concernées.
- **IA de Radar** (passages planifiés ou lancés par l'admin) : examine chaque lien une fois pour dire s'il s'agit d'une skill.
- **Admin permanent, via l'accès MCP depuis Claude Code** : son IA marque ou démarque les skills, voit la famille de chaque lien et liste les liens avec les mêmes filtres cumulés que le fil.
- **Admin des sources** : aucun changement. Les liens de ses sources sont classés « Flux RSS » d'office.
- **Lecteurs de Google Chat** : aucun changement perçu ; l'annonce reste la même.

## User Stories

- En tant que **membre**, je veux filtrer le fil sur « Skills IA » afin de retrouver d'un geste toutes les skills que l'équipe a repérées.
- En tant que **membre**, je veux cumuler la famille avec la recherche, l'équipe, la catégorie, le type et « à classer » afin de cibler par exemple les skills de l'équipe mobile, ou les articles qui ne viennent pas des flux.
- En tant que **membre**, je veux filtrer sur « Autres » afin de lire la veille postée à la main sans le flot des sources suivies.
- En tant que **membre**, je veux retrouver les liens des sources suivies sous leur type (Articles, Vidéos…) afin que filtrer par plateforme ne me les cache plus.
- En tant que **membre**, je veux marquer un lien comme skill, ou retirer ce marquage, depuis sa carte afin de corriger ce que l'IA a manqué ou posé à tort.
- En tant que **membre**, je veux NE PAS voir l'IA revenir sur un marquage ou un démarquage que j'ai fait afin que le jugement de l'équipe prime.
- En tant que **membre**, je veux repérer une skill d'un coup d'œil à son badge afin de juger la carte sans cliquer.
- En tant qu'**admin permanent utilisant Claude Code**, je veux que mon IA marque les skills via MCP et liste les liens filtrés par famille et par les autres filtres du fil afin de réviser la base par morceaux plutôt qu'en entier.

## Règles métier

1. Trois familles : **Flux RSS**, **Skills IA**, **Autres**.
2. Un lien est « Flux RSS » si et seulement s'il a été publié par une source suivie. Cette famille se déduit de l'origine du lien : personne ne la choisit ni ne la retire.
3. Un lien est « Skills IA » quand il mène à quelque chose que l'on installe dans un assistant IA : une skill, un plugin ou une marketplace d'assistant, un serveur MCP, un agent, un recueil de prompts ou de règles. Un article, une vidéo ou un post qui **en parle** n'en est pas un : son sujet relève des catégories-besoins.
4. Un lien peut appartenir aux deux familles « Flux RSS » et « Skills IA ». « Autres » regroupe les liens qui ne sont ni l'un ni l'autre.
5. Le filtre Famille est un choix unique (Toutes, Flux RSS, Skills IA, Autres) avec le nombre de liens de chaque option, comme les autres filtres. Il se cumule en ET avec la recherche, l'équipe, la catégorie, le type et « à classer », sur le fil comme sur la page d'une catégorie. Son état se retrouve dans l'adresse de la page, comme les autres.
6. « Sources suivies » quitte le filtre Type. Ce filtre ne propose plus que des plateformes, et un lien d'une source suivie y apparaît sous la sienne.
7. Rien ne change à l'ajout d'un lien : aucun champ de famille, quel que soit le canal (formulaire, extension, partage Android ou iPhone).
8. Tout membre peut marquer un lien comme skill, ou retirer ce marquage, depuis sa carte sur ordinateur. Sur téléphone, la carte compacte indique « Skill » sans proposer le marquage. Le marquage est collectif, comme le classement.
9. L'IA examine **chaque lien une seule fois** pour décider s'il s'agit d'une skill, lors de ses passages habituels, lancés par Radar ou par l'accès MCP. Les liens déjà en base sont rattrapés au fil des passages, sans action de l'admin.
10. L'IA ne revient jamais sur une décision d'un membre. Un lien qu'un membre a marqué ou démarqué n'est plus examiné, et l'IA ne peut ni le démarquer ni le remarquer. Elle peut en revanche corriger son propre marquage.
11. Chaque marquage ou démarquage fait par l'IA figure dans le journal de son passage, comme ses classements et ses descriptions.
12. La carte d'un lien « Skills IA » porte un badge « Skill ». La carte d'un lien de source suivie garde sa mention actuelle « Source suivie ».
13. Via MCP, chaque lien listé indique sa ou ses familles. La liste des liens accepte les mêmes filtres cumulés que le fil (famille, type, équipe, catégorie, recherche, à classer), et les écritures restent soumises aux règles de passage existantes.
14. L'annonce Google Chat ne change pas. Elle part en général avant que l'IA ait examiné le lien.

## Critères d'acceptation

- [x] Sur le fil, le filtre Famille propose Toutes, Flux RSS, Skills IA et Autres, chacun avec son nombre de liens.
- [x] Filtrer sur « Skills IA » puis sur une équipe n'affiche que les skills ayant une catégorie de cette équipe ; ajouter un mot de recherche réduit encore la liste.
- [x] Le filtre Type ne propose plus « Sources suivies » ; un article publié par une source suivie apparaît sous « Articles ».
- [x] Filtrer sur « Flux RSS » et « Articles » affiche les seuls articles venus des sources suivies.
- [x] Filtrer sur « Autres » n'affiche aucun lien de source suivie ni aucune skill.
- [x] Une skill publiée par une source suivie apparaît sous « Flux RSS » comme sous « Skills IA ».
- [x] Le filtre Famille fonctionne aussi sur la page d'une catégorie, cumulé aux filtres déjà présents.
- [x] Recharger ou partager l'adresse d'une page filtrée par famille restitue le même filtre.
- [x] Le formulaire d'ajout ne comporte aucun champ nouveau.
- [x] Un membre marque un lien comme skill depuis sa carte (sur ordinateur) : le badge « Skill » apparaît et le lien entre dans « Skills IA ». Il retire le marquage : le badge disparaît et le lien revient dans sa famille d'origine.
- [x] Un lien de source suivie ne peut pas perdre la famille « Flux RSS ».
- [x] Après un passage de l'IA, le dépôt `anthropics/skills` est marqué « Skills IA », et l'article de blog qui commente les skills ne l'est pas.
- [x] Un lien démarqué par un membre n'est jamais remarqué par un passage suivant de l'IA, et un lien marqué par un membre n'est jamais démarqué.
- [x] Le journal d'un passage de l'IA liste les liens qu'elle a marqués ou démarqués.
- [x] Depuis Claude Code, l'IA marque ou démarque une skill via MCP dans un passage, et l'opération figure au journal.
- [x] Depuis Claude Code, la liste des liens via MCP indique la ou les familles de chaque lien et se filtre par famille, type, équipe, catégorie, recherche et « à classer », filtres cumulés.
- [x] L'annonce Google Chat d'un nouveau lien est identique à celle d'avant la feature.

## Hors scope

- **Filtre Famille dans la vue d'administration des liens** : cette vue sert à juger l'état de la base, pas à retrouver par famille.
- **Choix de la famille à l'ajout** : refusé par le principe 1 ; l'IA et les membres s'en chargent après coup.
- **Famille dans l'annonce Google Chat** : l'annonce part en général avant l'examen de l'IA.
- **Autres familles ou familles configurables** : trois familles fixes, et une nouvelle famille sera une nouvelle story.
- **Sélection de plusieurs familles à la fois** : choix unique, comme les autres filtres du fil.
- **Changement de la carte d'un lien de source suivie** : elle garde son orange et sa mention « Source suivie ».
- **Historique de qui a marqué ou démarqué un lien** : seul le journal des passages de l'IA garde une trace, pour l'IA.

## Impacts transverses

- **Traduction / langues** : non, l'interface reste en français seul. Libellés nouveaux : « Famille », « Flux RSS », « Skills IA », « Autres », « Skill », et les actions marquer/démarquer.
- **Droits d'accès** : inchangés pour le filtre (tout membre). Le marquage est ouvert à tout membre. Via MCP, mêmes droits que les écritures actuelles de l'IA (jeton de l'admin permanent, dans un passage).
- **Cloisonnement des données** : non, tout lien est visible de tous les membres.
- **Apparence / déclinaisons** : nouvelle rangée de filtre et badge « Skill » sur la carte, en clair comme en sombre ; sur la carte compacte du téléphone, la mention « Skill » en texte, sans marquage.
- **Exposition à des tiers** : oui, l'accès MCP expose la famille des liens et les nouveaux filtres à l'IA de Claude Code utilisée par l'admin permanent.
- **Emails / notifications** : non, l'annonce Google Chat est inchangée.
- **Données existantes** : les liens des sources suivies sont « Flux RSS » dès la livraison. Les skills déjà en base ne sont reconnues qu'au fil des passages de l'IA. Avant ce rattrapage, elles apparaissent sous « Autres », sauf si un membre les marque.
- **Comportement par défaut** : sans filtre Famille, le fil affiche tous les liens comme aujourd'hui. Seul changement visible : « Sources suivies » quitte le filtre Type.

## Questions ouvertes

- **Anciennes adresses filtrées sur « Sources suivies »** : une adresse enregistrée avec le type « Sources suivies » ne correspond plus à aucun type. Options : (a) la faire aboutir au filtre Famille « Flux RSS », (b) l'ignorer et afficher le fil sans filtre de type. Recommandé : (a), personne ne perd son signet. → tranché : (a), redirection permanente vers le filtre Famille « Flux RSS » (plan).
- **Repères donnés à l'IA pour reconnaître une skill** : l'IA a besoin d'exemples de ce qui est installable (dépôt contenant une skill, catalogue de plugins, page d'une marketplace) et de ce qui ne l'est pas. Options : (a) une liste d'exemples dans sa consigne, éprouvée sur la base existante, (b) une règle générale sans exemples. Recommandé : (a), à trancher au plan et à valider sur les liens actuels avant livraison. → tranché : (a), avec un périmètre élargi à tout ce qui s'installe dans un assistant (règle 3), vérifié à la main sur la base de dev (plan).

---

## Annexe — Pistes pour le plan

- `FeedType::Followed` (`src/Enum/Type/FeedType.php`) disparaît du filtre Type ; la famille RSS se déduit de `Link::$source` non nul, comme le fait aujourd'hui `LinkRepository::filtered()` (`src/Repository/LinkRepository.php:157`).
- La famille « skill » demande un état par lien qui distingue « pas encore examiné », « marqué / démarqué par l'IA » et « marqué / démarqué par un membre » (règles 9 et 10). À rapprocher de `aiClassifiedAt` / `aiAttemptedAt` et de `DescriptionOrigin`.
- `LinkFilter` (`src/Search/LinkFilter.php`) prend un nouveau critère avec son `withoutX()` pour les compteurs de `LinkFacetRepository` ; `LinkList` ajoute une `LiveProp(url: true)` ; `CategoryController` et `PageController` relaient le paramètre.
- MCP : `list_links` (`src/Mcp/ReadTools.php`) accepte les paramètres de filtre et réutilise `LinkFilter` ; un outil de marquage rejoint `WriteTools`/`ReviewTools`, soumis à `McpPasses` ; un nouveau cas dans `AiPassEntryType` pour le journal.
- Éligibilité de l'IA à l'examen « skill » dans `AiLinkRepository`, et consigne du passage Radar (`src/Ai/`) à compléter.
- Badge et action sur `templates/link/_card.html.twig`, filtre dans `templates/components/LinkList.html.twig`.
- Après livraison : édition ciblée de l'anti-objectif IA dans `forge/vision.md` (`/vision`), et ajout d'une ligne de backlog avec réalignement de `filtre-type-source` (C4.5), livrée de fait par le filtre Type (`/product-backlog`).
