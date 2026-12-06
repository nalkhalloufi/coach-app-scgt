<?php

namespace App\Entity;

use App\Enum\MotifAbsence;
use App\Enum\StatutPresence;
use App\Repository\PresenceRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Présence d'un joueur à une séance. Visible uniquement par les coachs.
 */
#[ORM\Entity(repositoryClass: PresenceRepository::class)]
#[ORM\UniqueConstraint(fields: ['seance', 'joueur'])]
class Presence
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'presences')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Seance $seance = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Joueur $joueur = null;

    #[ORM\Column(length: 20, enumType: StatutPresence::class)]
    private StatutPresence $statut = StatutPresence::PRESENT;

    #[ORM\Column(length: 20, nullable: true, enumType: MotifAbsence::class)]
    private ?MotifAbsence $motif = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $saisiPar = null;

    #[ORM\Column]
    private \DateTimeImmutable $saisiLe;

    public function __construct(Joueur $joueur)
    {
        $this->joueur = $joueur;
        $this->saisiLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSeance(): ?Seance
    {
        return $this->seance;
    }

    public function setSeance(?Seance $seance): static
    {
        $this->seance = $seance;

        return $this;
    }

    public function getJoueur(): ?Joueur
    {
        return $this->joueur;
    }

    public function getStatut(): StatutPresence
    {
        return $this->statut;
    }

    public function getMotif(): ?MotifAbsence
    {
        return $this->motif;
    }

    /**
     * Le motif n'a de sens que pour une absence justifiée. Ne trace la saisie
     * (auteur, date) que si quelque chose change réellement.
     */
    public function saisir(StatutPresence $statut, ?MotifAbsence $motif, Utilisateur $par): static
    {
        $motif = StatutPresence::JUSTIFIE === $statut ? $motif : null;
        if (null !== $this->id && $statut === $this->statut && $motif === $this->motif) {
            return $this;
        }

        $this->statut = $statut;
        $this->motif = $motif;
        $this->saisiPar = $par;
        $this->saisiLe = new \DateTimeImmutable();

        return $this;
    }

    public function getSaisiPar(): ?Utilisateur
    {
        return $this->saisiPar;
    }

    public function getSaisiLe(): \DateTimeImmutable
    {
        return $this->saisiLe;
    }
}
