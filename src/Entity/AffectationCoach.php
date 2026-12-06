<?php

namespace App\Entity;

use App\Enum\RoleAffectation;
use App\Repository\AffectationCoachRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Affecte un coach à une catégorie (planning, présences, joueurs) et, éventuellement,
 * à une équipe de cette catégorie (gestion des matchs de l'équipe).
 */
#[ORM\Entity(repositoryClass: AffectationCoachRepository::class)]
#[ORM\UniqueConstraint(fields: ['utilisateur', 'categorie', 'equipe'])]
#[UniqueEntity(fields: ['utilisateur', 'categorie', 'equipe'], message: 'Cette affectation existe déjà.', errorPath: 'categorie', ignoreNull: false)]
class AffectationCoach
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'affectations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne(inversedBy: 'affectations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Categorie $categorie = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Equipe $equipe = null;

    #[ORM\Column(enumType: RoleAffectation::class)]
    private RoleAffectation $role = RoleAffectation::PRINCIPAL;

    #[Assert\Callback]
    public function verifierEquipe(ExecutionContextInterface $context): void
    {
        if ($this->equipe && $this->equipe->getCategorie() !== $this->categorie) {
            $context->buildViolation('L\'équipe doit appartenir à la catégorie choisie.')
                ->atPath('equipe')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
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

    public function getEquipe(): ?Equipe
    {
        return $this->equipe;
    }

    public function setEquipe(?Equipe $equipe): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    public function getRole(): RoleAffectation
    {
        return $this->role;
    }

    public function setRole(RoleAffectation $role): static
    {
        $this->role = $role;

        return $this;
    }

    /** « U13 (2026-2027) · U13A · Coach principal » */
    public function getLibelle(): string
    {
        return implode(' · ', array_filter([
            (string) $this->categorie,
            $this->equipe?->getLibelle(),
            $this->role->libelle(),
        ]));
    }

    public function __toString(): string
    {
        return $this->getLibelle();
    }
}
