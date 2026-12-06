<?php

namespace App\Entity;

use App\Repository\EquipeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Équipe d'une catégorie (« A », « B »…), affichée « U13A ».
 */
#[ORM\Entity(repositoryClass: EquipeRepository::class)]
#[ORM\UniqueConstraint(fields: ['categorie', 'nom'])]
#[UniqueEntity(fields: ['categorie', 'nom'], message: 'Cette équipe existe déjà dans la catégorie.', errorPath: 'nom')]
class Equipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'equipes')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Categorie $categorie = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    private string $nom = '';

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

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = mb_strtoupper(trim($nom));

        return $this;
    }

    /** « U13A » */
    public function getLibelle(): string
    {
        return ($this->categorie?->getNom() ?? '').$this->nom;
    }

    public function __toString(): string
    {
        return $this->getLibelle();
    }
}
