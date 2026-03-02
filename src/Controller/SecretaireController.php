<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Repository\ContactMessageRepository;
use App\Repository\PatientRepository;
use App\Repository\PaymentRepository;
use App\Repository\RendezVousRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

#[Route('/secretaire', name: 'app_secretaire_')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretaireController extends AbstractController
{
    #[Route('/profile/avatar', name: 'profile_avatar_upload', methods: ['POST'])]
    public function uploadProfileAvatar(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur invalide.');
        }

        $csrfToken = (string) $request->request->get('_token');
        if (!$this->isCsrfTokenValid('secretaire_profile_avatar', $csrfToken)) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_secretaire_dashboard');
        }

        $avatarFile = $request->files->get('avatar');
        if (!$avatarFile instanceof UploadedFile) {
            $this->addFlash('danger', 'Veuillez sélectionner une image.');

            return $this->redirectToRoute('app_secretaire_dashboard');
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($avatarFile->getMimeType(), $allowedMimeTypes, true)) {
            $this->addFlash('danger', 'Format non supporté. Utilisez JPG, PNG ou WEBP.');

            return $this->redirectToRoute('app_secretaire_dashboard');
        }

        if (($avatarFile->getSize() ?? 0) > 3 * 1024 * 1024) {
            $this->addFlash('danger', 'L\'image dépasse 3 Mo.');

            return $this->redirectToRoute('app_secretaire_dashboard');
        }

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/avatars';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $oldAvatar = $user->getAvatar();
        if (is_string($oldAvatar) && str_starts_with($oldAvatar, '/uploads/avatars/')) {
            $oldAvatarPath = $this->getParameter('kernel.project_dir') . '/public' . $oldAvatar;
            if (is_file($oldAvatarPath)) {
                @unlink($oldAvatarPath);
            }
        }

        $extension = $avatarFile->guessExtension() ?: 'jpg';
        $fileName = sprintf('secretaire_%d_%s.%s', $user->getId() ?? 0, bin2hex(random_bytes(6)), $extension);
        $avatarFile->move($uploadDir, $fileName);

        $user->setAvatar('/uploads/avatars/' . $fileName);
        $em->flush();

        $this->addFlash('success', 'Photo professionnelle mise à jour avec succès.');

        return $this->redirectToRoute('app_secretaire_dashboard');
    }

    /**
     * Dashboard secretary
     */
    #[Route('/dashboard', name: 'dashboard')]
    public function index(
        RendezVousRepository $rendezVousRepo,
        PatientRepository $patientRepo,
        PaymentRepository $paymentRepo,
        UserRepository $userRepo
    ): Response {
        $today = new \DateTime();
        $planningConfig = $this->getSecretairePlanningConfig();

        $startOfRange = (new \DateTime($today->format('Y-m-d')));
        [$startHour, $startMinute] = array_map('intval', explode(':', $planningConfig['start_time']));
        $startOfRange->setTime($startHour, $startMinute, 0);

        $endOfRange = (new \DateTime($today->format('Y-m-d')));
        [$endHour, $endMinute] = array_map('intval', explode(':', $planningConfig['end_time']));
        $endOfRange->setTime($endHour, $endMinute, 59);
        
        $todayAppointments = $rendezVousRepo->findByDateInTimeRange(
            $today,
            $planningConfig['start_time'],
            $planningConfig['end_time']
        );
        $todayAppointmentsCount = $rendezVousRepo->countByDateInTimeRange(
            $today,
            $planningConfig['start_time'],
            $planningConfig['end_time']
        );
        $todayPatients = $rendezVousRepo->countDistinctPatientsByDateInTimeRange(
            $today,
            $planningConfig['start_time'],
            $planningConfig['end_time']
        );
        $pendingAppointments = $rendezVousRepo->countPendingByDateInTimeRange(
            $today,
            $planningConfig['start_time'],
            $planningConfig['end_time']
        );
        $todayPayments = $paymentRepo->sumByDateRangeAndPatientSearch($startOfRange, $endOfRange, null);
        
        // Get doctors for the dropdown
        $doctors = $userRepo->findDoctors();

        return $this->render('secretaire/dashboard.html.twig', [
            'user' => $this->getUser(),
            'todayAppointments' => $todayAppointments,
            'todayAppointmentsCount' => $todayAppointmentsCount,
            'todayPatients' => $todayPatients,
            'todayPayments' => $todayPayments,
            'pendingAppointments' => $pendingAppointments,
            'doctors' => $doctors,
            'planningConfig' => $planningConfig,
            'date' => $today,
        ]);
    }

    /**
     * Planning configuration based on connected secretary role.
     */
    private function getSecretairePlanningConfig(): array
    {
        $user = $this->getUser();
        $roles = $user instanceof User ? $user->getRoles() : [];

        if (in_array('ROLE_SECRETAIRE_MATIN', $roles, true)) {
            return [
                'label' => 'Secrétaire Matin',
                'hours' => '08:00 - 13:30',
                'start_time' => '08:00',
                'end_time' => '13:30',
            ];
        }

        if (in_array('ROLE_SECRETAIRE_NUIT', $roles, true)) {
            return [
                'label' => 'Secrétaire Nuit',
                'hours' => '14:00 - 20:00',
                'start_time' => '14:00',
                'end_time' => '20:00',
            ];
        }

        if (in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true)) {
            return [
                'label' => 'Secrétaire Temps Plein',
                'hours' => '08:00 - 17:00',
                'start_time' => '08:00',
                'end_time' => '17:00',
            ];
        }

        return [
            'label' => 'Secrétaire',
            'hours' => '08:00 - 14:00',
            'start_time' => '08:00',
            'end_time' => '14:00',
        ];
    }

    // ==================== CONTACT MESSAGES ====================

    #[Route('/messages', name: 'messages')]
    public function messages(ContactMessageRepository $contactMessageRepo): Response
    {
        $todayStart = (new \DateTime('today'))->setTime(0, 0, 0);
        $todayEnd = (new \DateTime('today'))->setTime(23, 59, 59);

        $monthStart = (new \DateTime('first day of this month'))->setTime(0, 0, 0);
        $monthEnd = (new \DateTime('last day of this month'))->setTime(23, 59, 59);

        $messages = $contactMessageRepo->findLatest(100);
        $whatsAppPhones = [];

        foreach ($messages as $message) {
            $whatsAppPhones[$message->getId()] = $this->normalizePhoneForWhatsApp($message->getPhone());
        }

        return $this->render('secretaire/messages.html.twig', [
            'messages' => $messages,
            'statsUnread' => $contactMessageRepo->countUnread(),
            'statsToday' => $contactMessageRepo->countBetween($todayStart, $todayEnd),
            'statsMonth' => $contactMessageRepo->countBetween($monthStart, $monthEnd),
            'whatsAppPhones' => $whatsAppPhones,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    #[Route('/messages/{id}', name: 'message_show', methods: ['GET'])]
    public function messageShow(ContactMessage $contactMessage): Response
    {
        return $this->render('secretaire/message_show.html.twig', [
            'message' => $contactMessage,
            'whatsAppPhone' => $this->normalizePhoneForWhatsApp($contactMessage->getPhone()),
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    #[Route('/messages/{id}/mark-processed', name: 'message_mark_processed', methods: ['POST'])]
    public function markMessageProcessed(Request $request, ContactMessage $contactMessage, EntityManagerInterface $em): Response
    {
        $csrfToken = (string) $request->request->get('_token');
        if (!$this->isCsrfTokenValid('mark_processed_' . $contactMessage->getId(), $csrfToken)) {
            $this->addFlash('danger', 'Jeton CSRF invalide. Veuillez réessayer.');

            return $this->redirectToRoute('app_secretaire_message_show', ['id' => $contactMessage->getId()]);
        }

        if (!$contactMessage->isProcessed()) {
            $contactMessage->markAsProcessed();
            $em->flush();
            $this->addFlash('success', 'Message marqué comme traité avec succès');
        }

        return $this->redirectToRoute('app_secretaire_message_show', ['id' => $contactMessage->getId()]);
    }

    private function normalizePhoneForWhatsApp(string $phone): string
    {
        $cleaned = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($cleaned, '00216')) {
            return substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '216')) {
            return $cleaned;
        }

        return '216' . $cleaned;
    }

    // ==================== PATIENT MANAGEMENT ====================

    /**
     * List all patients
     */
    #[Route('/patients', name: 'patients')]
    public function patients(PatientRepository $patientRepo, Request $request): Response
    {
        $search = $request->query->get('search', '');
        
        if ($search) {
            $patients = $patientRepo->search($search);
        } else {
            $patients = $patientRepo->findAllOrdered();
        }

        return $this->render('secretaire/patients.html.twig', [
            'patients' => $patients,
            'search' => $search,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * Add new patient
     */
    #[Route('/patients/new', name: 'patient_new')]
    public function newPatient(Request $request, EntityManagerInterface $em): Response
    {
        $patient = new Patient();
        
        $form = $this->createFormBuilder($patient)
            ->add('nom', TextType::class, ['label' => 'Nom', 'attr' => ['class' => 'form-control']])
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'attr' => ['class' => 'form-control']])
            ->add('cin', TextType::class, ['label' => 'CIN', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('telephone', TextType::class, ['label' => 'Téléphone', 'attr' => ['class' => 'form-control']])
            ->add('email', TextType::class, ['label' => 'Email', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('sexe', ChoiceType::class, [
                'label' => 'Sexe',
                'choices' => ['Masculin' => 'M', 'Féminin' => 'F'],
                'attr' => ['class' => 'form-control']
            ])
            ->add('dateNaissancenale', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('typePatient', ChoiceType::class, [
                'label' => 'Type patient',
                'choices' => ['Assuré' => 'assure', 'Non-assuré' => 'non_assure'],
                'attr' => ['class' => 'form-control']
            ])
            ->add('assurance', TextType::class, ['label' => 'Assurance', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('notes', TextType::class, ['label' => 'Notes', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('save', SubmitType::class, ['label' => 'Ajouter le patient', 'attr' => ['class' => 'btn btn-primary mt-3']])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $patient->setCreatedBy($this->getUser());
            $em->persist($patient);
            $em->flush();

            $this->addFlash('success', 'Patient ajouté avec succès!');
            return $this->redirectToRoute('app_secretaire_patients');
        }

        return $this->render('secretaire/patient_form.html.twig', [
            'form' => $form->createView(),
            'patient' => $patient,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * Edit patient
     */
    #[Route('/patients/{id}/edit', name: 'patient_edit')]
    public function editPatient(Request $request, Patient $patient, EntityManagerInterface $em): Response
    {
        $form = $this->createFormBuilder($patient)
            ->add('nom', TextType::class, ['label' => 'Nom', 'attr' => ['class' => 'form-control']])
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'attr' => ['class' => 'form-control']])
            ->add('cin', TextType::class, ['label' => 'CIN', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('telephone', TextType::class, ['label' => 'Téléphone', 'attr' => ['class' => 'form-control']])
            ->add('email', TextType::class, ['label' => 'Email', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('adresse', TextType::class, ['label' => 'Adresse', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('sexe', ChoiceType::class, [
                'label' => 'Sexe',
                'choices' => ['Masculin' => 'M', 'Féminin' => 'F'],
                'attr' => ['class' => 'form-control']
            ])
            ->add('dateNaissancenale', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('typePatient', ChoiceType::class, [
                'label' => 'Type patient',
                'choices' => ['Assuré' => 'assure', 'Non-assuré' => 'non_assure'],
                'attr' => ['class' => 'form-control']
            ])
            ->add('assurance', TextType::class, ['label' => 'Assurance', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('notes', TextType::class, ['label' => 'Notes', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('save', SubmitType::class, ['label' => 'Mettre à jour', 'attr' => ['class' => 'btn btn-primary mt-3']])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Patient mis à jour avec succès!');
            return $this->redirectToRoute('app_secretaire_patients');
        }

        return $this->render('secretaire/patient_form.html.twig', [
            'form' => $form->createView(),
            'patient' => $patient,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * View patient details
     */
    #[Route('/patients/{id}', name: 'patient_view')]
    public function viewPatient(Patient $patient, PaymentRepository $paymentRepo): Response
    {
        $payments = $paymentRepo->findByPatient($patient->getId());

        return $this->render('secretaire/patient_view.html.twig', [
            'patient' => $patient,
            'payments' => $payments,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    // ==================== APPOINTMENT MANAGEMENT ====================

    /**
     * List all appointments
     */
    #[Route('/appointments', name: 'appointments')]
    public function appointments(RendezVousRepository $rendezVousRepo, Request $request): Response
    {
        $date = $request->query->get('date') ? new \DateTime($request->query->get('date')) : new \DateTime();
        $planningConfig = $this->getSecretairePlanningConfig();
        $user = $this->getUser();
        $roles = $user instanceof User ? $user->getRoles() : [];

        if (in_array('ROLE_SECRETAIRE_MATIN', $roles, true)) {
            $appointments = $rendezVousRepo->findByDateAndShift($date, RendezVous::SHIFT_MORNING);
        } elseif (in_array('ROLE_SECRETAIRE_NUIT', $roles, true)) {
            $appointments = $rendezVousRepo->findByDateAndShift($date, RendezVous::SHIFT_AFTERNOON);
        } else {
            $appointments = $rendezVousRepo->findByDateInTimeRange(
                $date,
                $planningConfig['start_time'],
                $planningConfig['end_time']
            );
        }

        return $this->render('secretaire/appointments.html.twig', [
            'appointments' => $appointments,
            'appointmentsCount' => count($appointments),
            'date' => $date,
            'planningConfig' => $planningConfig,
            'user' => $this->getUser(),
        ]);
    }

    /**
     * Confirm appointment
     */
    #[Route('/appointments/{id}/confirm', name: 'appointment_confirm')]
    public function confirmAppointment(RendezVous $appointment, EntityManagerInterface $em): Response
    {
        if ($appointment->getStatus() !== RendezVous::STATUS_CANCELLED) {
            $appointment->setStatus(RendezVous::STATUS_CONFIRMED);
            $em->flush();
            $this->addFlash('success', 'Rendez-vous confirmé avec succès!');
        }

        return $this->redirectToRoute('app_secretaire_appointments', [
            'date' => $appointment->getDateHeure()?->format('Y-m-d'),
        ]);
    }

    /**
     * Create new appointment
     */
    #[Route('/appointments/new', name: 'appointment_new')]
    public function newAppointment(Request $request, EntityManagerInterface $em, PatientRepository $patientRepo, UserRepository $userRepo, RendezVousRepository $rendezVousRepo): Response
    {
        $appointment = new RendezVous();
        
        $patients = $patientRepo->findAllOrdered();
        $doctors = $userRepo->findDoctors();
        
        $form = $this->createFormBuilder($appointment)
            ->add('patient', ChoiceType::class, [
                'label' => 'Patient',
                'choices' => array_combine(array_map(fn($p) => $p->getFullName(), $patients), $patients),
                'attr' => ['class' => 'form-control']
            ])
            ->add('medecin', ChoiceType::class, [
                'label' => 'Médecin',
                'choices' => array_combine(array_map(fn($d) => $d->getFullName(), $doctors), $doctors),
                'attr' => ['class' => 'form-control']
            ])
            ->add('dateHeure', DateType::class, [
                'label' => 'Date du rendez-vous',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('shift', ChoiceType::class, [
                'label' => 'Shift',
                'choices' => [
                    'Matin (08:00 – 13:30)' => RendezVous::SHIFT_MORNING,
                    'Après-midi (14:00 – 20:00)' => RendezVous::SHIFT_AFTERNOON,
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('duree', ChoiceType::class, [
                'label' => 'Durée (minutes)',
                'choices' => ['15 min' => 15, '30 min' => 30, '45 min' => 45, '60 min' => 60],
                'attr' => ['class' => 'form-control']
            ])
            ->add('motif', TextType::class, ['label' => 'Motif', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('notes', TextType::class, ['label' => 'Notes', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('save', SubmitType::class, ['label' => 'Créer le rendez-vous', 'attr' => ['class' => 'btn btn-primary mt-3']])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $shift = $appointment->getShift();
            $selectedDate = $appointment->getDateHeure();

            if (!$selectedDate instanceof \DateTimeInterface || !in_array($shift, [RendezVous::SHIFT_MORNING, RendezVous::SHIFT_AFTERNOON], true)) {
                $this->addFlash('danger', 'Veuillez sélectionner une date et un shift valides.');

                return $this->render('secretaire/appointment_form.html.twig', [
                    'form' => $form->createView(),
                    'appointment' => $appointment,
                    'user' => $this->getUser(),
                    'date' => new \DateTime(),
                ]);
            }

            $requestedDate = (new \DateTime($selectedDate->format('Y-m-d')))->setTime(0, 0, 0);
            $dateHeure = (new \DateTime($selectedDate->format('Y-m-d')))
                ->setTime($shift === RendezVous::SHIFT_MORNING ? 8 : 14, 0, 0);

            $queueNumber = $rendezVousRepo->countByRequestedDateAndShift($requestedDate, $shift) + 1;

            $appointment->setCreatedBy($this->getUser());
            $appointment->setStatus(RendezVous::STATUS_PENDING);
            $appointment->setRequestedDate($requestedDate);
            $appointment->setDateHeure($dateHeure);
            $appointment->setQueueNumber($queueNumber);
            $em->persist($appointment);
            $em->flush();

            $this->addFlash('success', sprintf('Rendez-vous créé avec succès! Numéro de file: %d', $queueNumber));
            return $this->redirectToRoute('app_secretaire_appointments');
        }

        return $this->render('secretaire/appointment_form.html.twig', [
            'form' => $form->createView(),
            'appointment' => $appointment,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * Edit appointment
     */
    #[Route('/appointments/{id}/edit', name: 'appointment_edit')]
    public function editAppointment(Request $request, RendezVous $appointment, EntityManagerInterface $em, PatientRepository $patientRepo, UserRepository $userRepo): Response
    {
        $patients = $patientRepo->findAllOrdered();
        $doctors = $userRepo->findDoctors();
        
        $form = $this->createFormBuilder($appointment)
            ->add('patient', ChoiceType::class, [
                'label' => 'Patient',
                'choices' => array_combine(array_map(fn($p) => $p->getFullName(), $patients), $patients),
                'attr' => ['class' => 'form-control']
            ])
            ->add('medecin', ChoiceType::class, [
                'label' => 'Médecin',
                'choices' => array_combine(array_map(fn($d) => $d->getFullName(), $doctors), $doctors),
                'attr' => ['class' => 'form-control']
            ])
            ->add('dateHeure', DateType::class, [
                'label' => 'Date du rendez-vous',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('shift', ChoiceType::class, [
                'label' => 'Shift',
                'choices' => [
                    'Matin (08:00 – 13:30)' => RendezVous::SHIFT_MORNING,
                    'Après-midi (14:00 – 20:00)' => RendezVous::SHIFT_AFTERNOON,
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('duree', ChoiceType::class, [
                'label' => 'Durée (minutes)',
                'choices' => ['15 min' => 15, '30 min' => 30, '45 min' => 45, '60 min' => 60],
                'attr' => ['class' => 'form-control']
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En attente' => RendezVous::STATUS_PENDING,
                    'Confirmé' => RendezVous::STATUS_CONFIRMED,
                    'Terminé' => RendezVous::STATUS_COMPLETED,
                    'Annulé' => RendezVous::STATUS_CANCELLED,
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('motif', TextType::class, ['label' => 'Motif', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('notes', TextType::class, ['label' => 'Notes', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('save', SubmitType::class, ['label' => 'Mettre à jour', 'attr' => ['class' => 'btn btn-primary mt-3']])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $shift = $appointment->getShift();
            $selectedDate = $appointment->getDateHeure();
            if ($selectedDate instanceof \DateTimeInterface && in_array($shift, [RendezVous::SHIFT_MORNING, RendezVous::SHIFT_AFTERNOON], true)) {
                $requestedDate = (new \DateTime($selectedDate->format('Y-m-d')))->setTime(0, 0, 0);
                $dateHeure = (new \DateTime($selectedDate->format('Y-m-d')))
                    ->setTime($shift === RendezVous::SHIFT_MORNING ? 8 : 14, 0, 0);

                $appointment->setRequestedDate($requestedDate);
                $appointment->setDateHeure($dateHeure);
            }

            $em->flush();
            $this->addFlash('success', 'Rendez-vous mis à jour avec succès!');
            return $this->redirectToRoute('app_secretaire_appointments');
        }

        return $this->render('secretaire/appointment_form.html.twig', [
            'form' => $form->createView(),
            'appointment' => $appointment,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * Cancel appointment
     */
    #[Route('/appointments/{id}/cancel', name: 'appointment_cancel')]
    public function cancelAppointment(RendezVous $appointment, EntityManagerInterface $em): Response
    {
        $appointment->setStatus(RendezVous::STATUS_CANCELLED);
        $em->flush();
        
        $this->addFlash('success', 'Rendez-vous annulé avec succès!');
        return $this->redirectToRoute('app_secretaire_appointments');
    }

}
