<?php

namespace App\Entity;

use App\Enum\JourSemaine;
use App\Repository\CreneauTypeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Entraînement récurrent d'une catégorie (par ex. mardi 18h–19h30) sur une période.
 * Les séances de la saison sont générées à partir des créneaux types.
 */
#[ORM\Entity(repositoryClass: CreneauTypeRepository::class)]
class CreneauType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Categorie $categorie = null;

    #[ORM\Column(type: Types::SMALLINT, enumType: JourSemaine::class)]
    #[Assert\NotNull(message: 'Choisissez un jour.')]
    private ?JourSemaine $jourSemaine = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $heureDebut = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'heureDebut', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $heureFin = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lieu = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(propertyPath: 'dateDebut', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $dateFin = null;

    #[Assert\Callback]
    public function verifierPeriode(ExecutionContextInterface $context): void
    {
        $saison = $this->categorie?->getSaison();
        if (!$saison || !$this->dateDebut || !$this->dateFin) {
            return;
        }

        if ($this->dateDebut < $saison->getDateDebut() || $this->dateFin > $saison->getDateFin()) {
            $context->buildViolation('La période doit rester dans la saison ({{ debut }} – {{ fin }}).')
                ->setParameter('{{ debut }}', $saison->getDateDebut()->format('d/m/Y'))
                ->setParameter('{{ fin }}', $saison->getDateFin()->format('d/m/Y'))
                ->atPath('dateFin')
                ->addViolation();
        }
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

    public function getJourSemaine(): ?JourSemaine
    {
        return $this->jourSemaine;
    }

    public function setJourSemaine(?JourSemaine $jourSemaine): static
    {
        $this->jourSemaine = $jourSemaine;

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

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(?string $lieu): static
    {
        $this->lieu = '' === trim((string) $lieu) ? null : trim($lieu);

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

    /** « Mardi 18:00 – 19:30 » */
    public function getLibelle(): string
    {
        return \sprintf('%s %s – %s', $this->jourSemaine?->libelle(), $this->heureDebut?->format('H:i'), $this->heureFin?->format('H:i'));
    }

    public function __toString(): string
    {
        return $this->getLibelle();
    }
}
