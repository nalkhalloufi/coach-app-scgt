# Plan de développement

Chaque étape produit quelque chose d'utilisable. On valide avant de passer à la suivante.

## Étape 0 : socle technique
- Docker (FrankenPHP + PostgreSQL + Mailpit), squelette Symfony.
- Doctrine, Twig, Security, EasyAdmin, Symfony UX (Turbo / Live Components).
- Connexion des coachs, rôles `ROLE_ADMIN` et `ROLE_COACH`.
- Charte graphique SCGT (jaune, vert, noir) et mise en page mobile d'abord.
- Initialisation du dépôt Git, premier push sur GitHub (dépôt privé).

## Étape 1 : référentiel
- Saisons, catégories, équipes.
- Joueurs et inscriptions par saison, avec recherche dans tout le club.
- Coachs et affectations. Voters : un coach ne gère que ses catégories et équipes.
- Données de démonstration (fixtures) pour développer en local.

## Étape 2 : planning et présences (MVP)
- Créneaux types et périodes sans entraînement.
- Génération des séances, annulation ponctuelle, séance exceptionnelle.
- Formulaire de présence sur mobile (Présent par défaut, triés par prénom).
- Vue des séances « à compléter ».

## Étape 3 : matchs et convocations
- Création de match par équipe, composition à partir de tout le club.
- Page publique de convocation (token, `noindex`, expiration).
- Affichage des noms selon les règles (prénom seul par défaut).
- Saisie post-match : score, minutes, buts, passes décisives.

**→ Première mise en ligne sur le VPS** (nom de domaine nécessaire, déploiement manuel, sauvegarde quotidienne de la base).

## Étape 4 : parents et consentement
- Formulaire public, vérification de l'email (Symfony Mailer).
- Choix de l'enfant (prénom + initiale), consentements séparés.
- Validation par le coach, lien de retrait, historique.
- Service d'envoi d'emails à choisir (Brevo, SMTP…).

## Étape 5 : cartes joueurs
- Saisie d'une évaluation (curseurs de 0 à 100), note générale calculée.
- Rendu de la carte (bronze, argent, or, SCGT) d'après la maquette `docs/maquettes/carte-joueur.html`.
- Historique et graphique d'évolution.
- Lien public conditionné au consentement.

## Étape 6 : statistiques individuelles
- Fiche joueur : présence en %, matchs, équipes, buts et passes, évolution des notes.
- Vue coach : tableau joueurs × séances.

## Étape 7 : industrialisation
- Déploiement via GitHub Actions (tests, build, déploiement sur le VPS).
- Alertes d'absences.

## Évolutions futures
- Import des présences par photo (OCR).
- Confirmation de présence au match par les parents.

## Mise en production : prérequis
- [ ] Nom de domaine (ou sous-domaine du club) pointant vers le VPS
- [ ] Logo SCGT en haute définition (SVG ou PNG ≥ 1000 px, fond transparent)
- [ ] Service d'envoi d'emails
- [ ] Sauvegardes de la base hors du VPS
