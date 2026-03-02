<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class PublicRendezVousRequest
{
    #[Assert\NotBlank(message: 'Le nom complet est obligatoire.', normalizer: 'trim')]
    #[Assert\Length(
        min: 3,
        max: 150,
        minMessage: 'Le nom complet doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le nom complet ne doit pas dépasser {{ limit }} caractères.'
    )]
    private ?string $fullName = null;

    #[Assert\NotBlank(message: 'Le téléphone est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^[2459][0-9]{7}$/',
        message: 'Le numéro doit contenir 8 chiffres et commencer par 2, 4, 5 ou 9.'
    )]
    private ?string $phone = null;

    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    private ?string $email = null;

    #[Assert\LessThan('today', message: 'La date de naissance doit être dans le passé.')]
    private ?\DateTimeInterface $birthDate = null;

    #[Assert\NotBlank(message: 'Le sexe est obligatoire.')]
    #[Assert\Choice(choices: ['Homme', 'Femme'], message: 'Veuillez sélectionner Homme ou Femme.')]
    private ?string $sexe = null;

    #[Assert\NotBlank(message: 'Le type de service est obligatoire.')]
    #[Assert\Choice(
        choices: ['consultation', 'detartrage', 'extraction', 'blanchiment', 'urgence'],
        message: 'Type de service invalide.'
    )]
    private ?string $serviceType = null;

    #[Assert\NotNull(message: 'La date du rendez-vous est obligatoire.')]
    #[Assert\GreaterThanOrEqual('today', message: 'La date du rendez-vous doit être aujourd’hui ou ultérieure.')]
    private ?\DateTimeInterface $appointmentDate = null;

    #[Assert\NotBlank(message: 'Le shift est obligatoire.')]
    #[Assert\Choice(choices: ['morning', 'afternoon'], message: 'Veuillez sélectionner MATIN ou SOIR.')]
    private ?string $shift = null;

    #[Assert\Length(max: 800, maxMessage: 'Le message ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $message = null;

    #[Assert\Callback]
    public function validateBusinessRules(ExecutionContextInterface $context): void
    {
        if ($this->birthDate instanceof \DateTimeInterface) {
            $age = $this->birthDate->diff(new \DateTimeImmutable('today'))->y;
            if ($age < 3) {
                $context->buildViolation('Le patient doit avoir au moins 3 ans.')
                    ->atPath('birthDate')
                    ->addViolation();
            }
        }

        if ($this->appointmentDate instanceof \DateTimeInterface) {
            if ((int) $this->appointmentDate->format('N') === 7) {
                $context->buildViolation('Le cabinet est fermé le dimanche. Merci de choisir un autre jour.')
                    ->atPath('appointmentDate')
                    ->addViolation();
            }

            $maxDate = new \DateTimeImmutable('today +30 days');
            $appointment = \DateTimeImmutable::createFromInterface($this->appointmentDate);
            if ($appointment > $maxDate) {
                $context->buildViolation('La date du rendez-vous ne peut pas dépasser 30 jours à l’avance.')
                    ->atPath('appointmentDate')
                    ->addViolation();
            }
        }
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function setFullName(?string $fullName): self
    {
        $this->fullName = $fullName;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getBirthDate(): ?\DateTimeInterface
    {
        return $this->birthDate;
    }

    public function setBirthDate(?\DateTimeInterface $birthDate): self
    {
        $this->birthDate = $birthDate;

        return $this;
    }

    public function getSexe(): ?string
    {
        return $this->sexe;
    }

    public function setSexe(?string $sexe): self
    {
        $this->sexe = $sexe;

        return $this;
    }

    public function getServiceType(): ?string
    {
        return $this->serviceType;
    }

    public function setServiceType(?string $serviceType): self
    {
        $this->serviceType = $serviceType;

        return $this;
    }

    public function getAppointmentDate(): ?\DateTimeInterface
    {
        return $this->appointmentDate;
    }

    public function setAppointmentDate(?\DateTimeInterface $appointmentDate): self
    {
        $this->appointmentDate = $appointmentDate;

        return $this;
    }

    public function getShift(): ?string
    {
        return $this->shift;
    }

    public function setShift(?string $shift): self
    {
        $this->shift = $shift;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): self
    {
        $this->message = $message;

        return $this;
    }
}
