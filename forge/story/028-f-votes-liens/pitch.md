# Aimer un lien, retrouver les plus appréciés et recevoir chaque lundi le top 5 de la semaine dans Google Chat

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/028-f-votes-liens/`
> **Amont** : aucun

Les membres peuvent dire « j'aime » sur un lien d'un collègue ou d'une source suivie, trier le fil par « Plus appréciés » en gardant leurs filtres et leur recherche, et, si un admin l'active, recevoir chaque lundi à 10 h dans Google Chat les cinq liens de la semaine précédente les plus appréciés. L'avis collectif devient un signal de qualité, pour retrouver un lien et pour attiser la curiosité.

## Contexte

Aujourd'hui, Radar classe les liens par besoin et les présente du plus récent au plus ancien. Rien ne distingue un lien que dix collègues ont trouvé précieux d'un article publié automatiquement que personne n'a ouvert. Quand un membre cherche « ce qu'on a repéré sur les tests mobiles », il obtient une liste chronologique. Il doit ouvrir les cartes une à une pour deviner lesquelles valent le détour. Plus les sources suivies publient, plus ce tri devient coûteux.

Côté curiosité, l'annonce d'un lien dans Google Chat ne dit rien de son accueil. Une bonne trouvaille passée inaperçue le jour de son annonce disparaît dans le flux. Sans signal d'appréciation, la base grossit sans hiérarchie, et le moment où elle aurait de la valeur (un choix technique, un état de l'art) reste une fouille.

## Alignement vision

- **Problème adressé** : direct. « Retrouver par besoin » gagne un tri par appréciation. Dans une catégorie ou une recherche, les liens jugés utiles par l'équipe remontent en premier.
- **Audience servie** : tous les membres. Le développeur qui doit faire un choix part des liens que ses collègues ont aimés. Les lecteurs de Google Chat reçoivent une sélection hebdomadaire. Les admins activent le top hebdo.
- **Principes respectés** : principe 1, rien ne change à l'ajout et le vote est un clic facultatif. Principe 2, le compteur se lit sur la carte sans clic. Principe 4, Google Chat reste le haut-parleur : le top hebdo y annonce, la carte vit dans Radar. Anti-objectif « outil de reporting » et règle R9 : le vote est anonyme, et ni la carte ni le top hebdo ne nomment de personne. Anti-objectif « lieu de discussion » : un « j'aime » n'est pas un commentaire.
- **Hypothèse testée** : aucune directement. La part de membres qui votent indiquera si l'outil est fréquenté au-delà de l'ajout.
- **Impact North Star** : direct mais partiel. Le tri « Plus appréciés » compte tous les votes depuis toujours : il fait remonter des liens anciens bien notés. Le top hebdo ramène l'équipe dans Radar chaque lundi.

## Utilisateurs concernés

- **Membre** (tout compte actif) : aime ou n'aime plus un lien qu'il n'a pas posté, voit le nombre de « j'aime » de chaque carte, trie le fil par « Plus appréciés ». Il lit le top hebdo dans Google Chat s'il est activé.
- **Posteur** : voit combien de collègues ont aimé son lien, sans savoir qui. Il ne peut pas aimer son propre lien.
- **Admin** (compte au statut admin, ou admin permanent) : active ou désactive le top hebdo et choisit son channel dans l'onglet « Channels ».
- **Admin permanent** : aucun changement particulier au-delà du rôle d'admin.

## User Stories

- En tant que **membre**, je veux aimer un lien en un clic depuis sa carte afin de signaler à l'équipe qu'il vaut le détour.
- En tant que **membre**, je veux retirer mon « j'aime » afin de corriger un clic par erreur ou un avis qui a changé.
- En tant que **membre**, je veux voir sur chaque carte combien de collègues l'ont aimée, et si je l'ai aimée moi-même, afin de juger le lien sans l'ouvrir.
- En tant que **membre**, je veux trier le fil par « Plus appréciés » en gardant ma recherche et mes filtres afin de trouver d'abord les liens que l'équipe a jugés utiles sur mon besoin.
- En tant que **posteur**, je veux NE PAS pouvoir aimer mon propre lien afin que le compteur ne reflète que l'avis de mes collègues.
- En tant que **membre**, je veux NE PAS voir qui a aimé un lien afin que le vote reste un avis libre, et non une trace de qui apprécie quoi.
- En tant qu'**admin**, je veux activer l'envoi du top hebdo et choisir son channel afin que l'équipe reçoive la sélection là où elle lit déjà les annonces.
- En tant que **lecteur de Google Chat**, je veux recevoir chaque lundi à 10 h les cinq liens de la semaine passée les plus appréciés afin de rattraper les meilleures trouvailles que j'ai manquées.
- En tant que **lecteur de Google Chat**, je veux NE PAS recevoir de top vide afin de ne pas apprendre à ignorer ce message.

## Règles métier

1. **Un « j'aime » par membre et par lien** : un membre aime un lien ou ne l'aime pas. Un second clic retire son « j'aime ». Il n'existe ni note, ni vote négatif.
2. **Tous les liens se votent** : liens des membres, articles publiés par une source suivie, liens « à classer ». Seule exception : le posteur ne peut pas aimer son propre lien.
3. **Vote anonyme** : la carte affiche le nombre de « j'aime » et indique au membre s'il a lui-même aimé le lien. Aucun écran, aucun message ni aucun export ne liste les membres qui ont aimé un lien (R9).
4. **Tri « Plus appréciés »** : le fil propose deux tris, « Plus récents » (par défaut, comportement actuel) et « Plus appréciés ». Le tri se cumule avec la recherche par mot et tous les filtres existants (catégorie, équipe, type de source, famille, à classer).
5. **Comptage du tri** : « Plus appréciés » compte tous les « j'aime » d'un lien, depuis toujours. À nombre égal, le lien le plus récent passe devant.
6. **Top hebdo, contenu** : chaque lundi à 10 h, heure de Paris, le top retient les liens ajoutés dans Radar du lundi 0 h au dimanche 23 h 59 de la semaine précédente. Il les classe par nombre de « j'aime ». Il ne garde que les cinq premiers, et seulement ceux qui ont au moins un « j'aime ». Il peut donc en compter moins de cinq.
7. **Top hebdo, égalités** : à nombre égal de « j'aime », le lien ajouté le plus tôt dans la semaine passe devant.
8. **Top hebdo, semaine sans vote** : si aucun lien de la semaine n'a de « j'aime », aucun message n'est envoyé.
9. **Top hebdo, liens repris de l'historique** : les liens repris de l'historique Google Chat n'entrent jamais dans le top, comme ils ne sont jamais annoncés. Un lien « à classer » compte dès son arrivée.
10. **Top hebdo, message** : pour chaque lien, le message montre le rang, le titre, le nombre de « j'aime », les catégories et un lien vers la carte dans Radar. Il ne nomme ni le posteur ni les votants.
11. **Top hebdo, activation** : il est désactivé par défaut. Un admin l'active ou le désactive dans l'onglet « Channels » en choisissant son channel dans la liste. Tant que le top est désactivé, aucun channel n'est présélectionné : « vide » veut dire « désactivé », pas « suit le channel par défaut ». Tant qu'aucun channel par défaut n'existe, le top hebdo ne peut pas être activé.
12. **Top hebdo, protection du channel** : un channel choisi pour le top hebdo ne se supprime pas, comme un channel du routage des annonces. Le refus indique où il sert.
13. **Horaire fixe** : le jour (lundi) et l'heure (10 h, Paris) ne se règlent pas.
14. **Un seul top par semaine** : le top d'une semaine n'est envoyé qu'une fois, même si l'envoi est relancé.
15. **Compte désactivé** : les « j'aime » d'un compte désactivé restent comptés.
16. **Lien supprimé** : ses « j'aime » disparaissent avec lui. S'il n'a pas encore été envoyé, il ne figure pas dans le top.

## Critères d'acceptation

- [x] Un membre aime le lien d'un collègue depuis sa carte : le compteur augmente de 1 et la carte montre qu'il l'a aimé.
- [x] Un second clic retire son « j'aime » et le compteur diminue de 1.
- [x] Sur ses propres liens, le posteur ne peut pas aimer : le bouton est absent ou inactif, et une tentative directe est refusée.
- [x] Un article publié par une source suivie et un lien « à classer » peuvent être aimés.
- [x] Aucun écran ne montre qui a aimé un lien.
- [x] Le fil propose le tri « Plus appréciés » : les liens apparaissent du plus aimé au moins aimé, et à égalité du plus récent au plus ancien.
- [x] Le tri « Plus appréciés » se combine avec une recherche par mot et avec chaque filtre existant.
- [x] Sans choix de tri, le fil reste du plus récent au plus ancien.
- [x] Un membre qui n'est pas admin ne voit pas le réglage du top hebdo.
- [x] Un admin active le top hebdo en choisissant son channel, peut en changer et peut le désactiver.
- [x] La suppression d'un channel choisi pour le top hebdo est refusée, avec un message qui dit où il sert.
- [x] Le lundi à 10 h, avec le top activé, le channel choisi reçoit au plus cinq liens ajoutés la semaine précédente. Ils sont classés par « j'aime » et, à égalité, par ordre d'ajout.
- [x] Un lien sans « j'aime » ou repris de l'historique n'apparaît pas dans le top.
- [x] Le message du top ne contient le nom ni du posteur ni d'un votant. Chaque lien renvoie vers sa carte Radar.
- [x] Une semaine sans aucun « j'aime » ne produit aucun message.
- [x] Le top désactivé n'envoie rien.
- [x] Le top d'une semaine n'est pas envoyé deux fois.

## Hors scope

- **Note en étoiles, vote négatif, réactions variées** : un « j'aime » binaire suffit et ne crée pas de friction sur le lien d'un collègue.
- **Liste ou nombre de votants nominatifs, classement des posteurs les plus aimés** : interdits par l'anti-objectif « outil de reporting » (R9).
- **Voter depuis l'extension navigateur, l'app iPhone, le serveur MCP ou depuis Google Chat** : le vote se fait dans Radar. À ouvrir dans une story suivante si le besoin apparaît.
- **Tri « Plus appréciés » sur une période choisie (semaine, mois)** : le tri compte depuis toujours, et le top hebdo couvre la fraîcheur.
- **Page « Top » séparée du fil** : le tri du fil la remplace.
- **Top mensuel, top par équipe ou par catégorie** : non demandés.
- **Jour et heure d'envoi réglables** : horaire fixe, lundi à 10 h.
- **Bouton « Tester le top » ou envoi à la demande** : le test d'un channel existe déjà.
- **Commentaires sur un lien** : anti-objectif « lieu de discussion ».
- **Notification au posteur quand son lien est aimé**.

## Impacts transverses

- **Traduction / langues** : non, l'interface reste en français seul. Nouveaux libellés : bouton « J'aime » et son état, compteur, tri « Plus récents / Plus appréciés », réglage « Top hebdo » (activation, channel), texte du message hebdo, message de refus de suppression d'un channel.
- **Droits d'accès** : voter et trier sont ouverts à tout membre connecté (R1). Le réglage du top hebdo est réservé aux admins, comme la gestion des channels (R13).
- **Cloisonnement des données** : non concerné, Radar est mono-organisation. Tous les membres voient les mêmes compteurs.
- **Apparence / déclinaisons** : le compteur et le bouton « J'aime » apparaissent sur toutes les variantes de carte (GitHub, YouTube, X, image, article, carte de repli, carte « à classer »).
- **Exposition à des tiers** : le top hebdo part vers Google Chat, sans nom de personne. L'annonce d'un ajout ne change pas et n'affiche pas de compteur.
- **Emails / notifications** : un message Google Chat hebdomadaire, s'il est activé. Aucun email.
- **Données existantes** : les liens existants démarrent à zéro « j'aime ». Rien n'est repris.
- **Comportement par défaut** : le fil reste trié du plus récent au plus ancien, et le top hebdo est désactivé tant qu'un admin ne l'active pas.

## Questions ouvertes

_(aucune — toutes les branches du cadrage ont été tranchées.)_

---

## Annexe — Pistes pour le plan

- Le fil est le Live Component `src/Twig/Components/LinkList.php`. Il porte déjà la recherche et les filtres en `LiveProp` mappés dans l'URL (`categorie`, `team`, `type`, `famille`, `a-classer`). Un `LiveProp` de tri sur le même modèle paraît naturel. À confirmer : le tri par compteur dans le repository, avec la pagination par fenêtre (`WindowPage`).
- Un vote = un couple (membre, lien) unique, à confirmer en contrainte d'unicité. La suppression d'un lien supprime ses votes en cascade. Attention : les clés étrangères SQLite ne sont pas appliquées dans le projet (dette de la story 026). La cascade doit donc être gérée côté Doctrine ou applicatif.
- Le compteur affiché sur chaque carte suggère une agrégation dans la requête du fil, pour éviter un N+1, ou un compteur dénormalisé sur le lien. À arbitrer au plan.
- Le top hebdo peut s'ajouter au planning `App\Schedule` (`src/Schedule.php`), qui utilise déjà des expressions cron à l'heure de Paris (passage de l'IA). Piste : cron `0 10 * * 1`, Europe/Paris.
- L'envoi peut réutiliser `App\Service\AnnouncementChannelTransportFactory` et le traitement async de `SendAnnouncement`. Le message hebdo est une carte Google Chat différente de l'annonce d'un lien.
- Réglage du top : un champ sur la page `AdminAnnouncementChannelController`, sur le modèle du routage `AnnouncementRule`. La protection contre la suppression d'un channel suit le refus existant du routage.
- « Un seul top par semaine » (règle 14) suggère de retenir la dernière semaine envoyée, pour qu'une relance du worker ne double pas l'envoi.
- La date de référence est la date d'ajout dans Radar, pas la date d'origine (R10), pour exclure naturellement les liens repris de l'historique. À vérifier sur `Link`.
- Le bouton « J'aime » peut être une `LiveAction` ou un petit formulaire avec jeton CSRF. Comme les autres actions de carte, refus serveur si le membre est le posteur.
