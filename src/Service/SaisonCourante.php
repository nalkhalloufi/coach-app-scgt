<?php

namespace App\Service;

use App\Entity\Saison;
use App\Repository\SaisonRepository;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Saison active, chargée une fois par requête.
 */
final class SaisonCourante implements ResetInterface
{
    private ?Saison $saison = null;
    private bool $chargee = false;

    public function __construct(private readonly SaisonRepository $saisons)
    {
    }

    public function get(): ?Saison
    {
        if (!$this->chargee) {
            $this->saison = $this->saisons->findActive();
            $this->chargee = true;
        }

        return $this->saison;
    }

    public function reset(): void
    {
        $this->saison = null;
        $this->chargee = false;
    }
}
