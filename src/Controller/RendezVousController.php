<?php

namespace App\Controller;

use App\Dto\PublicRendezVousRequest;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Form\PublicRendezVousType;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class RendezVousController extends AbstractController
{
    #[Route('/rendez-vous', name: 'rendez_vous', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager, RendezVousRepository $rendezVousRepository): Response
    {
        $formData = new PublicRendezVousRequest();
        $form = $this->createForm(PublicRendezVousType::class, $formData);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fullName = trim((string) $formData->getFullName());
            $phone = trim((string) $formData->getPhone());
            $email = trim((string) ($formData->getEmail() ?? ''));
            $birthDate = $formData->getBirthDate();
            $sexe = strtolower((string) $formData->getSexe());
            $serviceType = (string) $formData->getServiceType();
            $appointmentDate = $formData->getAppointmentDate();
            $shift = (string) $formData->getShift();
            $message = trim((string) ($formData->getMessage() ?? ''));

            if (!$appointmentDate instanceof \DateTimeInterface) {
                $this->addFlash('danger', 'Date du rendez-vous invalide.');

                return $this->render('rendez_vous/index.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $requestedDate = (new \DateTime($appointmentDate->format('Y-m-d')))->setTime(0, 0, 0);

            // Determine time based on shift
            $appointmentTime = ($shift === RendezVous::SHIFT_MORNING) ? '08:00' : '14:00';
            $dateHeure = \DateTime::createFromFormat('Y-m-d H:i', $appointmentDate->format('Y-m-d') . ' ' . $appointmentTime);
            if (!$dateHeure) {
                $this->addFlash('danger', 'Date/heure du rendez-vous invalide.');

                return $this->render('rendez_vous/index.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $actor = $this->resolveActor($entityManager);
            $medecin = $this->resolveMedecin($entityManager, $actor);

            if (!$actor || !$medecin) {
                $this->addFlash('danger', 'Impossible de créer le rendez-vous pour le moment. Merci de contacter l\'administration.');

                return $this->render('rendez_vous/index.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $patient = $entityManager->getRepository(Patient::class)->findOneBy(['telephone' => $phone]);
            if (!$patient instanceof Patient) {
                [$prenom, $nom] = $this->splitFullName($fullName);

                $patient = new Patient();
                $patient->setPrenom($prenom);
                $patient->setNom($nom);
                $patient->setTelephone($phone);
                $patient->setEmail($email !== '' ? $email : null);
                $patient->setDateNaissancenale($birthDate);
                $patient->setSexe($sexe);
                $patient->setCreatedBy($actor);

                $entityManager->persist($patient);
            } else {
                if ($birthDate instanceof \DateTimeInterface) {
                    $patient->setDateNaissancenale($birthDate);
                }
                $patient->setSexe($sexe);
            }

            $rendezVous = new RendezVous();
            $queueNumber = $rendezVousRepository->countByRequestedDateAndShift($requestedDate, $shift) + 1;

            $rendezVous
                ->setPatient($patient)
                ->setMedecin($medecin)
                ->setCreatedBy($actor)
                ->setDateHeure($dateHeure)
                ->setDuree(30)
                ->setStatus(RendezVous::STATUS_PENDING)
                ->setShift($shift)
                ->setMotif($this->serviceLabel($serviceType))
                ->setNotes($message !== '' ? $message : null)
                ->setFullName($fullName)
                ->setContactPhone($phone)
                ->setContactEmail($email !== '' ? $email : null)
                ->setServiceType($this->serviceLabel($serviceType))
                ->setRequestedDate($requestedDate)
                ->setQueueNumber($queueNumber)
                ->setFormMessage($message !== '' ? $message : null)
                ->setSource('public_form');

            $entityManager->persist($rendezVous);
            $entityManager->flush();

            $this->addFlash('success', sprintf('Votre demande de rendez-vous a été envoyée. Nous vous contacterons pour confirmation. Numéro de file : %d.', $queueNumber));

            return $this->redirectToRoute('rendez_vous');
        }

        return $this->render('rendez_vous/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function splitFullName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        if (count($parts) <= 1) {
            return [$parts[0] ?? $fullName, '-'];
        }

        $nom = array_pop($parts);
        $prenom = implode(' ', $parts);

        return [$prenom, $nom];
    }

    private function resolveActor(EntityManagerInterface $entityManager): ?User
    {
        $current = $this->getUser();
        if ($current instanceof User) {
            return $current;
        }

        $users = $entityManager->getRepository(User::class)->findAll();

        foreach ($users as $user) {
            if ($user instanceof User && $this->hasSecretaireAccess($user->getRoles())) {
                return $user;
            }
        }

        foreach ($users as $user) {
            if ($user instanceof User && in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                return $user;
            }
        }

        foreach ($users as $user) {
            if ($user instanceof User && in_array('ROLE_MEDECIN', $user->getRoles(), true)) {
                return $user;
            }
        }

        return null;
    }

    private function resolveMedecin(EntityManagerInterface $entityManager, ?User $fallback = null): ?User
    {
        $users = $entityManager->getRepository(User::class)->findAll();

        foreach ($users as $user) {
            if ($user instanceof User && in_array('ROLE_MEDECIN', $user->getRoles(), true)) {
                return $user;
            }
        }

        // Fallback: use the actor/current user if no medecin account exists yet
        if ($fallback instanceof User) {
            return $fallback;
        }

        return $users[0] ?? null;
    }

    private function serviceLabel(string $value): string
    {
        return match ($value) {
            'consultation' => 'Consultation',
            'detartrage' => 'Détartrage',
            'urgence' => 'Urgence',
            'caries' => 'Traitement des Caries',
            'extraction' => 'Extraction',
            'implant' => 'Implant Dentaire',
            'blanchiment' => 'Blanchiment',
            'preventifs' => 'Soins Préventifs',
            default => 'Consultation',
        };
    }

    /**
     * @param string[] $roles
     */
    private function hasSecretaireAccess(array $roles): bool
    {
        return in_array('ROLE_SECRETAIRE', $roles, true)
            || in_array('ROLE_SECRETAIRE_MATIN', $roles, true)
            || in_array('ROLE_SECRETAIRE_NUIT', $roles, true)
            || in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true);
    }
}
