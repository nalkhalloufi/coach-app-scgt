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

### Import des licenciés (Footclubs)

1. Dans Footclubs, exportez la **« Liste licences »** d'une catégorie en **PDF**.
2. Lancez l'import depuis le dossier du projet. Sous WSL, le dossier Téléchargements de Windows est dans `/mnt/c/Users/<utilisateur Windows>/Downloads` :

```bash
# 1) Simulation : affiche ce qui serait créé ou mis à jour, sans rien enregistrer
docker compose exec -T php bin/console app:importer-licences - < "/mnt/c/Users/<utilisateur Windows>/Downloads/LICENCES U13 (51).pdf"

# 2) Import réel, après avoir vérifié le tableau
docker compose exec -T php bin/console app:importer-licences - --confirmer < "/mnt/c/Users/<utilisateur Windows>/Downloads/LICENCES U13 (51).pdf"
```

- Le `-` et le `<` envoient le fichier au conteneur : pas besoin de le copier dans le projet.
- Les guillemets sont nécessaires à cause des espaces et des parenthèses dans le nom du fichier.
- Une **saison en cours** doit exister, avec ses catégories et leurs années de naissance.

Les joueurs sont reconnus par leur numéro de licence (sinon nom + prénom + date de naissance) : on peut réimporter le même fichier, ou un export plus récent, sans créer de doublons. Ils sont inscrits pour la saison en cours dans la catégorie de leur année de naissance ; un joueur déjà inscrit garde sa catégorie et son équipe. Les photos ne sont pas importées (consentement parental). Le PDF reste sur votre poste : il ne doit pas être ajouté au dépôt Git.

### Base locale : démonstration + vrais U13

Pour repartir des données de démonstration en remplaçant les U13 fictifs par les vrais (et créer l'équipe U13C) :

```bash
docker compose exec php bin/console doctrine:fixtures:load -n
docker compose exec php bin/console dbal:run-sql "DELETE FROM joueur WHERE id IN (SELECT i.joueur_id FROM inscription_saison i JOIN categorie c ON c.id = i.categorie_id JOIN saison s ON s.id = c.saison_id WHERE s.active AND c.nom = 'U13')"
docker compose exec php bin/console dbal:run-sql "INSERT INTO equipe (nom, categorie_id) SELECT 'C', c.id FROM categorie c JOIN saison s ON s.id = c.saison_id WHERE s.active AND c.nom = 'U13'"
docker compose exec -T php bin/console app:importer-licences - --confirmer < "/mnt/c/Users/<utilisateur Windows>/Downloads/LICENCES U13 (51).pdf"
```

### Données de démonstration

```bash
docker compose exec php bin/console doctrine:fixtures:load -n   # ⚠ vide la base locale avant de la remplir
```

Deux saisons (2025-2026, 2026-2027 en cours), les catégories U11 à U14 et leurs équipes, environ 85 joueurs fictifs, les créneaux d'entraînement et les vacances scolaires de la saison, et des présences déjà saisies (sauf les deux dernières séances de chaque catégorie, « à compléter »). Comptes, tous avec le mot de passe `motdepasse` :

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
