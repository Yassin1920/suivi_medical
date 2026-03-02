<?php

namespace App\Entity;

use App\Repository\OrdonnanceMedicaleRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrdonnanceMedicaleRepository::class)]
#[ORM\Table(name: 'ordonnance_medicale')]
#[ORM\HasLifecycleCallbacks]
class OrdonnanceMedicale
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $doctorName = '';

    #[ORM\Column(type: 'string', length: 150)]
    private string $doctorTitle = 'Chirurgien Dentiste';

    #[ORM\Column(type: 'string', length: 255)]
    private string $cabinetName = 'CABINET DENTAIRE TBIBTECH';

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $cabinetAddress = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $cabinetPhone = null;

    #[ORM\Column(type: 'text')]
    private string $prescription = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $observations = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $prescribedAt = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $now = new \DateTime();
        $this->prescribedAt = $now;
        $this->createdAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPatient(): ?Patient
    {
        return $this->patient;
    }

    public function setPatient(?Patient $patient): self
    {
        $this->patient = $patient;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getDoctorName(): string
    {
        return $this->doctorName;
    }

    public function setDoctorName(string $doctorName): self
    {
        $this->doctorName = $doctorName;

        return $this;
    }

    public function getDoctorTitle(): string
    {
        return $this->doctorTitle;
    }

    public function setDoctorTitle(string $doctorTitle): self
    {
        $this->doctorTitle = $doctorTitle;

        return $this;
    }

    public function getCabinetName(): string
    {
        return $this->cabinetName;
    }

    public function setCabinetName(string $cabinetName): self
    {
        $this->cabinetName = $cabinetName;

        return $this;
    }

    public function getCabinetAddress(): ?string
    {
        return $this->cabinetAddress;
    }

    public function setCabinetAddress(?string $cabinetAddress): self
    {
        $this->cabinetAddress = $cabinetAddress;

        return $this;
    }

    public function getCabinetPhone(): ?string
    {
        return $this->cabinetPhone;
    }

    public function setCabinetPhone(?string $cabinetPhone): self
    {
        $this->cabinetPhone = $cabinetPhone;

        return $this;
    }

    public function getPrescription(): string
    {
        return $this->prescription;
    }

    public function setPrescription(string $prescription): self
    {
        $this->prescription = $prescription;

        return $this;
    }

    public function getObservations(): ?string
    {
        return $this->observations;
    }

    public function setObservations(?string $observations): self
    {
        $this->observations = $observations;

        return $this;
    }

    public function getPrescribedAt(): ?\DateTimeInterface
    {
        return $this->prescribedAt;
    }

    public function setPrescribedAt(?\DateTimeInterface $prescribedAt): self
    {
        $this->prescribedAt = $prescribedAt;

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

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
