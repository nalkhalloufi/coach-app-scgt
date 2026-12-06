# Coach App SCGT : spécifications fonctionnelles

Application web de gestion sportive pour le **Sporting Club Gretz-Tournan (SCGT)**.
Démarrée pour la catégorie U13, conçue pour s'ouvrir à toutes les catégories et à tous les coachs du club.

## Principe fondamental

> **Un joueur appartient au club, pas à une équipe.**

- Chaque saison, un joueur a une **catégorie de référence** (U13…) et une **équipe habituelle** (U13B…).
- Une **convocation de match** peut inclure n'importe quel joueur du club : un U13B peut jouer en U13A ou être surclassé en U14A.
- Les statistiques gardent la trace de l'équipe dans laquelle le joueur a joué chaque match.

## Rôles

| Rôle | Droits |
|---|---|
| **Admin club** | Gère les saisons, les catégories et les comptes coachs |
| **Coach** | Gère sa ou ses catégories et équipes, recherche et convoque n'importe quel joueur du club |
| **Parent** | Remplit le formulaire de consentement (sans compte) |
| **Public** | Consulte les liens publics (convocations, cartes autorisées) |

## Modules

### 1. Joueurs et coachs
- Liste et fiche des joueurs : prénom, nom, date de naissance, licence, poste, photo.
- Recherche dans tout le club (nom, catégorie, équipe, poste).
- Liste des coachs et de leurs affectations (catégorie, équipe, rôle principal ou adjoint).

### 2. Planning des entraînements
- **Planning commun par catégorie**, défini à l'avance par les coachs (par ex. mardi et jeudi de 18h à 19h30).
- Les séances de la saison sont générées automatiquement à partir des créneaux types.
- **Périodes sans entraînement** (vacances, terrain fermé) saisies à la main par les coachs.
- Annulation ponctuelle d'une séance, avec un motif. Une séance annulée ne compte pas dans les statistiques.
- Pas d'import des vacances scolaires et pas de notification d'annulation.

### 3. Présences
- Formulaire coach : la séance du jour (date et horaire) et **tous les joueurs de la catégorie, triés par prénom**.
- Statuts : **Présent** (par défaut), **Absent**, **Justifié** (motif facultatif : malade, blessé, école, famille, autre).
- Ajout possible d'un joueur d'une autre catégorie.
- La saisie reste modifiable après coup. Les séances passées non saisies apparaissent « à compléter ».
- Les présences sont visibles **uniquement par les coachs**.
- *Évolution future : import depuis la photo de la feuille de présence (OCR).*

### 4. Matchs et convocations
- Les matchs sont **par équipe** : adversaire, date, heure de rendez-vous, coup d'envoi, lieu, domicile ou extérieur.
- Composition : titulaires, remplaçants, postes.
- **Lien public** non devinable et non indexé par les moteurs de recherche, désactivé quelques jours après le match.
- Affichage des noms : voir la section Consentement.
- Après le match : score, minutes jouées, buts et passes décisives par joueur.

### 5. Cartes joueurs (cartes SCGT)
- Une carte de style « jeu vidéo de foot », avec un **design original aux couleurs du club** (sans marque ni visuel FIFA).
- Capacités notées **de 0 à 100** par les coachs : **Vitesse, Technique, Passe, Tir, Défense, Physique**, plus **Mental** activable par catégorie.
- **Note générale** calculée automatiquement.
- Chaque évaluation crée une **nouvelle carte**, ce qui donne un historique de l'évolution.
- La carte affiche la **catégorie** (U13) mais pas l'équipe, puisque les joueurs alternent entre les équipes.
- Niveau de la carte selon la note générale : **bronze 0–49, argent 50–64, or 65–79, SCGT (élite) 80+**.
- **Lien public** par joueur, accessible seulement avec le consentement parental.

### 6. Statistiques individuelles
- Taux de présence aux entraînements (hors séances annulées).
- Matchs joués, équipes fréquentées, minutes, buts et passes décisives.
- Évolution des notes de carte dans le temps.

### 7. Consentement parental (RGPD)
Parcours :
1. Formulaire public : prénom, nom et email du parent, puis catégorie de l'enfant.
2. **Vérification de l'email** par un lien envoyé au parent.
3. Choix de l'enfant dans la liste, affichée en **prénom + initiale du nom** uniquement.
4. Consentements séparés : carte publique, photo, nom complet sur les convocations.
5. **Validation par un coach** du lien entre le parent et l'enfant.
6. Retrait du consentement possible à tout moment, via un lien reçu par email.

Règles :
- Un enfant peut avoir plusieurs parents. Le consentement d'un seul parent validé suffit.
- Chaque accord ou retrait est **historisé** : qui, quoi, quand.

| | Sans consentement | Avec consentement |
|---|---|---|
| **Convocation** | Prénom (+ initiale si deux prénoms identiques) | Prénom + nom (+ photo si autorisée) |
| **Carte joueur** | Visible par les coachs uniquement | Lien public |
| **Liste des joueurs** | Coachs uniquement | Coachs uniquement |

## Évolutions prévues
- Import des présences depuis une photo (OCR).
- Confirmation de présence au match par les parents.
- Alertes (par ex. 3 absences non justifiées d'affilée).
- Déploiement automatique via GitHub Actions.
