<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Compte avec connexion : coach ou administrateur du club.
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    public const string ROLE_ADMIN = 'ROLE_ADMIN';
    public const string ROLE_COACH = 'ROLE_COACH';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $prenom = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $nom = '';

    #[ORM\Column]
    private bool $actif = true;

    /** @var Collection<int, AffectationCoach> */
    #[ORM\OneToMany(targetEntity: AffectationCoach::class, mappedBy: 'utilisateur', cascade: ['persist'], orphanRemoval: true)]
    private Collection $affectations;

    public function __construct()
    {
        $this->affectations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * Tout utilisateur connecté est au moins coach.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, self::ROLE_COACH]));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = array_values($roles);

        return $this;
    }

    public function isAdmin(): bool
    {
        return \in_array(self::ROLE_ADMIN, $this->roles, true);
    }

    public function setAdmin(bool $admin): static
    {
        $roles = array_diff($this->roles, [self::ROLE_ADMIN]);

        return $this->setRoles($admin ? [...$roles, self::ROLE_ADMIN] : $roles);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = trim($prenom);

        return $this;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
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

    /** @return Collection<int, AffectationCoach> */
    public function getAffectations(): Collection
    {
        return $this->affectations;
    }

    public function addAffectation(AffectationCoach $affectation): static
    {
        if (!$this->affectations->contains($affectation)) {
            $this->affectations->add($affectation);
            $affectation->setUtilisateur($this);
        }

        return $this;
    }

    public function removeAffectation(AffectationCoach $affectation): static
    {
        $this->affectations->removeElement($affectation);

        return $this;
    }

    /**
     * Exigée par UserInterface en 7.4, supprimée en 8.0 : aucune donnée sensible en clair à effacer.
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    /**
     * Appelée à chaque requête avec l'utilisateur rechargé depuis la base : si le compte a été
     * désactivé, ou si son mot de passe ou ses rôles ont changé, la session est fermée.
     */
    public function isEqualTo(UserInterface $user): bool
    {
        if (!$user instanceof self || !$user->isActif() || $user->getEmail() !== $this->email) {
            return false;
        }

        // En session, le mot de passe n'est conservé que sous forme d'empreinte (voir __serialize)
        $memeMotDePasse = $this->password === $user->getPassword()
            || $this->password === hash('crc32c', $user->getPassword());

        $roles = $this->getRoles();
        $nouveauxRoles = $user->getRoles();
        sort($roles);
        sort($nouveauxRoles);

        return $memeMotDePasse && $roles === $nouveauxRoles;
    }

    public function __toString(): string
    {
        return $this->getNomComplet();
    }

    /**
     * Le hash du mot de passe ne doit pas être stocké tel quel en session.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }
}
