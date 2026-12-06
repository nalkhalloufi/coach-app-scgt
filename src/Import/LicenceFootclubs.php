<?php

namespace App\Import;

/**
 * Une licence lue dans l'export « Liste licences » de Footclubs.
 */
final readonly class LicenceFootclubs
{
    public function __construct(
        public string $nom,
        public string $prenom,
        public \DateTimeImmutable $dateNaissance,
        public string $numeroLicence,
        public string $sousCategorie,
        public string $etat,
    ) {
    }

    public function isValidee(): bool
    {
        return str_starts_with(mb_strtolower($this->etat), 'valid');
    }
}
