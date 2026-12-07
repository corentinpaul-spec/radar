# Radar

[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.5-blue.svg)](https://www.php.net/)
[![Symfony Version](https://img.shields.io/badge/symfony-8.1-black.svg)](https://symfony.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

Outil interne de veille technologique et produit : les liens partagés (YouTube, X, GitHub, articles…) deviennent des cartes enrichies, classées par besoin, retrouvables des mois plus tard et annoncées dans Google Chat. Vision : [`forge/vision.md`](forge/vision.md). Dépôt : [`gabrielmustiere/radar`](https://github.com/gabrielmustiere/radar). Amorcé depuis [`gabrielmustiere/symfony-template`](https://github.com/gabrielmustiere/symfony-template).

## Stack

- **Framework** : Symfony 8.1 / PHP 8.5+
- **Serveur local** : Symfony CLI (proxy HTTPS `*.wip`)
- **Base de données** : SQLite (fichier local, zéro infra)
- **Design system** : "Radar", inspiré de Markit (voir [`DESIGN.md`](DESIGN.md)) — Tailwind CSS 4.3, Flowbite 4 (drawer, toasts, datepicker), Symfony UX Toolkit (`<twig:Button>`, `tailwind_merge`)
- **Assets** : Tailwind CSS 4 + Symfony UX (Stimulus, Icons, Live Component, Turbo)
- **E-mails** : Mailpit pour la capture en développement
- **Auth** : Authentification par formulaire (email/password)
- **Tests** : PHPUnit 13 (Unit + Functional) + Playwright PHP 1.5 (E2E, `tests/E2E/`)
- **Qualité** : Mago (formatter, linter et analyseur statique, `mago.toml`)
- **Async** : Symfony Messenger (transport Doctrine)
- **AI** : Symfony AI Mate (CLI) + serveurs MCP intégrés (Playwright, Chrome DevTools)

## Prérequis

- [PHP 8.5+](https://www.php.net/)
- [Composer](https://getcomposer.org/)
- [Symfony CLI](https://symfony.com/download)
- [Docker](https://www.docker.com/) (uniquement pour Mailpit)
- [Node.js 22+](https://nodejs.org/) (pour Playwright et Tailwind)

## Démarrer

```bash
make init              # deps + DB + fixtures
docker compose up -d   # Mailpit (capture des e-mails)
make serve             # serveur Symfony
```

L'application est accessible sur https://radar.wip.

## Workflow Makefile

Toutes les opérations courantes passent par `make`. Lancez `make help` pour la liste complète.

| Commande            | Description                                                |
|---------------------|------------------------------------------------------------|
| `make init`         | Installation complète (deps + DB + fixtures)               |
| `make install`      | Réinstalle les dépendances PHP/JS/Playwright               |
| `make serve`        | Lance le serveur Symfony (`serve-d` en arrière-plan)       |
| `make stop`         | Arrête le serveur Symfony                                  |
| `make db-reset`     | Recrée la base from scratch (drop + migrate + fixtures)    |
| `make migration`    | Génère une migration depuis le diff d'entités              |
| `make phpunit`      | Lance les tests PHPUnit (Unit + Functional)                |
| `make playwright`   | Lance les tests E2E Playwright                             |
| `make fmt`          | Formate le code PHP (Mago)                                 |
| `make analyze`      | Analyse statique (Mago)                                    |
| `make lint`         | Format (vérification) + lint + analyse, en lecture seule   |
| `make quality`      | Format + correctifs du linter + analyse + build (mode dev) |

## Accès aux services

- **Application** : https://radar.wip
- **Mailpit (UI web)** : http://localhost:8035
- **Base SQLite (dev)** : `var/data.db` — accessible via `sqlite3 var/data.db`
- **Base SQLite (test)** : `var/data_test.db`

## Annonces Google Chat

Chaque lien ajouté est annoncé une fois, dans un seul channel Google Chat (les liens repris de l'historique ne le sont jamais). Tout se configure dans l'onglet « Channels », sans variable d'environnement : le premier channel déclaré devient le channel par défaut, qui reçoit toutes les annonces sans channel dédié ; il se modifie mais ne se supprime pas. Les flux RSS et chaque type de source peuvent ensuite avoir leur propre channel. Tant qu'aucun channel n'est déclaré, rien n'est envoyé. En dev, les fixtures déclarent un channel par défaut à l'adresse factice : coller celle d'un vrai espace Google Chat de test pour voir les annonces.

1. Vérifier auprès de l'administrateur Workspace que les webhooks entrants sont autorisés sur l'espace Google Chat.
2. Créer un webhook entrant sur l'espace : son adresse a la forme `https://chat.googleapis.com/v1/spaces/SPACE/messages?key=KEY&token=TOKEN`.
3. L'ajouter comme channel dans l'onglet « Channels » (le premier devient le channel par défaut), puis vérifier avec « Tester ».
4. Laisser tourner le worker Messenger (`messenger:consume async`) : l'annonce part après la construction de l'aperçu.

## Identifiants de test

- `admin@example.com` / `password` (ROLE_USER)

## Design system & composants

Le design system **"Radar"** (inspiré du shot Dribbble Markit) — tokens (neutres stone, accent teal, Inter, mode sombre système, illustrations Open Doodles) documentés dans [`DESIGN.md`](DESIGN.md), variables `@theme` exposées dans `assets/styles/app.css`.

Stack front retenue (voir [`forge/adr/0001-stack-front-paper-flowbite-ux-toolkit.md`](forge/adr/0001-stack-front-paper-flowbite-ux-toolkit.md)) :

- **Tailwind CSS 4** comme moteur utilitaire.
- **Flowbite 4** pour les composants interactifs (drawer sidebar, toasts flash, datepicker).
- **Symfony UX Toolkit** + `tales-from-a-dev/twig-tailwind-extra` pour composer des composants Twig avec variants (`html_cva`) et fusion intelligente (`tailwind_merge`).

Exemple : le composant `<twig:Button>` (`templates/components/Button.html.twig`) expose des variants `brand`, `secondary`, `outline`, `ghost`…, des tailles et formes, et fusionne proprement les classes utilitaires.

## Assistance IA (Claude Code)

**Symfony AI Mate** expose le profiler Symfony, les logs Monolog et les services du container via une CLI (plus de serveur MCP depuis la 0.13). Les agents la découvrent via `AGENTS.md` et `mate/AGENT_INSTRUCTIONS.md`, générés par `mate discover` :

```bash
symfony php vendor/bin/mate tools:list                              # Liste des outils
symfony php vendor/bin/mate tools:call symfony-profiler-list --limit=1
```

Le fichier `.mcp.json` configure deux serveurs MCP :

| Serveur             | Description                                   |
|---------------------|-----------------------------------------------|
| **playwright**      | Automatisation navigateur pour tests et debug |
| **chrome-devtools** | Interaction avec Chrome via DevTools Protocol |

## Licence

Distribué sous licence MIT. Voir [LICENSE](LICENSE).
