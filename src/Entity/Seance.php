<?php

namespace App\Entity;

use App\Enum\StatutSeance;
use App\Repository\SeanceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entraînement daté. Généré depuis un créneau type, ou exceptionnel (creneauType null).
 * Une séance annulée ne compte pas dans les statistiques.
 */
#[ORM\Entity(repositoryClass: SeanceRepository::class)]
#[ORM\UniqueConstraint(fields: ['creneauType', 'date'])]
#[ORM\Index(fields: ['date'])]
class Seance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Categorie $categorie = null;

    /** Null pour une séance exceptionnelle. Si le créneau est supprimé, les séances déjà saisies restent. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CreneauType $creneauType = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $date = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $heureDebut = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'heureDebut', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $heureFin = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lieu = null;

    #[ORM\Column(length: 20, enumType: StatutSeance::class)]
    private StatutSeance $statut = StatutSeance::PREVUE;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $motifAnnulation = null;

    /** @var Collection<int, Presence> */
    #[ORM\OneToMany(targetEntity: Presence::class, mappedBy: 'seance', cascade: ['persist'], orphanRemoval: true)]
    private Collection $presences;

    public function __construct()
    {
        $this->presences = new ArrayCollection();
    }

    public static function depuisCreneau(CreneauType $creneau, \DateTimeImmutable $date): self
    {
        return (new self())
            ->setCategorie($creneau->getCategorie())
            ->setCreneauType($creneau)
            ->setDate($date)
            ->appliquerCreneau();
    }

    /** Reporte horaires et lieu du créneau type (après modification du créneau). */
    public function appliquerCreneau(): static
    {
        if ($this->creneauType) {
            $this->heureDebut = $this->creneauType->getHeureDebut();
            $this->heureFin = $this->creneauType->getHeureFin();
            $this->lieu = $this->creneauType->getLieu();
        }

        return $this;
    }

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

    public function getCreneauType(): ?CreneauType
    {
        return $this->creneauType;
    }

    public function setCreneauType(?CreneauType $creneauType): static
    {
        $this->creneauType = $creneauType;

        return $this;
    }

    public function isExceptionnelle(): bool
    {
        return null === $this->creneauType;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(?\DateTimeImmutable $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getHeureDebut(): ?\DateTimeImmutable
    {
        return $this->heureDebut;
    }

    public function setHeureDebut(?\DateTimeImmutable $heureDebut): static
    {
        $this->heureDebut = $heureDebut;

        return $this;
    }

    public function getHeureFin(): ?\DateTimeImmutable
    {
        return $this->heureFin;
    }

    public function setHeureFin(?\DateTimeImmutable $heureFin): static
    {
        $this->heureFin = $heureFin;

        return $this;
    }

    /** Date et heure de début, pour savoir si la séance a commencé. */
    public function getDebut(): ?\DateTimeImmutable
    {
        if (!$this->date || !$this->heureDebut) {
            return null;
        }

        return $this->date->setTime((int) $this->heureDebut->format('H'), (int) $this->heureDebut->format('i'));
    }

    public function getFin(): ?\DateTimeImmutable
    {
        if (!$this->date || !$this->heureFin) {
            return null;
        }

        return $this->date->setTime((int) $this->heureFin->format('H'), (int) $this->heureFin->format('i'));
    }

    public function isEnCours(\DateTimeImmutable $maintenant): bool
    {
        return !$this->isAnnulee() && $this->getDebut() <= $maintenant && $maintenant < $this->getFin();
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(?string $lieu): static
    {
        $this->lieu = '' === trim((string) $lieu) ? null : trim($lieu);

        return $this;
    }

    public function getStatut(): StatutSeance
    {
        return $this->statut;
    }

    public function isAnnulee(): bool
    {
        return StatutSeance::ANNULEE === $this->statut;
    }

    public function annuler(string $motif): static
    {
        $this->statut = StatutSeance::ANNULEE;
        $this->motifAnnulation = trim($motif);

        return $this;
    }

    public function retablir(): static
    {
        $this->statut = StatutSeance::PREVUE;
        $this->motifAnnulation = null;

        return $this;
    }

    public function getMotifAnnulation(): ?string
    {
        return $this->motifAnnulation;
    }

    /** @return Collection<int, Presence> */
    public function getPresences(): Collection
    {
        return $this->presences;
    }

    public function getPresence(Joueur $joueur): ?Presence
    {
        foreach ($this->presences as $presence) {
            if ($presence->getJoueur() === $joueur) {
                return $presence;
            }
        }

        return null;
    }

    public function addPresence(Presence $presence): static
    {
        if (!$this->presences->contains($presence)) {
            $this->presences->add($presence);
            $presence->setSeance($this);
        }

        return $this;
    }

    public function isSaisie(): bool
    {
        return !$this->presences->isEmpty();
    }

    public function __toString(): string
    {
        return \sprintf('%s %s', $this->categorie?->getNom(), $this->date?->format('d/m/Y'));
    }
}
