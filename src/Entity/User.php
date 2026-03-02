<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Entité User pour le système de gestion médicale.
 * 
 * Cette entité représente tous les utilisateurs du système :
 * - Administrateurs (ROLE_ADMIN)
 * - Médecins (ROLE_MEDECIN)
 * - Secrétaires (ROLE_SECRETAIRE)
 * - Patients (ROLE_PATIENT)
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\HasLifecycleCallbacks]
class User implements PasswordAuthenticatedUserInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $email;

    #[ORM\Column(type: 'string')]
    private string $password;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $nom = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $prenom = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $dateNaissance = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isVerified = false;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $lastLogin = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $avatar = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    /**
     * Get user ID
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get user email
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Set user email
     */
    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Get user identifier for authentication
     * 
     * This is used by Symfony security to identify the user.
     */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * Get hashed password
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Set hashed password
     */
    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Get user roles
     * 
     * @return string[]
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        
        // Ensure every user has at least ROLE_USER
        if (empty($roles)) {
            $roles[] = 'ROLE_USER';
        }

        return array_unique($roles);
    }

    /**
     * Set user roles
     * 
     * @param string[] $roles
     */
    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * Get user first name (prénom)
     */
    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    /**
     * Set user first name (prénom)
     */
    public function setPrenom(?string $prenom): self
    {
        $this->prenom = $prenom;

        return $this;
    }

    /**
     * Get user last name (nom)
     */
    public function getNom(): ?string
    {
        return $this->nom;
    }

    /**
     * Set user last name (nom)
     */
    public function setNom(?string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    /**
     * Get user phone number
     */
    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    /**
     * Set user phone number
     */
    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }

    /**
     * Get birth date
     */
    public function getDateNaissance(): ?\DateTimeInterface
    {
        return $this->dateNaissance;
    }

    /**
     * Set birth date
     */
    public function setDateNaissance(?\DateTimeInterface $dateNaissance): self
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    /**
     * Get user age based on dateNaissance
     */
    public function getAge(): ?int
    {
        if (!$this->dateNaissance instanceof \DateTimeInterface) {
            return null;
        }

        $today = new \DateTimeImmutable('today');

        return $this->dateNaissance->diff($today)->y;
    }

    /**
     * Check if user is verified
     */
    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    /**
     * Set user verified status
     */
    public function setIsVerified(bool $isVerified): self
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    /**
     * Get last login date
     */
    public function getLastLogin(): ?\DateTimeInterface
    {
        return $this->lastLogin;
    }

    /**
     * Set last login date
     */
    public function setLastLogin(?\DateTimeInterface $lastLogin): self
    {
        $this->lastLogin = $lastLogin;

        return $this;
    }

    /**
     * Get avatar path
     */
    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    /**
     * Set avatar path
     */
    public function setAvatar(?string $avatar): self
    {
        $this->avatar = $avatar;

        return $this;
    }

    /**
     * Check if user account is active
     */
    public function isActive(): bool
    {
        return $this->isActive;
    }

    /**
     * Set user account active status
     */
    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    /**
     * Get creation date
     */
    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    /**
     * Set creation date
     */
    public function setCreatedAt(?\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Get last update date
     */
    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    /**
     * Set last update date
     */
    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Get salt (not needed for bcrypt)
     */
    public function getSalt(): ?string
    {
        return null;
    }

    /**
     * Erase sensitive data (not used in this implementation)
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
    }

    /**
     * Get full name (prénom + nom)
     */
    public function getFullName(): string
    {
        return trim(($this->prenom ?? '') . ' ' . ($this->nom ?? ''));
    }

    /**
     * @return string String representation of the user
     */
    public function __toString(): string
    {
        return $this->email;
    }

    /**
     * Callback for updating timestamps
     */
    #[ORM\PreUpdate]
    public function updatedAt(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
