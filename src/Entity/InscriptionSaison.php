<?php

namespace App\Entity;

use App\Repository\InscriptionSaisonRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Rattachement d'un joueur à une catégorie de référence pour une saison.
 * L'équipe habituelle est indicative : le joueur peut être convoqué dans n'importe quelle équipe.
 */
#[ORM\Entity(repositoryClass: InscriptionSaisonRepository::class)]
#[ORM\UniqueConstraint(fields: ['joueur', 'saison'])]
#[UniqueEntity(fields: ['joueur', 'saison'], message: 'Ce joueur est déjà inscrit pour cette saison.', errorPath: 'categorie')]
class InscriptionSaison
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'inscriptions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\Valid]
    private ?Joueur $joueur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Saison $saison = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une catégorie.')]
    private ?Categorie $categorie = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Equipe $equipeHabituelle = null;

    public function __construct(?Joueur $joueur = null, ?Saison $saison = null)
    {
        $joueur?->addInscription($this);
        $this->saison = $saison;
    }

    #[Assert\Callback]
    public function verifierCoherence(ExecutionContextInterface $context): void
    {
        if ($this->categorie && $this->saison && $this->categorie->getSaison() !== $this->saison) {
            $context->buildViolation('Cette catégorie n\'appartient pas à la saison {{ saison }}.')
                ->setParameter('{{ saison }}', $this->saison->getLibelle())
                ->atPath('categorie')
                ->addViolation();
        }

        if ($this->equipeHabituelle && $this->equipeHabituelle->getCategorie() !== $this->categorie) {
            $context->buildViolation('L\'équipe {{ equipe }} n\'appartient pas à la catégorie choisie.')
                ->setParameter('{{ equipe }}', $this->equipeHabituelle->getLibelle())
                ->atPath('equipeHabituelle')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJoueur(): ?Joueur
    {
        return $this->joueur;
    }

    public function setJoueur(?Joueur $joueur): static
    {
        $this->joueur = $joueur;

        return $this;
    }

    public function getSaison(): ?Saison
    {
        return $this->saison;
    }

    public function setSaison(?Saison $saison): static
    {
        $this->saison = $saison;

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

    public function getEquipeHabituelle(): ?Equipe
    {
        return $this->equipeHabituelle;
    }

    public function setEquipeHabituelle(?Equipe $equipeHabituelle): static
    {
        $this->equipeHabituelle = $equipeHabituelle;

        return $this;
    }

    public function __toString(): string
    {
        return \sprintf('%s · %s', $this->saison?->getLibelle(), $this->equipeHabituelle?->getLibelle() ?? $this->categorie?->getNom());
    }
}
