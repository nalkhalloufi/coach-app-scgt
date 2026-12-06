# Coach App SCGT

Application web de gestion sportive du **Sporting Club Gretz-Tournan** : présences aux entraînements, convocations, cartes joueurs, statistiques.

Stack : **Symfony 7.4 LTS** · **FrankenPHP** (PHP 8.4 + HTTPS automatique) · **PostgreSQL 17** · Docker.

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

### Premier compte administrateur

```bash
docker compose exec php bin/console app:creer-utilisateur prenom.nom@exemple.fr Prénom Nom --admin
```

Le mot de passe est demandé de façon masquée. Sans `--admin`, le compte créé est un simple coach. Les comptes suivants se gèrent ensuite dans l'administration (`/admin`).

### Données de démonstration

```bash
docker compose exec php bin/console doctrine:fixtures:load -n   # ⚠ vide la base locale avant de la remplir
```

Deux saisons (2025-2026, 2026-2027 en cours), les catégories U11 à U14 et leurs équipes, environ 85 joueurs fictifs. Comptes, tous avec le mot de passe `motdepasse` :

| Email | Profil |
|---|---|
| `admin@scgt.test` | Administrateur du club |
| `coach.u13@scgt.test` | Coach principal U13, équipe U13A |
| `adjoint.u13@scgt.test` | Coach adjoint U13, équipe U13B |
| `coach.u14@scgt.test` | Coach principal U14, équipe U14A |
| `coach.u11@scgt.test` | Coach U11, sans équipe attitrée |

### Tests

Les tests s'appuient sur les données de démonstration ; chaque test tourne dans une transaction annulée à la fin.

```bash
docker compose exec php bin/console doctrine:database:create --env=test --if-not-exists   # une seule fois
docker compose exec php bin/console doctrine:migrations:migrate -n --env=test             # après chaque nouvelle migration
docker compose exec php bin/console doctrine:fixtures:load -n --env=test                  # après chaque changement des fixtures
docker compose exec php bin/phpunit
```

Commandes utiles :

```bash
docker compose exec php bin/console about          # infos Symfony
docker compose exec php composer require <paquet>  # ajouter une dépendance
docker compose exec php bin/console make:migration # générer une migration (dossier migrations/)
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
├── assets/               # CSS (charte SCGT) et JS, servis par AssetMapper (sans Node)
├── config/               # configuration Symfony (security.yaml : rôles et accès)
├── src/                  # code PHP : entités, contrôleurs, admin EasyAdmin
├── migrations/           # migrations Doctrine (schéma de la base)
├── templates/            # gabarits Twig
├── tests/                # tests PHPUnit
├── docs/                 # spécifications, modèle de données, plan, maquettes
└── logo-scgt/            # logos du club
```
