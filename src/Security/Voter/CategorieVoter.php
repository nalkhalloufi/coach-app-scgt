<?php

namespace App\Security\Voter;

use App\Entity\Categorie;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * CATEGORIE_GERER : joueurs, planning et présences d'une catégorie.
 * Accordé aux admins et aux coachs affectés à la catégorie (avec ou sans équipe).
 *
 * @extends Voter<string, Categorie>
 */
final class CategorieVoter extends Voter
{
    public const string GERER = 'CATEGORIE_GERER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::GERER === $attribute && $subject instanceof Categorie;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        if ($utilisateur->isAdmin()) {
            return true;
        }

        foreach ($utilisateur->getAffectations() as $affectation) {
            if ($affectation->getCategorie() === $subject) {
                return true;
            }
        }

        $vote?->addReason('Vous n\'êtes pas affecté à cette catégorie.');

        return false;
    }
}
