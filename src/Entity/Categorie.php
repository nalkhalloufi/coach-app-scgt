<?php

namespace App\Entity;

use App\Repository\CategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Catégorie d'âge (U13…) pour une saison donnée : les années de naissance changent chaque saison.
 */
#[ORM\Entity(repositoryClass: CategorieRepository::class)]
#[ORM\UniqueConstraint(fields: ['saison', 'nom'])]
#[UniqueEntity(fields: ['saison', 'nom'], message: 'Cette catégorie existe déjà pour cette saison.', errorPath: 'nom')]
class Categorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'categories')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Saison $saison = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    private string $nom = '';

    /** @var list<int> */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\Count(min: 1, minMessage: 'Indiquez au moins une année de naissance.')]
    #[Assert\All([new Assert\Range(min: 1990, max: 2100)])]
    private array $anneesNaissance = [];

    #[ORM\Column]
    private bool $mentalActif = false;

    /** @var Collection<int, Equipe> */
    #[ORM\OneToMany(targetEntity: Equipe::class, mappedBy: 'categorie', cascade: ['persist'])]
    #[ORM\OrderBy(['nom' => 'ASC'])]
    private Collection $equipes;

    /** @var Collection<int, AffectationCoach> */
    #[ORM\OneToMany(targetEntity: AffectationCoach::class, mappedBy: 'categorie')]
    private Collection $affectations;

    public function __construct()
    {
        $this->equipes = new ArrayCollection();
        $this->affectations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = mb_strtoupper(trim($nom));

        return $this;
    }

    /** @return list<int> */
    public function getAnneesNaissance(): array
    {
        return $this->anneesNaissance;
    }

    /** @param list<int|string> $anneesNaissance */
    public function setAnneesNaissance(array $anneesNaissance): static
    {
        $annees = array_map('intval', array_filter($anneesNaissance, static fn ($a) => '' !== trim((string) $a)));
        sort($annees);
        $this->anneesNaissance = array_values(array_unique($annees));

        return $this;
    }

    /** Saisie sous forme de texte (« 2014, 2015 ») dans les formulaires. */
    public function getAnneesNaissanceTexte(): string
    {
        return implode(', ', $this->anneesNaissance);
    }

    public function setAnneesNaissanceTexte(?string $texte): static
    {
        return $this->setAnneesNaissance(preg_split('/[\s,;]+/', (string) $texte) ?: []);
    }

    public function isMentalActif(): bool
    {
        return $this->mentalActif;
    }

    public function setMentalActif(bool $mentalActif): static
    {
        $this->mentalActif = $mentalActif;

        return $this;
    }

    /** @return Collection<int, Equipe> */
    public function getEquipes(): Collection
    {
        return $this->equipes;
    }

    public function addEquipe(Equipe $equipe): static
    {
        if (!$this->equipes->contains($equipe)) {
            $this->equipes->add($equipe);
            $equipe->setCategorie($this);
        }

        return $this;
    }

    /** @return Collection<int, AffectationCoach> */
    public function getAffectations(): Collection
    {
        return $this->affectations;
    }

    public function __toString(): string
    {
        return $this->nom.($this->saison ? ' ('.$this->saison->getLibelle().')' : '');
    }
}
