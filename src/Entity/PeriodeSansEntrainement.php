<?php

namespace App\Entity;

use App\Repository\PeriodeSansEntrainementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Vacances, terrain fermé… : aucune séance n'est générée sur la période.
 */
#[ORM\Entity(repositoryClass: PeriodeSansEntrainementRepository::class)]
class PeriodeSansEntrainement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Categorie $categorie = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(propertyPath: 'dateDebut', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez le motif (vacances, terrain fermé…).')]
    private string $motif = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTimeImmutable $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTimeImmutable $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function setMotif(string $motif): static
    {
        $this->motif = trim($motif);

        return $this;
    }

    public function contient(\DateTimeImmutable $date): bool
    {
        $jour = $date->format('Y-m-d');

        return $jour >= $this->dateDebut?->format('Y-m-d') && $jour <= $this->dateFin?->format('Y-m-d');
    }
}
