<?php

namespace App\Command;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Crée un compte coach ou administrateur, notamment le premier admin du club.
 *
 *   bin/console app:creer-utilisateur admin@scgt.fr Prénom Nom --admin
 */
#[AsCommand(name: 'app:creer-utilisateur', description: 'Crée un compte coach (ou administrateur avec --admin)')]
final class CreerUtilisateurCommand
{
    public function __construct(
        private readonly UtilisateurRepository $utilisateurs,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email de connexion')] string $email,
        #[Argument('Prénom')] string $prenom,
        #[Argument('Nom')] string $nom,
        #[Option('Donne le rôle administrateur du club')] bool $admin = false,
    ): int {
        if ($this->utilisateurs->findOneBy(['email' => mb_strtolower(trim($email))])) {
            $io->error(\sprintf('Un compte existe déjà pour %s.', $email));

            return Command::FAILURE;
        }

        $motDePasse = $io->askHidden('Mot de passe (8 caractères minimum)', static function (?string $valeur): string {
            if (null === $valeur || mb_strlen($valeur) < 8) {
                throw new \RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
            }

            return $valeur;
        });

        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setPrenom($prenom)
            ->setNom($nom)
            ->setRoles($admin ? [Utilisateur::ROLE_ADMIN] : []);
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));

        $erreurs = $this->validator->validate($utilisateur);
        if (\count($erreurs) > 0) {
            foreach ($erreurs as $erreur) {
                $io->error($erreur->getPropertyPath().' : '.$erreur->getMessage());
            }

            return Command::FAILURE;
        }

        $this->em->persist($utilisateur);
        $this->em->flush();

        $io->success(\sprintf('Compte %s créé pour %s.', $admin ? 'administrateur' : 'coach', $utilisateur->getNomComplet()));

        return Command::SUCCESS;
    }
}
