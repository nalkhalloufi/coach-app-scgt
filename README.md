# Coach App SCGT

Application web de gestion sportive du **Sporting Club Gretz-Tournan** : présences aux entraînements, convocations, cartes joueurs, statistiques.

Stack : **Symfony** · **FrankenPHP** (PHP 8.4 + HTTPS automatique) · **PostgreSQL 17** · Docker.

## Documentation

| Document | Contenu |
|---|---|
| [docs/01-fonctionnel.md](docs/01-fonctionnel.md) | Spécifications et décisions fonctionnelles |
| [docs/02-modele-donnees.md](docs/02-modele-donnees.md) | Entités, champs et règles d'affichage |
| [docs/03-plan.md](docs/03-plan.md) | Plan de développement par étapes |
| [docs/maquettes/carte-joueur.html](docs/maquettes/carte-joueur.html) | Maquette des cartes joueurs (à ouvrir dans un navigateur) |

## Démarrage en local

```bash
docker compose up -d --build
```

Au **premier démarrage**, le conteneur `php` crée automatiquement le squelette Symfony (`composer.json`, `src/`, `config/`…). Cela prend une à deux minutes. Pour suivre :

```bash
docker compose logs -f php
```

| Service | Adresse |
|---|---|
| Application | https://localhost:8443 (accepter le certificat local) |
| Emails capturés (Mailpit) | http://localhost:8025 |
| PostgreSQL | service `database`, non exposé hors de Docker |

Commandes utiles :

```bash
docker compose exec php bin/console about          # infos Symfony
docker compose exec php composer require <paquet>  # ajouter une dépendance
docker compose down                                # arrêter
```

Si des fichiers créés dans le conteneur ne sont pas modifiables depuis WSL :

```bash
docker compose exec php chown -R $(id -u):$(id -g) .
```

## Arborescence

```
coach-app/
├── compose.yaml          # environnement de développement
├── Dockerfile            # cibles frankenphp_dev / frankenphp_prod
├── frankenphp/           # Caddyfile, configuration PHP, script de démarrage
├── docs/                 # spécifications, modèle de données, plan, maquettes
└── logo-scgt/            # logos du club
```
