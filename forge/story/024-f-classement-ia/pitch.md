# L'IA classe les liens « à classer », décrit ceux qui n'ont pas de description et garde les catégories cohérentes

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/024-f-classement-ia/`
> **Amont** : aucun

Deux fois par jour, et à la demande de l'admin permanent, une IA classe les liens arrivés « à classer », écrit une phrase de description pour les liens qui n'en ont pas, et annonce dans Google Chat les liens qu'elle vient de classer. Lancée à la main, elle remet aussi le référentiel de catégories en cohérence en renommant ou en fusionnant des catégories.

## Contexte

Deux sortes de liens restent incomplets dans Radar. Les liens partagés en un geste depuis l'iPhone arrivent sans catégorie, signalés « à classer ». Ils ne sont ni retrouvables par besoin ni annoncés tant qu'un membre ne prend pas le temps de les classer. D'autres liens n'ont pas de description, parce que leur page n'en expose pas : c'est le cas nominal pour X/Twitter, et fréquent pour les images ou les pages pauvres en métadonnées. Leur carte se lit mal sans clic, et la recherche par mot y trouve moins de prise.

Le référentiel de catégories dérive par ailleurs au fil des créations à la volée : quasi-doublons, noms qui décrivent une rubrique plutôt qu'un besoin. La fusion et le renommage collectifs ne sont pas encore livrés. Si rien ne change, les liens « à classer » s'accumulent, ce qui menace l'hypothèse 4. Les cartes sans description restent muettes, et les doublons de catégories dispersent ce que l'équipe cherche (hypothèse 3).

## Alignement vision

- **Problème adressé** : retrouver par besoin. Un lien classé et décrit devient retrouvable par catégorie et par mot, des mois plus tard.
- **Audience servie** : tous les membres, qui retrouvent et lisent mieux les liens. Le porteur du projet partage depuis l'iPhone sans que ses liens restent en souffrance. L'admin permanent garde un référentiel propre sans tout reprendre à la main.
- **Principes respectés** :
  - Principe 1 (ajout en moins de 15 secondes) : l'IA passe après coup et n'ajoute rien à l'ajout.
  - Principe 2 (une carte se lit sans clic) : une description comble les cartes muettes.
  - Principes 4 et 5, édités le 2026-11-29 pour cette story : l'IA classe un lien « à classer » et ce classement déclenche son annonce. Elle crée une catégorie-besoin quand aucune ne convient. Tout ce qu'elle pose reste reclassable.
  - **Tension assumée** avec « pas de curateur unique » : à la demande de l'admin permanent, l'IA renomme et fusionne des catégories sans validation préalable. C'est une exception inscrite dans la vision, et chaque passage est journalisé.
  - L'anti-objectif « Laisser l'IA remplacer le jugement de l'équipe » borne la feature : l'IA ne retire pas à un lien une catégorie posée par un membre (hors fusion), et ne touche ni au contexte du posteur ni à une description saisie à la main.
- **Hypothèse testée** :
  - Hypothèse 4 (les liens « à classer » finissent classés) : la feature la rend largement vraie par construction, ce qui réduit la valeur de sa mesure.
  - Hypothèse 3 (cohérence des catégories) : la mise en cohérence par l'IA devient le moyen de la tenir, plutôt qu'un simple constat.
- **Impact North Star** : indirect. Des liens mieux classés et décrits sont plus souvent retrouvés et rouverts après 30 jours.

## Utilisateurs concernés

- **Admin permanent** (seul compte à accéder à la liste d'administration des liens) — lance un passage à la demande, déclenche la mise en cohérence des catégories et consulte le journal des passages.
- **Membres** — voient des liens « à classer » se classer seuls et des descriptions apparaître, toujours marquées « IA ». Ils voient aussi certaines catégories renommées ou fusionnées. Ils gardent le droit de reclasser et de compléter.
- **Posteur d'un lien partagé depuis l'iPhone** — son lien est classé et annoncé sans qu'il ait à revenir dans Radar.
- **Espace Google Chat** — reçoit l'annonce des liens que l'IA vient de classer, comme pour un classement par un membre.
- **Admins non permanents** — aucun changement perçu.

## User Stories

- En tant que **membre**, je veux qu'un lien partagé « à classer » soit classé dans les heures qui suivent, afin qu'il soit retrouvable par besoin et annoncé sans attendre qu'un collègue s'en charge.
- En tant que **membre**, je veux qu'un lien sans description en reçoive une phrase courte, afin de juger la carte sans cliquer.
- En tant que **membre**, je veux voir qu'une catégorie ou une description vient de l'IA, afin de savoir ce que je peux corriger et quel crédit lui accorder.
- En tant que **membre**, je veux que l'IA ne touche jamais au contexte que j'ai écrit ni aux catégories que j'ai posées, afin que mon jugement ne soit pas remplacé.
- En tant qu'**admin permanent**, je veux lancer un passage à la demande, afin de rattraper le stock sans attendre le prochain passage planifié.
- En tant qu'**admin permanent**, je veux que la mise en cohérence des catégories n'ait lieu que lorsque je la lance, afin que le référentiel ne change pas dans le dos de l'équipe deux fois par jour.
- En tant qu'**admin permanent**, je veux consulter le journal de chaque passage, afin de savoir ce que l'IA a classé, décrit, créé, renommé ou fusionné, et ce qui a échoué.
- En tant que **membre**, je ne veux **pas** qu'un lien déjà annoncé soit annoncé une seconde fois parce que l'IA lui a ajouté une description.
- En tant qu'**admin permanent**, je veux faire une passe complète depuis Claude Code sur mon poste, sans plafond, afin de rattraper tout le stock avec mon propre assistant, sans coût d'IA pour Radar.

## Règles métier

**Déclenchement et droits**

1. Un passage a lieu automatiquement deux fois par jour, à 11 h et à 16 h, heure de Paris.
2. L'admin permanent peut aussi lancer un passage à la demande depuis la liste d'administration des liens. Aucun autre compte ne le peut.
3. Un seul passage à la fois : un lancement demandé pendant un passage en cours, ou déjà en attente, est refusé, avec le message « passage en cours ».

**Classement**

4. Un passage planifié classe et décrit les liens. Un passage lancé à la main fait de même, puis remet le référentiel de catégories en cohérence (règles 17 à 21).
5. L'IA classe uniquement les liens « à classer » (sans aucune catégorie). Elle n'ajoute ni ne retire de catégorie à un lien déjà classé.
6. Elle pose une à trois catégories, de préférence parmi les catégories existantes. Quand aucune ne convient, elle crée une catégorie-besoin, nommée comme un problème à résoudre et non comme une rubrique.
7. Une catégorie créée par l'IA n'a pas d'équipe. Seul un admin la lui attribue, comme aujourd'hui.
8. Le classement par l'IA vaut premier classement. Le lien est annoncé dans Google Chat, sauf s'il vient de l'amorçage (jamais annoncé).

**Description**

9. L'IA écrit une description pour tout lien qui n'en a pas, qu'il vienne d'un membre, d'une source suivie ou de l'amorçage.
10. La description tient en une phrase simple et courte, en français, et dit ce que le lien apporte.
11. L'IA ne remplace jamais une description existante, qu'elle vienne de la page ou d'une saisie à la main.
12. Une relance d'aperçu n'écrase pas une description produite par l'IA. Seule une saisie à la main la remplacera, une fois cette saisie livrée.
13. Ajouter une description à un lien déjà annoncé ne déclenche pas de nouvelle annonce : un lien n'est annoncé qu'une fois.

**Informations transmises à l'IA**

14. Pour classer et décrire, l'IA reçoit l'adresse du lien, son titre, son aperçu, le contexte du posteur et la liste des catégories existantes.

**Priorité à l'humain et échecs**

15. Si un membre classe un lien pendant un passage, l'IA ne touche plus à ce lien. Même chose si une description est saisie entre-temps.
16. Si l'IA échoue sur un lien, ce lien reste inchangé et sera retenté au passage suivant. L'échec est noté au journal.

**Mise en cohérence du référentiel** (passage lancé à la main uniquement)

17. L'IA peut renommer une catégorie, y compris une catégorie créée par un membre. Le renommage s'applique directement, sans validation.
18. L'IA peut fusionner deux catégories quasi doublons. La fusion s'applique directement : les liens de la catégorie absorbée passent dans la catégorie cible, et la catégorie absorbée disparaît. Au plus trois fusions sur 24 heures, tous passages confondus (Radar et Claude Code) ; les suivantes sont ignorées et notées au journal.
19. Un lien qui portait les deux catégories fusionnées n'en garde qu'une. Une fusion n'augmente jamais le nombre de catégories d'un lien.
20. Renommages et fusions ne sont pas annoncés dans Google Chat. Les annonces déjà publiées gardent l'ancien nom.
21. Une fusion n'a pas d'inverse. Le journal en garde la trace : catégorie absorbée, catégorie cible, nombre de liens déplacés.

**Volume, visibilité et journal**

22. Chaque passage traite au plus un nombre plafonné de liens : ceux que l'IA n'a jamais tentés d'abord, les plus récents en tête, puis ceux qu'elle a manqués. Le reste attend le passage suivant.
23. Une carte signale par un marqueur discret « IA » que ses catégories ou sa description viennent de l'IA. L'annonce Chat d'un lien classé par l'IA porte le même marqueur.
24. Chaque passage est journalisé : date, déclenchement (planifié, manuel ou Claude Code), liens classés, liens décrits, catégories créées, renommées et fusionnées, échecs. Seul l'admin permanent consulte le journal.

**Passe depuis Claude Code** (ajout du cadrage technique)

25. L'admin permanent peut connecter Claude Code à Radar par un accès protégé par un secret. Sans secret configuré, l'accès est fermé.
26. Claude Code joue alors le rôle de l'IA : il lit les liens éligibles et les catégories, puis classe, décrit, renomme et fusionne. Radar applique exactement les règles 5 à 21, et pose le marqueur « IA ».
27. Le travail de Claude Code est un passage du journal, ouvert et fermé par Claude Code. Un passage laissé ouvert s'affiche « interrompu » après une heure sans activité. Il ne bloque pas les passages planifiés ou manuels.
28. Une passe depuis Claude Code n'a pas de plafond.

## Critères d'acceptation

- [x] Un lien « à classer » présent avant un passage est classé dans une à trois catégories à l'issue de ce passage, puis annoncé dans Google Chat avec le marqueur « IA ».
- [x] Quand aucune catégorie existante ne convient, le lien est classé dans une nouvelle catégorie, sans équipe, créée par l'IA.
- [x] Un lien d'amorçage sans description reçoit une description, et n'est pas annoncé.
- [x] Un lien déjà classé et annoncé, sans description, reçoit une phrase de description en français et n'est pas réannoncé.
- [x] Un lien déjà classé garde exactement ses catégories après un passage sans mise en cohérence.
- [x] Une description venant de la page reste inchangée après un passage.
- [x] Le contexte du posteur reste inchangé après un passage.
- [x] Après une relance d'aperçu, la description produite par l'IA est toujours affichée.
- [x] La carte d'un lien classé ou décrit par l'IA affiche le marqueur « IA ».
- [x] Les passages planifiés ont lieu à 11 h et à 16 h, et ne renomment ni ne fusionnent aucune catégorie.
- [x] L'admin permanent lance un passage depuis la liste d'administration des liens. Un autre compte ne voit pas ce bouton et ne peut pas lancer de passage.
- [x] Un second lancement pendant un passage en cours est refusé avec le message « passage en cours ».
- [x] Un passage lancé à la main peut renommer une catégorie : tous ses liens affichent le nouveau nom, et rien n'est annoncé dans Google Chat.
- [x] Un passage lancé à la main peut fusionner deux catégories : leurs liens se retrouvent dans la catégorie cible, sans doublon de catégorie sur un même lien, et la catégorie absorbée n'existe plus.
- [x] Un lien classé par un membre pendant un passage garde les catégories posées par ce membre.
- [x] Un échec de l'IA sur un lien laisse ce lien inchangé, apparaît au journal et le lien est retraité au passage suivant.
- [x] Un passage ne traite jamais plus de liens que le plafond fixé, en commençant par les plus récents.
- [x] Le journal d'un passage liste son déclenchement, les liens classés et décrits, les catégories créées, renommées et fusionnées, et les échecs. Il n'est visible que de l'admin permanent.
- [x] Sans le secret, l'accès de Claude Code est refusé. Avec le secret, Claude Code classe un lien « à classer », qui est annoncé avec le marqueur « IA ».
- [x] Une passe depuis Claude Code apparaît au journal avec le déclenchement « Claude Code », et s'affiche « interrompu » après une heure sans activité si elle n'a pas été terminée.

## Hors scope

- **Validation humaine des propositions de l'IA** : tout s'applique directement, sans file d'attente de propositions.
- **Annuler une fusion ou un renommage** : pas de retour arrière. Le journal permet de corriger à la main.
- **Récapitulatif Chat des changements de catégories** : écarté, le journal admin suffit.
- **Reclasser un lien déjà classé** (par un membre ou par l'IA) : story `reclassement-collectif`.
- **Saisie à la main d'une description** : story à venir. Ici, la règle 12 prévoit seulement qu'elle primera sur l'IA.
- **Fusion et renommage par les membres** : story `fusion-categories`. Cette story-ci ne les donne qu'à l'IA.
- **Description d'une catégorie** (le besoin qu'elle couvre) : story `description-categorie`.
- **IA à l'ajout d'un lien** : l'IA passe après coup, l'ajout ne change pas.
- **Attribution d'une équipe par l'IA** : réservée aux admins (R13).

## Impacts transverses

- **Traduction / langues** : non, l'interface est en français uniquement. Les descriptions produites sont en français.
- **Droits d'accès** : le lancement, le journal et l'accès depuis Claude Code sont réservés à l'admin permanent. Les membres ne gagnent aucun droit, et gardent ceux de reclasser et de compléter.
- **Cloisonnement des données** : non, tout est partagé (R8). Le contexte interne du posteur est en revanche transmis à un fournisseur d'IA externe (règle 14), un choix assumé puisque Radar ne contient que de la veille.
- **Apparence / déclinaisons** : marqueur « IA » sur la carte et dans l'annonce Chat. Bouton de lancement et journal dans la liste d'administration des liens.
- **Exposition à des tiers** : oui. Adresse, titre, aperçu, contexte et noms des catégories partent vers le fournisseur d'IA. Un accès protégé par un secret permet à Claude Code, sur le poste de l'admin permanent, de lire et d'écrire ces mêmes données.
- **Emails / notifications** : l'annonce Google Chat des liens classés par l'IA, avec le marqueur « IA ». Aucune autre notification.
- **Données existantes** : oui. Le premier passage trouve tout le stock de liens sans description et de liens « à classer ». Il est rattrapé par lots plafonnés, les plus récents d'abord. Les liens d'amorçage sont décrits sans être annoncés.
- **Comportement par défaut** : sans lancement manuel, les passages planifiés classent et décrivent, mais ne touchent jamais au référentiel de catégories.

## Questions ouvertes

- **Plafond par passage** : nombre de liens traités au plus par passage. Options : (a) une valeur fixe modeste, (b) une valeur réglable par l'admin. Recommandé : (a), qui borne le coût sans ajouter de réglage. La valeur sera fixée au plan. → tranché : (a), 30 liens par passage.
- **Jours des passages planifiés** : options : (a) jours ouvrés seulement, (b) tous les jours. Recommandé : (a), parce qu'une annonce Chat le week-end tombe dans le vide et qu'un lien partagé le samedi est classé le lundi à 11 h. → tranché : (a), du lundi au vendredi.
- **Équipe après une fusion** : quand les deux catégories fusionnées ont des équipes différentes. Options : (a) la cible garde la sienne, ou prend celle de l'absorbée si elle n'en a pas, (b) la cible n'a plus d'équipe. Recommandé : (a), qui ne perd pas un choix fait par un admin. → tranché : (a).
- **Marqueur « IA » après correction** : un membre corrige un classement ou une description de l'IA (corrections livrées par d'autres stories). Options : (a) le marqueur disparaît de ce qui a été corrigé, (b) il reste. Recommandé : (a), parce que le marqueur dit d'où vient ce qui est affiché. À trancher avec `reclassement-collectif`. → tranché pour cette story : le marqueur reste, et la story `reclassement-collectif` reprendra la question.
- **Conservation du journal** : options : (a) tout l'historique, (b) les N derniers passages. Recommandé : (a), le volume est faible (deux passages par jour) et la trace des fusions sert longtemps. → tranché : (a).
- **Mesurer la confiance dans l'IA** : comment savoir que ses classements sont bons. Options : (a) compter ses classements corrigés par un membre, une fois le reclassement livré, (b) un contrôle à l'œil par l'admin sur le journal. Recommandé : (b) d'abord, puis (a) quand `reclassement-collectif` existera. → tranché : (b).

---

## Annexe — Pistes pour le plan

- La provenance `DescriptionOrigin::Ai` existe déjà (story 023) et la liste d'administration la filtre. Il reste à la produire.
- `Link::applyPreview()` réécrit toujours la description : il faut y ajouter une garde pour une description d'origine `Ai` (règle 12).
- Le classement d'un lien « à classer » passe déjà par `LinkClassifier::classify()` et le verrou `LinkLocks`, qui déclenchent l'annonce via `LinkAnnouncer`. Réutiliser ce chemin donne directement les règles 8 et 15.
- Le planning `App\Schedule` (Scheduler) et le transport Messenger `async` existent : un passage peut devenir un message planifié à 11 h et 16 h, et un message dispatché par le bouton admin. Le verrou `symfony/lock` peut porter la règle 3.
- `CategoryManager::rename()` existe ; la fusion n'existe pas et sera à créer (règles 18 et 19).
- Fournisseur : le plan de la story 022 mentionnait l'API Claude. Charger le skill `claude-api` au plan (choix du modèle, sortie structurée pour les catégories, coût).
- Le marqueur « auto » des sources suivies sur la carte et dans l'annonce Chat (`LinkAnnouncementCard`) peut servir de modèle au marqueur « IA ».
- Il faut une trace de la provenance d'un classement (IA ou membre) au niveau du lien ou de la catégorie posée, pour le marqueur (règle 23). Ce n'est pas modélisé aujourd'hui.
- Journal des passages : une nouvelle structure persistante, consultée depuis `AdminLinkController`.
