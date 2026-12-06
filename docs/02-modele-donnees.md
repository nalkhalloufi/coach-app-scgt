# Modèle de données (entités Doctrine, sur le papier)

## Vue d'ensemble

```
Saison ──┬── Categorie ──┬── Equipe ──── Match ──── Convocation ──── Joueur
         │               │
         │               ├── CreneauType ──► Seance ──── Presence ──── Joueur
         │               ├── PeriodeSansEntrainement
         │               └── AffectationCoach ──── Utilisateur (coach)
         │
         └── InscriptionSaison ──── Joueur ──┬── CarteJoueur
                                             └── LienParentJoueur ──── Parent
                                                         └── Consentement
```

## Structure du club

### Saison
| Champ | Type | Note |
|---|---|---|
| libelle | string | « 2026-2027 » |
| dateDebut / dateFin | date | |
| active | bool | Une seule saison active |

### Categorie
| Champ | Type | Note |
|---|---|---|
| saison | → Saison | Une catégorie est rattachée à une saison, car les années de naissance changent chaque saison |
| nom | string | « U13 » |
| anneesNaissance | json | ex. `[2014]` |
| mentalActif | bool | Active la capacité Mental sur les cartes |

### Equipe
| Champ | Type | Note |
|---|---|---|
| categorie | → Categorie | |
| nom | string | « A », « B »… |
| *libellé calculé* | | « U13A » |

## Personnes

### Utilisateur (coachs et admins, avec connexion)
| Champ | Type | Note |
|---|---|---|
| email | string unique | Identifiant de connexion |
| password | string (hash) | |
| prenom / nom | string | |
| roles | json | `ROLE_ADMIN`, `ROLE_COACH` |
| actif | bool | |

### AffectationCoach
| Champ | Type | Note |
|---|---|---|
| utilisateur | → Utilisateur | |
| categorie | → Categorie | Donne accès au planning et aux présences de la catégorie |
| equipe | → Equipe, nullable | Si renseignée : gestion des matchs de cette équipe |
| role | enum | `PRINCIPAL`, `ADJOINT` |

### Joueur
| Champ | Type | Note |
|---|---|---|
| prenom / nom | string | |
| dateNaissance | date | |
| numeroLicence | string, nullable | |
| poste | enum | `GARDIEN`, `DEFENSEUR`, `MILIEU`, `ATTAQUANT` |
| photo | string, nullable | Chemin du fichier |
| tokenCarte | string unique | Lien public de la carte, régénérable |
| actif | bool | |

### InscriptionSaison
| Champ | Type | Note |
|---|---|---|
| joueur | → Joueur | |
| saison | → Saison | |
| categorie | → Categorie | Catégorie de référence |
| equipeHabituelle | → Equipe, nullable | Indicatif : n'empêche pas de convoquer le joueur ailleurs |

Contrainte : unique (joueur, saison).

## Planning et présences

### CreneauType
| Champ | Type | Note |
|---|---|---|
| categorie | → Categorie | Planning commun à la catégorie |
| jourSemaine | int (1–7) | |
| heureDebut / heureFin | time | |
| lieu | string, nullable | |
| dateDebut / dateFin | date | Période de validité |

### PeriodeSansEntrainement
| Champ | Type | Note |
|---|---|---|
| categorie | → Categorie | |
| dateDebut / dateFin | date | |
| motif | string | « Vacances de Noël », « Terrain fermé » |

### Seance
| Champ | Type | Note |
|---|---|---|
| categorie | → Categorie | |
| creneauType | → CreneauType, nullable | null pour une séance exceptionnelle |
| date | date | |
| heureDebut / heureFin | time | |
| statut | enum | `PREVUE`, `ANNULEE` |
| motifAnnulation | string, nullable | |

Les séances sont générées à partir des créneaux types, en sautant les périodes sans entraînement.

### Presence
| Champ | Type | Note |
|---|---|---|
| seance | → Seance | |
| joueur | → Joueur | |
| statut | enum | `PRESENT`, `ABSENT`, `JUSTIFIE` |
| motif | enum, nullable | `MALADE`, `BLESSE`, `ECOLE`, `FAMILLE`, `AUTRE` |
| saisiPar | → Utilisateur | |
| saisiLe | datetime | |

Contrainte : unique (seance, joueur).

## Matchs

### Match
| Champ | Type | Note |
|---|---|---|
| equipe | → Equipe | |
| adversaire | string | |
| date | date | |
| heureRendezVous / heureCoupEnvoi | time | |
| lieu | string | |
| domicile | bool | |
| competition | string, nullable | Championnat, coupe, amical |
| scoreEquipe / scoreAdversaire | int, nullable | |
| tokenPublic | string unique | Lien de la convocation |
| publicJusquau | datetime | Désactivation automatique |

### Convocation
| Champ | Type | Note |
|---|---|---|
| match | → Match | |
| joueur | → Joueur | Peut venir de n'importe quelle équipe ou catégorie |
| role | enum | `TITULAIRE`, `REMPLACANT` |
| poste | string, nullable | Pour le schéma de la compo |
| aJoue | bool, nullable | Rempli après le match |
| minutes / buts / passesDecisives | int, nullable | Rempli après le match |

Contrainte : unique (match, joueur).

## Cartes joueurs

### CarteJoueur
| Champ | Type | Note |
|---|---|---|
| joueur | → Joueur | |
| saison | → Saison | |
| dateEvaluation | date | |
| evaluateur | → Utilisateur | |
| vitesse, technique, passe, tir, defense, physique | int 0–100 | |
| mental | int 0–100, nullable | Si la capacité est activée pour la catégorie |
| noteGenerale | int | Calculée et stockée |
| commentaire | text, nullable | Visible par les coachs uniquement |

La **carte affichée** est la plus récente. Les précédentes forment l'historique.

## Parents et consentement

### Parent (sans connexion)
| Champ | Type | Note |
|---|---|---|
| prenom / nom | string | |
| email | string unique | |
| emailVerifieLe | datetime, nullable | |
| tokenGestion | string unique | Lien de gestion et de retrait du consentement |

### LienParentJoueur
| Champ | Type | Note |
|---|---|---|
| parent | → Parent | |
| joueur | → Joueur | |
| statut | enum | `EN_ATTENTE`, `VALIDE`, `REFUSE` |
| validePar | → Utilisateur, nullable | Le coach qui confirme |
| valideLe | datetime, nullable | |

### Consentement (historique, ajout uniquement)
| Champ | Type | Note |
|---|---|---|
| lienParentJoueur | → LienParentJoueur | |
| type | enum | `CARTE_PUBLIQUE`, `PHOTO`, `NOM_COMPLET` |
| accorde | bool | true = accord, false = retrait |
| date | datetime | |

On n'écrase jamais une ligne : l'état courant est la **dernière ligne** pour un type donné.

## Règles d'affichage public

- **Carte publique accessible** si au moins un `LienParentJoueur` est `VALIDE` avec un parent dont l'email est vérifié, et si son dernier consentement `CARTE_PUBLIQUE` est un accord.
- **Nom sur une convocation** : prénom + nom en cas de consentement `NOM_COMPLET`. Sinon prénom seul, avec l'initiale du nom si deux joueurs convoqués portent le même prénom.
- **Photo** affichée seulement en cas de consentement `PHOTO`.
