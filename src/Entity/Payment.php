<?php

namespace App\Entity;

use App\Repository\PaymentRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payment')]
#[ORM\HasLifecycleCallbacks]
class Payment
{
    public const MODE_ESPECES = 'Espèces';
    public const MODE_CARTE = 'Carte';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: RendezVous::class, inversedBy: 'payment')]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?RendezVous $rendezVous = null;

    #[ORM\Column(type: 'decimal', precision: 8, scale: 2)]
    private string $montant = '0.00';

    #[ORM\Column(type: 'string', length: 20, options: ['default' => self::MODE_ESPECES])]
    private string $mode = self::MODE_ESPECES;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $encaissePar = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRendezVous(): ?RendezVous
    {
        return $this->rendezVous;
    }

    public function setRendezVous(?RendezVous $rendezVous): self
    {
        $this->rendezVous = $rendezVous;

        return $this;
    }

    public function getMontant(): string
    {
        return $this->montant;
    }

    public function setMontant(string $montant): self
    {
        $this->montant = $montant;

        return $this;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getEncaissePar(): ?User
    {
        return $this->encaissePar;
    }

    public function setEncaissePar(?User $encaissePar): self
    {
        $this->encaissePar = $encaissePar;

        return $this;
    }

    public function getPatient(): ?Patient
    {
        return $this->rendezVous?->getPatient();
    }

    public function getServiceLabel(): string
    {
        return $this->rendezVous?->getServiceType()
            ?: $this->rendezVous?->getMotif()
            ?: 'Consultation';
    }

    public function getModeLabel(): string
    {
        return match($this->mode) {
            self::MODE_ESPECES => 'Espèces',
            self::MODE_CARTE => 'Carte',
            default => $this->mode,
        };
    }
}
