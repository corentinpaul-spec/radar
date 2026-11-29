# Partager un lien vers Radar en un geste depuis le menu Partager de l'iPhone, grâce à une app native

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/022-f-app-iphone-partage/`
> **Amont** : aucun

Le porteur du projet installe sur son iPhone une app Radar native, hors App Store. Elle ajoute Radar au menu Partager de toutes les apps. Un geste suffit à envoyer un lien dans Radar, sans ouvrir Radar ni choisir de catégorie. Le lien arrive « à classer », visible de tous, et n'importe quel membre le classe ensuite.

## Contexte

Depuis la v1.5.0 (story `021-f-app-mobile-installable`), Radar s'installe sur l'écran d'accueil d'un téléphone. Sur Android, il figure dans le menu Partager de n'importe quelle app. Sur iPhone, ce n'est pas possible : un site installé n'apparaît pas dans le menu Partager. Pour envoyer une trouvaille repérée dans YouTube, X ou Safari, il faut copier le lien, ouvrir Radar, ouvrir le formulaire, coller, choisir des catégories et valider. Dans l'app d'origine, « Partager vers Google Chat » coûte deux gestes.

Une bonne part de la veille se découvre sur téléphone, entre deux moments, là où le temps manque le plus pour classer. Tant que partager vers Chat reste plus simple que partager vers Radar, les liens repérés sur iPhone partent dans Chat et s'y perdent. La PWA est conservée : elle reste le moyen de consulter Radar sur téléphone. Cette story ajoute seulement, à côté d'elle, une porte d'entrée par le menu Partager de l'iPhone.

C'est un **prototype personnel** : le porteur valide l'usage sur son propre iPhone avant qu'une story suivante n'élargisse l'app aux autres membres.

## Alignement vision

- **Problème adressé** : les liens repérés sur iPhone finissent dans Chat, introuvables quelques jours plus tard. Un partage en un geste les fait entrer dans Radar.
- **Audience servie** : dans ce prototype, le seul porteur du projet sur son iPhone. Ensuite, tous les membres qui ont un iPhone, à condition que l'app leur soit ouverte dans une story suivante.
- **Principes respectés** : le principe 1 (« ajouter un lien ne coûte pas plus qu'un post Chat ») est poussé à l'extrême, puisqu'un partage coûte autant de gestes qu'un partage vers Chat. Le principe 4 est respecté : le lien entre par Radar, puis Radar l'annonce dans Chat.
- **Exception inscrite dans la vision** (édition du 2026-11-29) : les principes 4 et 5 et l'anti-objectif « Importer tout l'historique Chat » admettent désormais le partage en un geste depuis l'app iPhone. Le lien arrive « à classer », visible de tous, classable par n'importe quel membre, et il est annoncé à son premier classement.
- **Règles du backlog sous tension** : R4 (« toujours classé ») et R5 (« annoncé à son ajout ») admettent l'exception décrite ici. Elles seront réalignées par `/product-backlog` ou au sync.
- **Hypothèses testées** :
  - **Hypothèse 2** (« les contributeurs migrent de Chat vers l'outil si l'ajout prend 15 secondes ou moins ») : ce prototype la teste sur un seul contributeur, et sur le canal iPhone.
  - **Hypothèse 4** (« les liens arrivés à classer finissent classés ») : ce prototype en donne une première lecture. Elle ne fait pas partie de son critère de succès.
- **Impact North Star** : indirect. Plus de liens entrés dans Radar aujourd'hui, c'est plus de liens anciens à rouvrir demain, à condition qu'ils soient classés. Un lien qui reste « à classer » ne se retrouve pas par besoin.

## Utilisateurs concernés

- **Porteur du projet** (iPhone, app installée depuis son Mac) : installe l'app, y colle sa clé personnelle, puis partage des liens vers Radar depuis le menu Partager de n'importe quelle app.
- **Tout membre** (connecté, ordinateur ou téléphone) : voit les liens à classer dans le fil, avec un badge, et peut les retrouver avec le filtre « À classer ». Il peut classer n'importe lequel d'entre eux.
- **Membre sur Android ou en PWA** : aucun changement. Le partage Android et le formulaire d'ajout exigent toujours une à trois catégories.
- **Utilisateur de l'extension navigateur** : aucun changement.
- **Admin** : aucun changement propre à son rôle. Il peut supprimer un lien à classer comme n'importe quel lien.

## User Stories

- En tant que **porteur du projet**, je veux installer une app Radar sur mon iPhone sans passer par l'App Store afin d'avoir Radar dans le menu Partager.
- En tant que **porteur du projet**, je veux coller ma clé personnelle dans l'app afin qu'elle puisse envoyer des liens en mon nom.
- En tant que **porteur du projet**, je veux voir dans l'app si ma clé fonctionne afin de savoir que le partage est prêt.
- En tant que **porteur du projet**, je veux toucher Radar dans le menu Partager de n'importe quelle app afin que le lien parte aussitôt, sans ouvrir Radar ni choisir de catégorie.
- En tant que **porteur du projet**, je veux voir « Envoyé à Radar » puis revenir de moi-même dans l'app d'origine afin d'être sûr que le lien est parti sans geste supplémentaire.
- En tant que **porteur du projet**, je veux être prévenu quand le lien est déjà dans Radar, quand ce que j'ai partagé ne contient aucun lien, ou quand l'envoi a échoué afin de savoir que rien n'a été ajouté et pourquoi.
- En tant que **membre**, je veux repérer d'un coup d'œil les liens à classer dans le fil afin de savoir qu'ils attendent une catégorie.
- En tant que **membre**, je veux filtrer le fil sur « À classer » afin de les classer en série.
- En tant que **membre**, je veux classer un lien à classer en lui choisissant une à trois catégories, ou en en créant une, afin qu'il devienne retrouvable par besoin.
- En tant que **membre**, je veux voir dans Google Chat un lien partagé depuis l'iPhone seulement une fois qu'il est classé afin que l'annonce porte ses catégories, comme toute autre annonce.
- En tant que **membre**, je **ne veux pas** pouvoir ajouter de lien sans catégorie depuis le formulaire, l'extension ou le partage Android, afin que l'exception reste limitée au seul partage iPhone.
- En tant que **porteur du projet**, je veux compter chaque mois les ajouts venus de l'app iPhone, à part des autres canaux, afin de mesurer si l'app change mon usage.

## Règles métier

1. **Distribution** : l'app est installée sur l'iPhone du porteur depuis son Mac, avec un compte Apple gratuit, sans App Store ni TestFlight. Le porteur accepte que l'app et son entrée dans le menu Partager cessent de fonctionner au bout de 7 jours sans réinstallation.
2. **Contenu de l'app** : ouvrir l'app sert seulement à coller la clé personnelle et à vérifier qu'elle fonctionne. Elle n'affiche ni le fil, ni la recherche, ni les cartes : la consultation reste dans la PWA ou le navigateur.
3. **Clé** : l'app utilise la clé personnelle de l'extension navigateur, avec les mêmes règles (story 014) : une clé par membre, limitée à l'ajout, qui expire après 90 jours sans usage, chaque partage repoussant l'échéance. Une clé régénérée ou révoquée cesse de fonctionner dans l'app comme dans l'extension.
4. **Un geste** : toucher Radar dans le menu Partager envoie le lien immédiatement. L'app ne s'ouvre pas et ne demande ni catégorie, ni contexte, ni confirmation.
5. **Lien retenu** : le lien partagé s'il est fourni explicitement. Sinon, le premier lien trouvé dans le texte partagé (même règle que la story 021). Le reste du texte est ignoré.
6. **Retour** : après un envoi réussi, la feuille de partage affiche « Envoyé à Radar » puis se referme d'elle-même, et le porteur reste dans l'app d'origine.
7. **Rien n'est envoyé** dans ces cas, chacun signalé par un message clair dans la feuille de partage :
   - **partage sans lien** : un message dit qu'aucun lien n'a été trouvé ;
   - **lien déjà dans Radar** : « Déjà dans Radar ». La règle d'unicité (R6) s'applique, la carte existante ne change pas et rien n'est annoncé ;
   - **adresse refusée par Radar** : même message que dans Radar ;
   - **clé absente, révoquée ou expirée** : le message propose d'ouvrir l'app pour coller une nouvelle clé ;
   - **pas de réseau** : rien n'est gardé sur l'iPhone pour un envoi ultérieur, il faut repartager.
8. **Lien à classer** : un lien envoyé depuis l'app iPhone naît sans catégorie, à l'état « à classer ». Son posteur est le propriétaire de la clé (R3). Sa date d'ajout est celle de son arrivée.
9. **Visibilité** : un lien à classer est visible de tous les membres connectés, dans le fil et dans la recherche, avec un badge « À classer ». Il n'apparaît dans aucune exploration par catégorie tant qu'il n'a pas de catégorie.
10. **Filtre « À classer »** : le fil propose un filtre qui ne montre que les liens à classer.
11. **Classer** : n'importe quel membre peut classer un lien à classer avec l'action « Classer », en lui choisissant une à trois catégories, existantes ou créées sur le moment (C3.1). Le lien sort alors de l'état « à classer » et suit les règles de tout lien classé. L'action « Classer » n'existe que sur les liens à classer : reclasser un lien déjà classé reste l'objet de la story `reclassement-collectif`.
12. **Annonce Chat** : un lien à classer n'est pas annoncé à son arrivée. Il l'est une seule fois, au moment de son premier classement, avec ses catégories, comme tout ajout. Un lien jamais classé n'est jamais annoncé.
13. **Exception limitée au partage iPhone** : le formulaire d'ajout de Radar, la bulle de l'extension et le partage Android gardent leur règle d'une à trois catégories obligatoires (R4, R7).
14. **Canal** : chaque ajout par l'app iPhone retient le canal « app iPhone », distinct de web, extension et partage Android. Comme les autres canaux, il ne se lit qu'en volumes et n'apparaît pas sur la carte (R9).

## Critères d'acceptation

- [ ] Installée depuis le Mac du porteur avec un compte Apple gratuit, l'app Radar s'ouvre sur l'iPhone avec son icône et son nom.
- [ ] Après avoir collé une clé valide dans l'app, le porteur voit que la clé fonctionne. Avec une clé révoquée, il voit qu'elle ne fonctionne pas.
- [ ] Radar figure dans le menu Partager de Safari, de YouTube et de X sur l'iPhone.
- [x] Toucher Radar dans le menu Partager d'une page Safari affiche « Envoyé à Radar », referme la feuille et laisse le porteur dans Safari, sans que Radar s'ouvre.
- [x] Le lien envoyé apparaît dans le fil de Radar, avec le porteur pour posteur et le badge « À classer », sans catégorie.
- [ ] Partager un texte qui contient un lien parmi d'autres mots (par exemple « Titre de la vidéo https://… ») envoie le premier lien du texte.
- [ ] Partager un texte sans lien affiche un message qui le signale, et rien n'apparaît dans Radar.
- [x] Partager un lien déjà présent dans Radar affiche « Déjà dans Radar », ne crée aucune carte et ne modifie pas la carte existante.
- [ ] Sans réseau, ou avec une clé révoquée, le partage affiche un message d'échec et rien n'apparaît dans Radar. Le message de clé invalide propose d'ouvrir l'app.
- [x] Le filtre « À classer » du fil ne montre que les liens à classer.
- [x] Un lien à classer est trouvé par la recherche, mais n'apparaît dans aucune catégorie.
- [x] Un membre autre que le posteur classe un lien à classer dans une catégorie existante et dans une catégorie créée sur le moment. Le badge disparaît, le lien apparaît dans ces deux catégories et sort du filtre « À classer ».
- [x] Un lien à classer n'est pas annoncé dans Google Chat à son arrivée. Il l'est une seule fois, avec ses catégories, à son premier classement.
- [x] Le formulaire d'ajout de Radar, la bulle de l'extension et le partage Android refusent toujours un ajout sans catégorie.
- [x] Un ajout par l'app iPhone se compte dans le canal « app iPhone » sur le mois, à part des ajouts web, extension et partage Android, sans que la carte affiche le canal.
- [ ] Pendant 4 semaines d'usage, le porteur partage ses trouvailles iPhone par l'app : on compte ses ajouts dans le canal « app iPhone ».

## Hors scope

- **Élargissement aux autres membres** : ce prototype ne vise que l'iPhone du porteur. Ouvrir l'app aux autres membres, avec son mode de distribution (Apple Developer Program, ad hoc ou TestFlight), fera l'objet d'une story suivante, une fois l'usage validé.
- **Publication sur l'App Store** : exclue.
- **App Android native** : Android partage déjà vers Radar grâce à la PWA (story 021).
- **iPad** : non visé.
- **Radar complet dans l'app** : fil, recherche et cartes restent dans la PWA ou le navigateur.
- **Choix des catégories ou du contexte au moment du partage** : le partage se fait en un geste, sans aucune saisie.
- **Mise en attente hors ligne** : un partage sans réseau échoue, il faut repartager.
- **Reclasser un lien déjà classé** : relève de la story `reclassement-collectif` (C3.2).
- **Relance pour les liens jamais classés** : pas de rappel ni d'expiration. Un lien peut rester « à classer » indéfiniment.
- **Ajout sans catégorie depuis un autre canal** : le formulaire, l'extension et le partage Android ne changent pas.
- **Écran des indicateurs mensuels** : le canal est enregistré, l'écran qui l'affiche relève de la story `indicateurs-mensuels` (C6.2).
- **Raccourci Apple** : écarté au profit d'une app native, malgré un coût de distribution plus élevé.

## Impacts transverses

- **Traduction / langues** : non. Les nouveaux libellés (« Envoyé à Radar », « Déjà dans Radar », « À classer », « Classer », messages d'échec, écran de la clé) sont en français, comme toute l'interface.
- **Droits d'accès** : la clé ne permet toujours que l'ajout. Tout membre connecté voit et classe les liens à classer (R2, pas de curateur). Rien n'est visible sans être connecté (R1).
- **Cloisonnement des données** : non concerné. L'app ne lit aucun contenu de Radar.
- **Apparence / déclinaisons** : nouveau badge « À classer » sur la carte et nouveau filtre dans le fil, dans la direction visuelle noir et blanc de Radar. L'app suit la même identité (icône, nom).
- **Exposition à des tiers** : non. L'app native est un nouveau client de Radar qui n'agit qu'en ajout, au nom du porteur, comme l'extension. Rien ne sort de Radar.
- **Emails / notifications** : l'annonce Google Chat d'un lien partagé depuis l'iPhone part à son premier classement, et non à son arrivée.
- **Données existantes** : aucune reprise. Les liens existants ont tous une catégorie et ne sont pas concernés.
- **Comportement par défaut** : un membre qui n'a pas l'app ne voit qu'une différence, les liens à classer du porteur, avec leur badge et le filtre.

## Questions ouvertes

- **Date de référence d'un lien classé après coup** : le badge « Nouveau » (72 h) et le rang dans le fil se calculent-ils à partir de l'arrivée ou du premier classement ? Options : (a) l'arrivée, (b) le premier classement. Recommandé : (a), la date d'ajout ne change pas après coup et le fil reste chronologique.
- **Ancienneté des liens à classer** : faut-il signaler dans le filtre « À classer » qu'un lien attend depuis longtemps ? Options : (a) non, (b) afficher depuis combien de temps il attend. Recommandé : (a), le critère de succès retenu ne suit pas le classement.
- **Révision de la vision** : `forge/vision.md` n'a pas encore été modifiée pour l'exception au principe 5 et la précision de l'anti-objectif « liens bruts ». Options : (a) `/vision` avant `/feature-plan`, (b) au sync après livraison. Recommandé : (a), pour que le plan s'appuie sur une vision à jour. → tranché : (a), vision éditée le 2026-11-29 (principes 4 et 5, anti-objectif, hypothèse 4).

---

## Annexe — Pistes pour le plan

- **App iOS** : une app conteneur minimale (SwiftUI, écran de saisie de la clé et test) et une **Share Extension** qui reçoit une URL ou un texte. La clé est partagée entre l'app et l'extension par un App Group et le Keychain. Avec un compte Apple gratuit, les App Groups et le partage de Keychain sont-ils disponibles en provisioning personnel ? **À vérifier en premier** : si non, l'extension devra stocker la clé seule.
- **Emplacement du code iOS** : un dossier `ios/` dans le dépôt, à l'image de `extension/`, à trancher au plan. Le build se fait depuis Xcode, hors QA PHP (Mago, PHPUnit).
- **API** : réutiliser `/api/extension` (pare-feu `api`, `access_token`, `ExtensionKeyHandler`). `POST /api/extension/links` exige aujourd'hui une `LinkSubmission` à 1-3 catégories. Il faut soit une opération dédiée sans catégorie, soit un mode « à classer », réservé au canal iOS, pour ne pas ouvrir l'exception à l'extension. `GET /api/extension/duplicate` sert au message « Déjà dans Radar ». `ExtensionVersion` peut servir de test de la clé.
- **Canal** : ajouter un cas à `App\Enum\Type\LinkChannel` (par exemple `ios`), sans migration de schéma si la colonne est une chaîne.
- **Lien sans catégorie** : vérifier que `Link` et ses requêtes (fil, recherche, exploration par catégorie, fil des sources) acceptent un lien sans catégorie. L'état « à classer » se déduit-il de « aucune catégorie », ou faut-il un champ explicite ? Il faut aussi vérifier que `reclassement-collectif` pourra réutiliser l'action « Classer ».
- **Annonce différée** : aujourd'hui l'annonce part à l'ajout (Messenger `async`). Il faut la déplacer au premier classement des liens à classer seulement, et garantir qu'elle ne part qu'une fois (cas de deux membres qui classent en même temps).
- **Extraction du lien** : réutiliser `SharedLinkExtractor` côté serveur, ou reproduire la règle côté iOS. Le plus simple est que l'extension envoie le texte brut et que le serveur extraie le lien.
- **Vérification** : tests fonctionnels de l'API (sans catégorie, doublon, clé invalide), E2E Playwright du badge, du filtre et de l'action « Classer », et recette manuelle sur l'iPhone, consignée.
