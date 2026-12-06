<?php

namespace App\Service;

use App\Entity\Saison;
use App\Entity\Utilisateur;
use Symfony\Component\HttpFoundation\Request;

/**
 * Accueil et séances montrent les catégories du coach. Un admin peut passer à la vue
 * « tout le club » (?vue=club) ; c'est sa vue par défaut s'il n'est affecté à aucune catégorie.
 */
final class VueCoach
{
    public const string CLUB = 'club';
    public const string MOI = 'moi';

    public function toutLeClub(Request $request, Utilisateur $utilisateur, Saison $saison): bool
    {
        if (!$utilisateur->isAdmin()) {
            return false;
        }

        return match ($request->query->getString('vue')) {
            self::CLUB => true,
            self::MOI => false,
            default => !$this->aDesAffectations($utilisateur, $saison),
        };
    }

    private function aDesAffectations(Utilisateur $utilisateur, Saison $saison): bool
    {
        foreach ($utilisateur->getAffectations() as $affectation) {
            if ($affectation->getCategorie()?->getSaison() === $saison) {
                return true;
            }
        }

        return false;
    }
}
