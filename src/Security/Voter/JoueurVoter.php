<?php

namespace App\Security\Voter;

use App\Entity\Joueur;
use App\Entity\Utilisateur;
use App\Repository\SaisonRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * JOUEUR_MODIFIER : tout coach peut consulter et rechercher les joueurs du club,
 * mais seuls les coachs de sa catégorie (saison active) peuvent modifier sa fiche.
 * Un joueur sans inscription cette saison peut être réinscrit par n'importe quel coach.
 *
 * @extends Voter<string, Joueur>
 */
final class JoueurVoter extends Voter
{
    public const string MODIFIER = 'JOUEUR_MODIFIER';

    public function __construct(
        private readonly SaisonRepository $saisons,
        private readonly Security $security,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MODIFIER === $attribute && $subject instanceof Joueur;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$token->getUser() instanceof Utilisateur) {
            return false;
        }

        $saison = $this->saisons->findActive();
        $inscription = $saison ? $subject->getInscription($saison) : null;
        if (null === $inscription) {
            return true;
        }

        return $this->security->isGranted(CategorieVoter::GERER, $inscription->getCategorie());
    }
}
