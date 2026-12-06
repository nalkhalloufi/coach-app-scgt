<?php

namespace App\Entity;

use App\Enum\Poste;
use App\Repository\JoueurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Un joueur appartient au club, pas à une équipe : son rattachement est porté
 * chaque saison par une InscriptionSaison.
 */
#[ORM\Entity(repositoryClass: JoueurRepository::class)]
#[ORM\Index(fields: ['nom', 'prenom'])]
#[UniqueEntity(fields: ['prenom', 'nom', 'dateNaissance'], message: 'Ce joueur existe déjà (même prénom, nom et date de naissance).', errorPath: 'nom')]
#[UniqueEntity(fields: ['numeroLicence'], message: 'Ce numéro de licence est déjà attribué à un autre joueur.', ignoreNull: true)]
class Joueur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $prenom = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $nom = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\LessThan('today', message: 'La date de naissance doit être dans le passé.')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column(length: 30, unique: true, nullable: true)]
    private ?string $numeroLicence = null;

    #[ORM\Column(nullable: true, enumType: Poste::class)]
    private ?Poste $poste = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /** Jeton du lien public de la carte : non devinable, régénérable. */
    #[ORM\Column(length: 64, unique: true)]
    private string $tokenCarte;

    #[ORM\Column]
    private bool $actif = true;

    /** @var Collection<int, InscriptionSaison> */
    #[ORM\OneToMany(targetEntity: InscriptionSaison::class, mappedBy: 'joueur', cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $inscriptions;

    public function __construct()
    {
        $this->inscriptions = new ArrayCollection();
        $this->regenererTokenCarte();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = self::normaliserNom($prenom);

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

    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    /** « Lucas M. » */
    public function getPrenomInitiale(): string
    {
        return trim($this->prenom.' '.mb_substr($this->nom, 0, 1).'.');
    }

    public function getDateNaissance(): ?\DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getAnneeNaissance(): ?int
    {
        return $this->dateNaissance ? (int) $this->dateNaissance->format('Y') : null;
    }

    public function getNumeroLicence(): ?string
    {
        return $this->numeroLicence;
    }

    public function setNumeroLicence(?string $numeroLicence): static
    {
        $numeroLicence = null !== $numeroLicence ? trim($numeroLicence) : null;
        $this->numeroLicence = '' === $numeroLicence ? null : $numeroLicence;

        return $this;
    }

    public function getPoste(): ?Poste
    {
        return $this->poste;
    }

    public function setPoste(?Poste $poste): static
    {
        $this->poste = $poste;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    public function getTokenCarte(): string
    {
        return $this->tokenCarte;
    }

    public function regenererTokenCarte(): static
    {
        $this->tokenCarte = bin2hex(random_bytes(16));

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /** @return Collection<int, InscriptionSaison> */
    public function getInscriptions(): Collection
    {
        return $this->inscriptions;
    }

    public function getInscription(Saison $saison): ?InscriptionSaison
    {
        foreach ($this->inscriptions as $inscription) {
            if ($inscription->getSaison() === $saison) {
                return $inscription;
            }
        }

        return null;
    }

    public function removeInscription(InscriptionSaison $inscription): static
    {
        $this->inscriptions->removeElement($inscription);

        return $this;
    }

    /** « 2026-2027 U13B · 2025-2026 U12A », de la plus récente à la plus ancienne */
    public function getInscriptionsResume(): string
    {
        $inscriptions = $this->inscriptions->toArray();
        usort($inscriptions, static fn (InscriptionSaison $a, InscriptionSaison $b) => $b->getSaison()?->getDateDebut() <=> $a->getSaison()?->getDateDebut());

        return implode(' · ', array_map(
            static fn (InscriptionSaison $i) => $i->getSaison()?->getLibelle().' '.($i->getEquipeHabituelle()?->getLibelle() ?? $i->getCategorie()?->getNom()),
            $inscriptions,
        ));
    }

    /** Une seule inscription par saison (contrôlé aussi en base). */
    #[Assert\Callback]
    public function verifierInscriptions(ExecutionContextInterface $context): void
    {
        $saisons = [];
        foreach ($this->inscriptions as $index => $inscription) {
            $libelle = $inscription->getSaison()?->getLibelle();
            if (null !== $libelle && isset($saisons[$libelle])) {
                $context->buildViolation('Le joueur est déjà inscrit pour la saison {{ saison }}.')
                    ->setParameter('{{ saison }}', $libelle)
                    ->atPath('inscriptions['.$index.'].saison')
                    ->addViolation();
            }
            $saisons[$libelle] = true;
        }
    }

    public function addInscription(InscriptionSaison $inscription): static
    {
        if (!$this->inscriptions->contains($inscription)) {
            $this->inscriptions->add($inscription);
            $inscription->setJoueur($this);
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->getNomComplet();
    }

    /** « jean-marc » → « Jean-Marc » */
    private static function normaliserNom(string $valeur): string
    {
        return mb_convert_case(mb_strtolower(trim($valeur)), \MB_CASE_TITLE);
    }
}
