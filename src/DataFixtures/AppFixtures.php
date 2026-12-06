<?php

namespace App\DataFixtures;

use App\Entity\AffectationCoach;
use App\Entity\Categorie;
use App\Entity\Equipe;
use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use App\Enum\Poste;
use App\Enum\RoleAffectation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration pour le développement local (noms fictifs).
 *
 *   bin/console doctrine:fixtures:load
 *
 * Tous les comptes ont le mot de passe « motdepasse ».
 */
final class AppFixtures extends Fixture
{
    public const string MOT_DE_PASSE = 'motdepasse';

    /** Catégories de la saison en cours : nom => [âge, équipes] (U13 = né en anneeFin - 13) */
    private const array CATEGORIES = [
        'U11' => [11, ['A', 'B']],
        'U12' => [12, ['A']],
        'U13' => [13, ['A', 'B']],
        'U14' => [14, ['A']],
    ];

    private const array PRENOMS = [
        'Lucas', 'Hugo', 'Gabriel', 'Léo', 'Raphaël', 'Arthur', 'Louis', 'Jules', 'Adam', 'Maël',
        'Noah', 'Sacha', 'Nathan', 'Ethan', 'Mohamed', 'Rayan', 'Yanis', 'Ilyes', 'Tom', 'Théo',
        'Enzo', 'Mathis', 'Timéo', 'Axel', 'Paul', 'Kylian', 'Amir', 'Samuel', 'Inès', 'Lina',
        'Jade', 'Chloé', 'Sofia', 'Moussa', 'Ismaël', 'Bilal', 'Antoine', 'Clément', 'Baptiste', 'Evan',
    ];

    private const array NOMS = [
        'Martin', 'Bernard', 'Dubois', 'Thomas', 'Robert', 'Richard', 'Petit', 'Durand', 'Leroy', 'Moreau',
        'Simon', 'Laurent', 'Lefebvre', 'Michel', 'Garcia', 'David', 'Bertrand', 'Roux', 'Vincent', 'Fournier',
        'Morel', 'Girard', 'André', 'Mercier', 'Dupont', 'Lambert', 'Bonnet', 'François', 'Martinez', 'Diallo',
        'Traoré', 'Benali', 'Haddad', 'Nguyen', 'Da Silva', 'Ferreira', 'Rousseau', 'Blanc', 'Guerin', 'Muller',
    ];

    /** @var array<string, int> */
    private array $nomsUtilises = [];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(2026); // mêmes données à chaque chargement

        $precedente = $this->saison('2025-2026', false);
        $courante = $this->saison('2026-2027', true);
        $manager->persist($precedente);
        $manager->persist($courante);

        $categoriesCourantes = $this->categories($manager, $courante);
        $categoriesPrecedentes = $this->categories($manager, $precedente);

        $this->joueurs($manager, $courante, $categoriesCourantes, $precedente, $categoriesPrecedentes);
        $this->comptes($manager, $categoriesCourantes);

        $manager->flush();
    }

    private function saison(string $libelle, bool $active): Saison
    {
        [$debut, $fin] = explode('-', $libelle);

        return (new Saison())
            ->setLibelle($libelle)
            ->setDateDebut(new \DateTimeImmutable($debut.'-07-01'))
            ->setDateFin(new \DateTimeImmutable($fin.'-06-30'))
            ->setActive($active);
    }

    /** @return array<string, Categorie> */
    private function categories(ObjectManager $manager, Saison $saison): array
    {
        $categories = [];
        foreach (self::CATEGORIES as $nom => [$age, $equipes]) {
            $categorie = (new Categorie())
                ->setSaison($saison)
                ->setNom($nom)
                ->setAnneesNaissance([$saison->getAnneeFin() - $age])
                ->setMentalActif($age >= 13);
            foreach ($equipes as $lettre) {
                $categorie->addEquipe((new Equipe())->setNom($lettre));
            }
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        return $categories;
    }

    /**
     * Joueurs inscrits cette saison ; ceux qui étaient déjà au club ont aussi
     * une inscription la saison précédente (catégorie d'âge inférieure).
     *
     * @param array<string, Categorie> $categories
     * @param array<string, Categorie> $categoriesPrecedentes
     */
    private function joueurs(ObjectManager $manager, Saison $saison, array $categories, Saison $precedente, array $categoriesPrecedentes): void
    {
        $postes = [Poste::GARDIEN, Poste::DEFENSEUR, Poste::DEFENSEUR, Poste::MILIEU, Poste::MILIEU, Poste::ATTAQUANT, Poste::ATTAQUANT, null];
        $licence = 2400000;

        foreach ($categories as $categorie) {
            $annee = $categorie->getAnneesNaissance()[0];
            $equipes = $categorie->getEquipes()->toArray();
            $effectif = 12 + 6 * \count($equipes);

            for ($i = 0; $i < $effectif; ++$i) {
                [$prenom, $nom] = $this->nomUnique();
                $joueur = (new Joueur())
                    ->setPrenom($prenom)
                    ->setNom($nom)
                    ->setDateNaissance(new \DateTimeImmutable(\sprintf('%d-%02d-%02d', $annee, mt_rand(1, 12), mt_rand(1, 28))))
                    ->setPoste(0 === $i % 9 ? Poste::GARDIEN : $postes[mt_rand(1, \count($postes) - 1)])
                    ->setNumeroLicence(mt_rand(0, 9) > 0 ? (string) ++$licence : null);

                (new InscriptionSaison($joueur, $saison))
                    ->setCategorie($categorie)
                    ->setEquipeHabituelle($equipes ? $equipes[$i % \count($equipes)] : null);

                // Deux joueurs sur trois étaient déjà au club la saison dernière
                $categoriePrecedente = $this->categoriePourAnnee($categoriesPrecedentes, $annee);
                if ($categoriePrecedente && mt_rand(0, 2) > 0) {
                    $equipesPrecedentes = $categoriePrecedente->getEquipes()->toArray();
                    (new InscriptionSaison($joueur, $precedente))
                        ->setCategorie($categoriePrecedente)
                        ->setEquipeHabituelle($equipesPrecedentes[mt_rand(0, \count($equipesPrecedentes) - 1)]);
                }

                $manager->persist($joueur);
            }
        }

        // Un ancien joueur, parti du club : visible dans l'historique mais plus dans les recherches
        $ancien = (new Joueur())
            ->setPrenom('Kevin')
            ->setNom('Parti')
            ->setDateNaissance(new \DateTimeImmutable('2013-03-14'))
            ->setPoste(Poste::MILIEU)
            ->setActif(false);
        (new InscriptionSaison($ancien, $precedente))->setCategorie($categoriesPrecedentes['U13']);
        $manager->persist($ancien);
    }

    /** @param array<string, Categorie> $categories */
    private function comptes(ObjectManager $manager, array $categories): void
    {
        $this->compte($manager, 'admin@scgt.test', 'Claire', 'Dubois', admin: true);

        $karim = $this->compte($manager, 'coach.u13@scgt.test', 'Karim', 'Benali');
        $this->affecter($karim, $categories['U13'], 'A', RoleAffectation::PRINCIPAL);

        $julie = $this->compte($manager, 'adjoint.u13@scgt.test', 'Julie', 'Martin');
        $this->affecter($julie, $categories['U13'], 'B', RoleAffectation::ADJOINT);

        $thomas = $this->compte($manager, 'coach.u14@scgt.test', 'Thomas', 'Leroy');
        $this->affecter($thomas, $categories['U14'], 'A', RoleAffectation::PRINCIPAL);

        // Coach de catégorie sans équipe attitrée : joueurs et présences, pas de matchs
        $sophie = $this->compte($manager, 'coach.u11@scgt.test', 'Sophie', 'Moreau');
        $this->affecter($sophie, $categories['U11'], null, RoleAffectation::PRINCIPAL);
    }

    private function compte(ObjectManager $manager, string $email, string $prenom, string $nom, bool $admin = false): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setPrenom($prenom)
            ->setNom($nom)
            ->setAdmin($admin);
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE));
        $manager->persist($utilisateur);

        return $utilisateur;
    }

    private function affecter(Utilisateur $utilisateur, Categorie $categorie, ?string $equipe, RoleAffectation $role): void
    {
        $affectation = (new AffectationCoach())
            ->setCategorie($categorie)
            ->setRole($role);
        if ($equipe) {
            foreach ($categorie->getEquipes() as $candidate) {
                if ($candidate->getNom() === $equipe) {
                    $affectation->setEquipe($candidate);
                }
            }
        }
        $utilisateur->addAffectation($affectation);
    }

    /** @param array<string, Categorie> $categories */
    private function categoriePourAnnee(array $categories, int $annee): ?Categorie
    {
        foreach ($categories as $categorie) {
            if (\in_array($annee, $categorie->getAnneesNaissance(), true)) {
                return $categorie;
            }
        }

        return null;
    }

    /**
     * Prénom + nom jamais utilisés ensemble. Les prénoms se répètent volontairement
     * (cas des homonymes sur les convocations).
     *
     * @return array{string, string}
     */
    private function nomUnique(): array
    {
        do {
            $prenom = self::PRENOMS[mt_rand(0, \count(self::PRENOMS) - 1)];
            $nom = self::NOMS[mt_rand(0, \count(self::NOMS) - 1)];
        } while (isset($this->nomsUtilises[$prenom.$nom]));
        $this->nomsUtilises[$prenom.$nom] = 1;

        return [$prenom, $nom];
    }
}
