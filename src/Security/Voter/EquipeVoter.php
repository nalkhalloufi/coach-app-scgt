<?php

namespace App\Security\Voter;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * EQUIPE_GERER : matchs et convocations d'une équipe.
 * Accordé aux admins et aux coachs affectés explicitement à cette équipe.
 *
 * @extends Voter<string, Equipe>
 */
final class EquipeVoter extends Voter
{
    public const string GERER = 'EQUIPE_GERER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::GERER === $attribute && $subject instanceof Equipe;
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
            if ($affectation->getEquipe() === $subject) {
                return true;
            }
        }

        $vote?->addReason('Vous n\'êtes pas affecté à cette équipe.');

        return false;
    }
}
