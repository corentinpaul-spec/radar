# Donner à l'admin permanent une vue d'administration des liens et lui réserver la gestion des comptes

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/023-f-vue-admin-liens/`
> **Amont** : aucun

L'admin permanent dispose d'une liste de tous les liens de Radar. Il y voit d'un coup d'œil lesquels ont été annoncés dans Chat, lesquels sont sans catégorie ou sans description, et d'où vient leur description. Il peut trier, filtrer et supprimer plusieurs liens à la fois. La gestion des comptes lui est désormais réservée, et les autres admins gardent leurs autres gestes.

## Contexte

Aujourd'hui, l'administration est partagée : tout compte qui a le statut admin gère les sources, les comptes, l'équipe des catégories, et peut supprimer un lien ou relancer son annonce depuis sa carte. N'importe quel admin peut donc créer des comptes, en désactiver, ou donner le statut admin à un collègue. Le porteur du projet, qui est l'admin permanent, n'a aucun moyen de garder la main sur qui entre dans Radar et qui l'administre.

L'état de la base, lui, ne se lit nulle part. La suppression n'existe que carte par carte, depuis le fil. Pour savoir quels liens n'ont jamais été annoncés, lesquels attendent encore un classement, lesquels n'ont pas de description ou ont un aperçu cassé, il faut parcourir le fil à l'œil. Avec 250 à 1 000 liens par an, le ménage devient impraticable, et une base qui se dégrade sans qu'on le voie affaiblit le « retrouver des mois plus tard ». Une génération de description par IA est aussi annoncée : il faudra alors distinguer les descriptions qu'elle a produites des autres.

## Alignement vision

- **Problème adressé** : garder une base fiable et complète, pour que ce qu'on retrouve des mois plus tard mérite d'être retrouvé.
- **Audience servie** : le porteur du projet, en tant qu'admin permanent. Les membres en bénéficient indirectement, par une base plus propre.
- **Principes respectés** : le principe 5 (classement collectif) n'est pas touché, puisque la vue ne classe ni ne reclasse rien. Les liens « à classer » y sont seulement repérables. R9 est respectée : le posteur est affiché, comme sur la carte, mais la vue ne permet ni de filtrer ni de trier par posteur. Elle ne devient donc pas une vue « qui contribue combien ».
- **Tension assumée** : la vision refuse à court terme le « résumé automatique par IA ». Cette story ne génère rien : elle prévoit seulement le marqueur « décrit par l'IA », qui restera vide tant que la génération n'existe pas. Lancer cette génération demandera d'abord d'éditer la vision.
- **Hypothèse testée** : l'hypothèse 4 (« les liens à classer finissent classés »). Le filtre « à classer » donne au porteur une lecture directe de leur accumulation.
- **Impact North Star** : neutre à légèrement négatif. Les ouvertures d'un lien supprimé ne comptent plus, comme dans la story 018. Cet effet est assumé, car la suppression reste un geste de ménage.

## Utilisateurs concernés

- **Admin permanent** (le compte désigné par la configuration) — gagne la vue d'administration des liens, avec suppression multiple. Il est désormais le seul à gérer les comptes.
- **Admin par statut** (compte à qui on a donné le statut admin) — perd la gestion des comptes et n'a pas accès à la nouvelle vue. Il garde les sources suivies, l'équipe des catégories, la relance d'annonce et la suppression depuis la carte.
- **Membre** — aucun changement perçu.
- **Posteur** — un de ses liens peut être supprimé dans un lot par l'admin permanent, sans notification, comme aujourd'hui depuis la carte.

## User Stories

- En tant qu'**admin permanent**, je veux être le seul à créer, modifier, désactiver ou réactiver un compte, et à donner ou retirer le statut admin, afin de garder la main sur qui entre dans Radar et qui l'administre.
- En tant qu'**admin permanent**, je veux voir tous les liens dans une liste avec, pour chacun, son annonce, ses catégories, sa description et sa provenance, son contexte, son origine et l'état de son aperçu, afin de juger l'état de la base d'un coup d'œil.
- En tant qu'**admin permanent**, je veux filtrer les liens jamais annoncés, à classer, sans description, en aperçu en échec, ou selon la provenance de leur description, afin de cibler un ménage précis.
- En tant qu'**admin permanent**, je veux filtrer par origine, par type de source et par mot, afin de retrouver un lien ou un lot de liens dans la liste.
- En tant qu'**admin permanent**, je veux trier par date d'ajout ou par date d'annonce afin de voir d'abord les liens récents ou ceux annoncés il y a longtemps.
- En tant qu'**admin permanent**, je veux sélectionner plusieurs liens et les supprimer en une fois, après une confirmation qui liste leurs titres, afin de nettoyer la base sans retirer un lien par erreur.
- En tant qu'**admin permanent**, je veux ouvrir la carte Radar d'un lien depuis la liste afin de le regarder en détail avant de décider.
- En tant qu'**admin par statut**, je veux continuer à gérer les sources, l'équipe des catégories, et à relancer ou supprimer un lien depuis sa carte, afin de partager l'animation de Radar sans gérer les comptes.
- En tant qu'**admin par statut**, je ne veux PAS voir les onglets « Comptes » et « Liens » afin que l'administration ne me propose que ce que j'ai le droit de faire.

## Règles métier

**Répartition des droits**

1. La gestion des comptes est réservée à l'admin permanent : créer, modifier, désactiver, réactiver, donner ou retirer le statut admin. La vue d'administration des liens et sa suppression multiple lui sont aussi réservées.
2. Les admins par statut gardent les sources suivies, l'équipe des catégories, ainsi que la relance d'annonce et la suppression d'un lien depuis le menu « … » de sa carte. L'admin permanent a tous ces droits aussi.
3. Les onglets « Comptes » et « Liens » de l'administration n'apparaissent qu'à l'admin permanent. Un admin par statut qui ouvre directement l'une de ces pages est refusé.
4. Si aucun admin permanent n'est configuré, personne n'accède à la gestion des comptes ni à la vue des liens. Les admins par statut gardent leurs gestes de la règle 2.
5. L'admin permanent garde toujours son statut et ne peut pas être désactivé, comme aujourd'hui.

**Contenu de la liste**

6. La liste contient tous les liens de Radar, quelle que soit leur origine : ajoutés par un membre, arrivés par une source suivie, repris de l'historique, ou partagés depuis l'iPhone et encore à classer.
7. Chaque ligne montre : le titre, ou l'adresse à défaut ; le type de source ; le posteur, ou le nom de la source suivie ; la date d'ajout ; les catégories, ou « à classer » s'il n'y en a aucune ; la date de la dernière annonce, ou « jamais annoncé » ; la présence d'une description et sa provenance ; la présence d'un contexte ; l'origine ; l'état de l'aperçu (en attente, réussi, en échec).
8. La date d'ajout d'un lien repris de l'historique est sa date d'origine, comme partout dans Radar.
9. Chaque ligne permet d'ouvrir la carte Radar du lien. La liste ne propose aucune autre action par ligne : la relance d'annonce reste sur la carte.
10. La liste se parcourt par pages et affiche le nombre total de liens qui correspondent aux filtres en cours.

**Provenance de la description**

11. Chaque lien sait d'où vient sa description : de la page d'origine (aperçu), de l'IA, ou d'une saisie à la main. Un lien sans description n'a pas de provenance.
12. Aujourd'hui, seule la provenance « page » est produite. Les provenances « IA » et « saisie à la main » existent déjà dans le filtre et l'affichage, mais elles ne concerneront des liens qu'une fois livrées les stories qui produisent ces descriptions.
13. Cette story ne permet ni de générer ni de saisir une description.

**Filtres et tri**

14. Filtres proposés : annonce (annoncé / jamais annoncé), catégories (classé / à classer), description (avec / sans), provenance de la description (page / IA / saisie à la main), origine (membre / source suivie / reprise de l'historique), aperçu en échec, type de source, et recherche par mot dans le titre et l'adresse.
15. Les filtres se cumulent : un lien n'apparaît que s'il satisfait tous les filtres actifs.
16. On ne peut ni filtrer ni trier par posteur (R9).
17. Le tri porte sur la date d'ajout (par défaut, les plus récents d'abord) ou sur la date de la dernière annonce. Les liens jamais annoncés viennent après les liens annoncés, quel que soit le sens du tri.
18. Après une suppression, l'admin revient sur la liste avec les mêmes filtres et le même tri.

**Suppression multiple**

19. L'admin permanent sélectionne un ou plusieurs liens parmi les lignes affichées, puis les supprime en une fois. Une sélection globale ne porte que sur les lignes affichées, jamais sur des liens que l'admin ne voit pas.
20. La suppression demande une confirmation qui indique le nombre de liens et liste leurs titres, ou leur adresse à défaut. Annuler ne change rien.
21. Chaque lien supprimé suit les règles de la story 018 : la suppression est définitive ; il disparaît du fil, des catégories et de la recherche ; ses ouvertures sont effacées ; ses catégories sont conservées ; son adresse redevient libre ; un article de source ne revient pas lors d'une relève normale ; Radar ne publie rien dans Chat ; un lien supprimé avant la mise en file de son annonce n'est jamais annoncé.
22. Un lien sélectionné mais déjà supprimé entre-temps, par exemple depuis sa carte, est ignoré. Le message de retour indique le nombre de liens réellement supprimés.

**Affichage**

23. La vue est conçue pour ordinateur. Sur téléphone, la liste reste lisible et ses filtres utilisables, mais la sélection multiple n'y a pas d'exigence de confort.
24. La vue s'affiche correctement en thème clair et en thème sombre, et ses libellés sont en français.

## Critères d'acceptation

**Répartition des droits**

- [x] L'admin permanent voit les onglets « Comptes » et « Liens » et peut créer un compte, en modifier un, le désactiver, le réactiver, et donner ou retirer le statut admin.
- [x] Un admin par statut ne voit pas les onglets « Comptes » et « Liens ». S'il ouvre directement l'une de ces pages, ou tente une action sur les comptes ou une suppression multiple, il est refusé.
- [x] Un admin par statut gère toujours les sources et l'équipe des catégories, et peut relancer l'annonce d'un lien ou le supprimer depuis le menu « … » de sa carte.
- [x] Un membre non admin ne voit aucune de ces pages et y est refusé.
- [x] Sans admin permanent configuré, aucun compte n'accède à la gestion des comptes ni à la vue des liens.

**Liste et indicateurs**

- [x] La liste contient les liens de toutes les origines, y compris ceux à classer et ceux repris de l'historique.
- [x] Chaque ligne affiche le titre (ou l'adresse), le type, le posteur (ou la source), la date d'ajout, les catégories (ou « à classer »), la dernière annonce (ou « jamais annoncé »), la présence et la provenance de la description, la présence du contexte, l'origine et l'état de l'aperçu.
- [x] Un lien repris de l'historique affiche sa date d'origine.
- [x] Une ligne ouvre la carte Radar du lien.
- [x] Le nombre total de liens correspondant aux filtres est affiché, et la liste se parcourt par pages.

**Provenance**

- [x] Un lien dont l'aperçu a fourni une description affiche la provenance « page ».
- [x] Un lien sans description n'affiche aucune provenance.
- [x] Les liens existants avant la livraison affichent la bonne provenance, ou aucune s'ils n'ont pas de description.
- [x] Le filtre propose les trois provenances ; « IA » et « saisie à la main » ne renvoient aucun lien tant que ces descriptions n'existent pas.

**Filtres et tri**

- [x] Chaque filtre de la règle 14 réduit la liste aux seuls liens concernés.
- [x] Deux filtres combinés, par exemple « jamais annoncé » et « source suivie », ne montrent que les liens qui satisfont les deux.
- [x] La recherche par mot retrouve un lien par un mot de son titre ou de son adresse.
- [x] La vue ne propose ni filtre ni tri par posteur.
- [x] Le tri par date d'ajout et le tri par date d'annonce fonctionnent dans les deux sens, et les liens jamais annoncés restent en fin de liste.

**Suppression multiple**

- [x] Après sélection de plusieurs liens, la confirmation affiche leur nombre et leurs titres (ou adresses).
- [x] Annuler la confirmation ne supprime rien.
- [x] Après confirmation, les liens supprimés n'apparaissent plus dans le fil, leurs catégories, la recherche ni la liste, et leur page détaillée est introuvable.
- [x] Une suppression multiple n'envoie aucun message dans Chat.
- [x] Après la suppression, la liste conserve les filtres et le tri en cours.
- [x] Une sélection globale ne supprime que les liens affichés.
- [x] Un lien supprimé entre-temps depuis sa carte est ignoré, et le message de retour donne le nombre réellement supprimé.

**Affichage**

- [x] La liste et ses filtres sont lisibles et utilisables sur téléphone, en thème clair comme en thème sombre.

## Hors scope

- **Génération de description par IA** : une story à venir, qui demande d'abord d'éditer la vision. Ici, seul le marqueur de provenance est prévu.
- **Saisie ou correction d'une description à la main** : la provenance « saisie à la main » est prévue, mais pas le geste qui la produit.
- **Classement ou reclassement depuis la vue** : le classement reste collectif, sur les cartes (principe 5, `reclassement-collectif`).
- **Relance d'annonce depuis la liste, unitaire ou multiple** : elle reste sur la carte, pour éviter de spammer l'espace Chat.
- **Filtre ou tri par posteur** : contraire à R9.
- **Filtre « sans contexte »** : le contexte est affiché, mais pas filtrable.
- **Corbeille, restauration, liste de liens interdits** : la suppression reste définitive, comme dans la story 018.
- **Notification au posteur d'un lien supprimé** : inchangé par rapport à la story 018.
- **Nouveaux niveaux de droits configurables** : seule existe la répartition entre admin permanent et admins par statut.
- **Administration des flux RSS dans la nouvelle vue** : les sources suivies gardent leur onglet.

## Impacts transverses

- **Traduction / langues** : nouveaux libellés en français uniquement.
- **Droits d'accès** : nouvelle frontière entre l'admin permanent et les admins par statut. La gestion des comptes, aujourd'hui ouverte à tous les admins, devient réservée au permanent. Les droits des membres ne changent pas.
- **Cloisonnement des données** : non, tout reste partagé entre membres. La vue expose le posteur comme la carte, sans agrégat par personne.
- **Apparence / déclinaisons** : thème clair et sombre. La vue est pensée pour ordinateur et reste lisible sur téléphone.
- **Exposition à des tiers** : non. Rien de nouveau n'est envoyé à Google Chat ni ailleurs.
- **Emails / notifications** : non. Une suppression multiple ne publie rien dans Chat.
- **Données existantes** : chaque lien existant reçoit la provenance « page » s'il a une description, et aucune sinon. Les admins par statut en production perdent la gestion des comptes à la livraison, sans perte de données. Le porteur les prévient lui-même s'il le juge utile.
- **Comportement par défaut** : rien ne change pour les membres. Les admins par statut ne voient plus l'onglet « Comptes ».

## Questions ouvertes

- **Réalignement du backlog** : R13 et C1.8 décrivent une gestion des comptes ouverte à tous les admins, et aucune ligne ni capacité ne couvre la vue d'administration des liens. Options : (a) réaligner à la clôture de la story, (b) avant le plan. Recommandé : (a), via `/forge:sync` ou `/forge:product-backlog`, comme pour la story 018 : ces fichiers ne relèvent pas du pitch. → tranché : (a), réaligné par `/forge:sync`.
- **Taille des pages de la liste** : combien de liens par page pour qu'une passe de ménage reste confortable sans rendre la sélection globale risquée. Options : (a) une taille fixe choisie au plan, (b) une taille réglable par l'admin. Recommandé : (a), aucun besoin de réglage n'a été exprimé. → tranché : (a), 50 liens par page (plan).

---

## Annexe — Pistes pour le plan

- `AdminManager::isPermanent()` existe déjà (`src/Service/AdminManager.php:28`). Un attribut de voter dédié, à côté de `AdminVoter::ADMIN`, protégerait `AdminUserController` et la nouvelle vue. `templates/admin/_tabs.html.twig` conditionnerait les onglets « Comptes » et « Liens ».
- `UserEditionType` et `UserManager` gèrent déjà le verrou de l'admin permanent (`src/Service/UserManager.php:60,83`). Les règles « un admin ne se retire pas son statut » restent valables pour le permanent.
- Les indicateurs se lisent sur `Link` : `announcedAt`, `previewStatus`, `seeded`, `source`, `channel`, `categories` (`isUnclassified()`), `description`, `context`. Seule la provenance de la description est nouvelle : une colonne à enum backed dans `src/Enum/Type/`, une migration et un backfill (`description` non nulle → page). `applyPreview()` la poserait.
- Suppression multiple : réutiliser la suppression de `LinkManager` (story 018, `AdminLinkController::remove`), en POST protégé par CSRF et en ignorant les identifiants déjà disparus. L'effacement de `link_category` en DBAL et de `LinkBannerStore` / `LinkAnnouncer::forget()` est à reprendre tel quel.
- Filtres et tri en QueryBuilder dans `LinkRepository`, avec filtres en paramètres de requête pour la règle 18. La pagination du fil (story 010) et la recherche (`src/Search`, story 007) sont des points de départ, à confirmer pour la recherche limitée au titre et à l'adresse.
- `AdminLinkController` (`/admin/liens`) existe déjà pour `show`, `reannounce` et `remove` : la liste s'y insère naturellement.
