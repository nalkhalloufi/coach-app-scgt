<?php

namespace App\Entity;

use App\Repository\SaisonRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saison sportive (par ex. « 2026-2027 »). Une seule saison est active à la fois.
 */
#[ORM\Entity(repositoryClass: SaisonRepository::class)]
#[ORM\UniqueConstraint(name: 'saison_une_seule_active', fields: ['active'], options: ['where' => '(active = true)'])]
#[UniqueEntity(fields: ['libelle'], message: 'Cette saison existe déjà.')]
class Saison
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{4}-\d{4}$/', message: 'Format attendu : 2026-2027.')]
    private string $libelle = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'dateDebut', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column]
    private bool $active = false;

    /** @var Collection<int, Categorie> */
    #[ORM\OneToMany(targetEntity: Categorie::class, mappedBy: 'saison')]
    #[ORM\OrderBy(['nom' => 'ASC'])]
    private Collection $categories;

    public function __construct()
    {
        $this->categories = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = trim($libelle);

        return $this;
    }

    /** Année civile de fin de saison : sert au calcul des catégories (U13 = né en anneeFin - 13). */
    public function getAnneeFin(): ?int
    {
        return $this->dateFin ? (int) $this->dateFin->format('Y') : null;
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

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    /** @return Collection<int, Categorie> */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function __toString(): string
    {
        return $this->libelle;
    }
}
