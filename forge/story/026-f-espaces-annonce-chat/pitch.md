# Annoncer chaque lien dans le bon channel Google Chat — un channel par défaut, et au besoin un channel pour les flux RSS ou par type de source

> **But** : figer l'intention métier de la feature — ce qu'on livre et pour qui, jamais comment.
> **Registre** : fonctionnel
> **Story** : `forge/story/026-f-espaces-annonce-chat/`
> **Amont** : aucun

Les admins déclarent dans Radar des channels (des espaces Google Chat) et choisissent où part chaque annonce : un channel par défaut, référent de toutes les annonces, et au besoin un channel dédié aux flux RSS ou à un type de source (GitHub, YouTube, X, Image, Article). Le flot des sources suivies cesse de noyer les trouvailles des collègues, et chaque équipe peut recevoir ce qui la concerne.

## Contexte

Aujourd'hui, toutes les annonces partent dans un seul espace Google Chat, fixé dans la configuration du serveur : personne ne peut le changer depuis Radar. Les liens ajoutés par les membres et les articles publiés automatiquement par les sources suivies, relevées toutes les heures, s'y mélangent. Plus les sources suivies sont nombreuses, plus elles prennent de place dans l'espace, et plus les liens choisis par un collègue (ceux qui donnent envie de cliquer) se perdent dans le flux.

Sans changement, l'espace d'annonce devient un fil de flux RSS que l'équipe apprend à ignorer, et la curiosité, moteur de l'usage, s'éteint. Les admins n'ont pas non plus de moyen d'envoyer une catégorie de trouvailles (les vidéos, les dépôts) vers l'espace qui s'y intéresse, sauf en demandant une modification de la configuration du serveur.

## Alignement vision

- **Problème adressé** : indirect. La feature ne touche pas à « retrouver par besoin ». Elle protège le levier de curiosité (« la curiosité est le moteur de l'usage ») en gardant les annonces des membres lisibles.
- **Audience servie** : tous les membres, en tant que lecteurs des annonces ; les admins, qui configurent les channels.
- **Principes respectés** : principe 4 (« l'outil est la porte d'entrée, Google Chat est le haut-parleur ») : le haut-parleur reste Google Chat, il gagne seulement plusieurs pièces. Principe 1 : rien ne change à l'ajout, et le posteur ne choisit pas de channel. Règle R5 « une seule annonce » : un lien reste annoncé une fois, dans un seul channel.
- **Hypothèse testée** : aucune directement.
- **Impact North Star** : indirect. Des annonces plus lisibles entretiennent la visite quotidienne, qui nourrit plus tard la réouverture des liens anciens.

## Utilisateurs concernés

- **Admin** (compte au statut admin, ou admin permanent) : déclare le channel par défaut puis les autres channels, règle le routage des flux RSS et des types de source ; teste un channel.
- **Membre** : ne configure rien. Il lit les annonces dans le channel où elles arrivent désormais, selon les règles posées par les admins.
- **Posteur** : aucun changement perçu à l'ajout d'un lien, quel que soit le canal d'entrée.

## User Stories

- En tant qu'**admin**, je veux déclarer un channel (un nom et l'adresse de webhook d'un espace Google Chat) afin d'y diriger des annonces sans toucher à la configuration du serveur.
- En tant qu'**admin**, je veux que le premier channel déclaré devienne le channel par défaut afin que toute annonce ait toujours un channel où partir.
- En tant qu'**admin**, je veux pouvoir modifier le channel par défaut (nom, adresse) mais NE PAS pouvoir le supprimer afin de ne jamais couper les annonces par mégarde.
- En tant qu'**admin**, je veux envoyer un message de test dans un channel afin de vérifier tout de suite que son adresse fonctionne, plutôt qu'au premier lien perdu.
- En tant qu'**admin**, je veux dédier un channel aux flux RSS afin que le flot des sources suivies ne noie pas les trouvailles des collègues.
- En tant qu'**admin**, je veux diriger les liens d'un type de source (par exemple les vidéos YouTube) vers un channel dédié afin que l'équipe concernée les reçoive là où elle travaille.
- En tant qu'**admin**, je veux NE PAS pouvoir supprimer un channel choisi dans le routage afin de ne détourner aucune annonce sans le vouloir.
- En tant que **membre**, je veux recevoir les annonces des liens de mes collègues dans un channel qui n'est pas noyé sous les flux RSS afin de repérer d'un coup d'œil ce qui vaut le clic.

## Règles métier

1. **Channel** : un channel d'annonce correspond à un espace Google Chat ; il a un nom, obligatoire et unique, et une adresse de webhook. Seuls les admins créent, modifient, testent et suppriment un channel.
2. **Channel par défaut** : le premier channel déclaré devient le channel par défaut, pour toujours. Tant qu'il n'existe pas, la page ne propose que sa déclaration, et aucun lien n'est annoncé. Il se modifie (nom, adresse) mais ne se supprime pas et ne se remplace pas par un autre channel.
3. **Routage réglable** : un admin peut dédier un channel aux **flux RSS** et à chaque type de source parmi GitHub, YouTube, X, Image et Article. Chaque choix est facultatif ; laissé vide, il suit le channel par défaut.
4. **Routage** : un lien est annoncé dans **un seul** channel, déterminé ainsi :
   - un lien publié par une source suivie va dans le channel des flux RSS s'il y en a un, les règles par type ne s'y appliquant pas ;
   - un autre lien va dans le channel de son type de source, s'il y en a un ;
   - sinon, il va dans le channel par défaut, référent de toutes les annonces.
5. **Pas de channel par défaut, pas d'annonce** : tant qu'aucun channel n'est déclaré, aucun lien n'est annoncé ; il reste « non annoncé », et un admin peut relancer son annonce une fois le channel déclaré.
6. **Moment de l'annonce inchangé** (R5) : un lien est annoncé une fois, à son ajout, ou à son premier classement s'il est arrivé « à classer ». Le routage s'applique à ce moment-là, avec les règles en vigueur. Les liens repris de l'historique ne sont jamais annoncés.
7. **Relance** : quand un admin relance l'annonce d'un lien depuis sa carte, le routage du moment s'applique, comme pour une première annonce. L'admin ne choisit pas le channel.
8. **Changement de règle** : modifier le routage ne concerne que les annonces suivantes. Rien n'est réannoncé ni déplacé.
9. **Suppression** : le channel par défaut ne se supprime jamais ; un channel choisi dans le routage non plus, et le refus indique où il est utilisé. Un channel inutilisé se supprime librement.
10. **Test** : le test d'un channel y envoie un message court, identifiable comme un test de Radar. L'admin voit si l'envoi a réussi ou échoué. Un test n'annonce aucun lien et ne compte pas comme une annonce.
11. **Contenu de l'annonce inchangé** : la carte d'annonce garde le même contenu et la même apparence, quel que soit le channel.
12. **Configuration dans l'interface seulement** : aucune adresse de webhook ne vit dans la configuration du serveur. Au déploiement, l'ancienne configuration n'est pas reprise : un admin déclare le channel par défaut dans l'onglet « Channels », et aucun lien n'est annoncé d'ici là.
13. **Aide sur la page** : la page des channels explique en quelques lignes comment créer le webhook, déclarer le channel par défaut et dédier d'autres channels.

## Critères d'acceptation

- [x] Sans channel par défaut, la page ne propose que sa déclaration ; le premier channel déclaré devient le channel par défaut.
- [x] Le channel par défaut se modifie mais ne propose pas de suppression, et sa suppression est refusée.
- [x] Un admin ajoute un autre channel, le modifie, puis le supprime s'il n'est pas utilisé.
- [x] Un membre qui n'est pas admin n'a pas accès à la gestion des channels.
- [x] Deux channels ne peuvent pas porter le même nom.
- [x] Le bouton « Tester » d'un channel valide y poste un message de test et affiche un succès ; avec une adresse invalide, il affiche un échec.
- [x] Un lien ajouté par un membre, sans channel pour son type, est annoncé dans le channel par défaut.
- [x] Un lien ajouté par un membre dont le type a un channel (par exemple YouTube → « Vidéos ») est annoncé dans ce channel, et seulement là.
- [x] Un lien publié par une source suivie est annoncé dans le channel des flux RSS s'il y en a un, sinon dans le channel par défaut, même si son type a un channel.
- [x] Un lien arrivé « à classer » est annoncé à son premier classement, dans le channel que donne le routage à ce moment-là.
- [x] La relance de l'annonce d'un lien par un admin poste dans le channel que donne le routage du moment.
- [x] La suppression d'un channel choisi dans le routage est refusée, avec un message qui dit où il sert.
- [x] Aucune adresse de webhook n'est lue dans la configuration du serveur.
- [x] La page des channels affiche un encart d'aide.

## Hors scope

- **Slack, Microsoft Teams et Discord** : envisagés par anticipation, sans besoin réel aujourd'hui. Cette story reste sur Google Chat, conformément au principe 4 de la vision. Les ajouter sera une story suivante, avec une édition de la vision et une annonce à concevoir pour chaque messagerie.
- **Règles par famille autres que la séparation RSS** : « Autres » correspond au défaut général, et « Skills IA » est presque toujours posée après l'annonce. Une règle sur cette famille ne se déclencherait presque jamais.
- **Annonce dans plusieurs channels à la fois** : un lien va dans un seul channel (R5).
- **Couper les annonces des flux RSS** : sans channel dédié, ils suivent le channel par défaut.
- **Remplacer le channel par défaut par un autre** : on le modifie, on ne le remplace pas.
- **Reprise automatique de l'ancienne configuration serveur** : le channel par défaut se déclare dans l'interface.
- **Retarder l'annonce pour connaître la famille d'un lien** : l'annonce reste immédiate.
- **Channel d'annonce affiché dans la vue d'administration des liens** : les règles se lisent sur la page des channels, et le test valide chaque channel.
- **Choix du channel par le posteur, ou par l'admin à la relance** : le routage décide seul.
- **Règles par catégorie, par équipe ou par source suivie** : non demandées.
- **Réannonce ou déplacement des liens déjà annoncés quand une règle change.**

## Impacts transverses

- **Traduction / langues** : non, l'interface reste en français seul. Nouveaux libellés : « Channels d'annonce », « Channel par défaut », « Flux RSS », « Tester », les noms de types de source dans le routage, l'encart d'aide, et les messages de succès, d'échec et de refus de suppression.
- **Droits d'accès** : la gestion des channels est réservée aux admins (comptes au statut admin et admin permanent), comme les sources suivies (R13). Les membres n'y ont pas accès.
- **Cloisonnement des données** : non concerné, l'outil est mono-organisation.
- **Apparence / déclinaisons** : la carte d'annonce est identique dans tous les channels.
- **Exposition à des tiers** : les annonces partent vers Google Chat comme aujourd'hui, désormais vers plusieurs channels. L'adresse de webhook d'un channel permet de poster au nom de Radar : elle doit rester réservée aux admins.
- **Emails / notifications** : les annonces Google Chat sont le cœur de la feature. Aucun email.
- **Données existantes** : l'ancienne configuration serveur n'est pas reprise (règle 12). Les liens déjà annoncés ne bougent pas.
- **Comportement par défaut** : après le déploiement, aucun lien n'est annoncé tant qu'un admin n'a pas déclaré le channel par défaut.

## Questions ouvertes

_(aucune — toutes les branches du cadrage ont été tranchées.)_

---

## Annexe — Pistes pour le plan

- L'annonce passe aujourd'hui par un seul transport du Notifier, `googlechat` sur `GOOGLE_CHAT_DSN` (`config/packages/notifier.yaml`), via `ChatterInterface` dans `src/Service/LinkAnnouncer.php`. À confirmer : choisir le transport à chaque message à partir de l'espace résolu (DSN construit depuis l'adresse de webhook stockée), en gardant l'envoi asynchrone (`ChatMessage` routé en `async`).
- L'adresse de webhook contient la clé et le jeton de l'espace : c'est un secret. Pistes : la stocker en base et la masquer à l'affichage après l'enregistrement, et ne pas l'exposer par MCP.
- La famille RSS se déduit de `Link::$source` non nul (`src/Repository/LinkRepository.php`, `Link::families()`). Le type de source correspond à `SourceType` (`src/Enum/Type/SourceType.php`).
- Le test d'un channel doit être synchrone pour afficher le résultat à l'admin, contrairement aux annonces.
- Les pages d'administration des sources suivies sont un modèle à suivre pour les droits (admins) et l'apparence.
