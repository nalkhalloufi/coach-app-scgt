<?php

namespace App\Twig\Components;

use App\Entity\Categorie;
use App\Entity\InscriptionSaison;
use App\Enum\Poste;
use App\Repository\CategorieRepository;
use App\Repository\InscriptionSaisonRepository;
use App\Service\SaisonCourante;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Recherche instantanée des joueurs de tout le club (saison en cours).
 * Les critères sont repris dans l'URL : le bouton « retour » du téléphone les conserve.
 */
#[AsLiveComponent]
final class RechercheJoueurs
{
    use DefaultActionTrait;

    public const int LIMITE = 100;

    #[LiveProp(writable: true, url: true)]
    public string $q = '';

    #[LiveProp(writable: true, url: true)]
    public ?int $categorie = null;

    #[LiveProp(writable: true, url: true)]
    public string $poste = '';

    public function __construct(
        private readonly SaisonCourante $saisonCourante,
        private readonly CategorieRepository $categories,
        private readonly InscriptionSaisonRepository $inscriptions,
    ) {
    }

    /** @return list<Categorie> */
    public function getCategories(): array
    {
        $saison = $this->saisonCourante->get();

        return $saison ? $this->categories->findBySaison($saison) : [];
    }

    /** @return list<Poste> */
    public function getPostes(): array
    {
        return Poste::cases();
    }

    /** @return list<InscriptionSaison> */
    public function getResultats(): array
    {
        $saison = $this->saisonCourante->get();
        if (!$saison) {
            return [];
        }

        $categorie = $this->categorie ? $this->categories->find($this->categorie) : null;

        return $this->inscriptions->rechercher(
            $saison,
            texte: $this->q,
            categorie: $categorie?->getSaison() === $saison ? $categorie : null,
            poste: Poste::tryFrom($this->poste),
            limite: self::LIMITE + 1,
        );
    }
}
