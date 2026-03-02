<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Patient;
use App\Repository\PaymentRepository;
use App\Repository\RendezVousRepository;
use App\Repository\PatientRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur pour le tableau de bord administrateur.
 */
#[Route('/admin', name: 'app_admin_')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/profile/avatar', name: 'profile_avatar_upload', methods: ['POST'])]
    public function uploadProfileAvatar(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur invalide.');
        }

        $csrfToken = (string) $request->request->get('_token');
        if (!$this->isCsrfTokenValid('admin_profile_avatar', $csrfToken)) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_admin_dashboard');
        }

        $avatarFile = $request->files->get('avatar');
        if (!$avatarFile instanceof UploadedFile) {
            $this->addFlash('danger', 'Veuillez sélectionner une image.');

            return $this->redirectToRoute('app_admin_dashboard');
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($avatarFile->getMimeType(), $allowedMimeTypes, true)) {
            $this->addFlash('danger', 'Format non supporté. Utilisez JPG, PNG ou WEBP.');

            return $this->redirectToRoute('app_admin_dashboard');
        }

        if (($avatarFile->getSize() ?? 0) > 3 * 1024 * 1024) {
            $this->addFlash('danger', 'L\'image dépasse 3 Mo.');

            return $this->redirectToRoute('app_admin_dashboard');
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
        $fileName = sprintf('admin_%d_%s.%s', $user->getId() ?? 0, bin2hex(random_bytes(6)), $extension);
        $avatarFile->move($uploadDir, $fileName);

        $user->setAvatar('/uploads/avatars/' . $fileName);
        $em->flush();

        $this->addFlash('success', 'Photo professionnelle mise à jour avec succès.');

        return $this->redirectToRoute('app_admin_dashboard');
    }

    /**
     * Tableau de bord administrateur.
     */
    #[Route('/dashboard', name: 'dashboard')]
    public function index(
        UserRepository $userRepository,
        RendezVousRepository $rendezVousRepository,
        PaymentRepository $paymentRepository,
        PatientRepository $patientRepository
    ): Response
    {
        // Récupérer l'utilisateur connecté
        $user = $this->getUser();

        $todayAppointments = 0;

        if ($user instanceof User && in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $todayAppointments = $rendezVousRepository->countTodayAppointments();
        }

        // Statistiques dynamiques depuis la base
        $totalPatients = $patientRepository->count([]);
        $totalSecretaires = $userRepository->countAllSecretaires();

        $todayRevenue = $paymentRepository->sumTodayPayments();
        $currentYear = (int) (new \DateTime())->format('Y');
        $monthlyRevenue = $paymentRepository->sumPaymentsForMonth($currentYear, (int) (new \DateTime())->format('n'));
        $topServices = $rendezVousRepository->findTopServicesForCurrentMonth(5);
        $servicesMonthTotal = $rendezVousRepository->countServicesForCurrentMonth();
        $servicesMonthLabel = (new \DateTime())->format('m/Y');

        return $this->render('admin/dashboard.html.twig', [
            'user' => $user,
            'stats' => [
                'totalPatients' => $totalPatients,
                'todayAppointments' => $todayAppointments,
                'todayRevenue' => $todayRevenue,
                'monthlyRevenue' => $monthlyRevenue,
                'totalSecretaires' => $totalSecretaires,
            ],
            'topServices' => $topServices,
            'servicesMonthTotal' => $servicesMonthTotal,
            'servicesMonthLabel' => $servicesMonthLabel,
        ]);
    }

    #[Route('/secretaires', name: 'secretaires')]
    public function secretaires(UserRepository $userRepository, Request $request): Response
    {
        $secretaires = $userRepository->findSecretairesForDashboard(3);
        $paidMonthsBySecretary = $request->getSession()->get('admin_secretary_paid_months', []);

        $secretairesTable = array_map(function (User $secretaire): array {
            return [
                'entity' => $secretaire,
                'prenom' => $secretaire->getPrenom() ?: '-',
                'nom' => $secretaire->getNom() ?: '-',
                'age' => $secretaire->getAge() !== null ? $secretaire->getAge() . ' ans' : '-',
                'salaire' => 700,
                'tempsTravail' => $this->getSecretaireWorkLabel($secretaire),
            ];
        }, $secretaires);

        return $this->render('admin/secretaires.html.twig', [
            'secretairesTable' => $secretairesTable,
            'salaryMonthLabel' => (new \DateTime())->format('m/Y'),
            'paidMonthsBySecretary' => $paidMonthsBySecretary,
        ]);
    }

    #[Route('/secretaires/{id}/pay', name: 'secretaires_pay', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function paySecretaireMonth(User $managedUser, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('pay_secretaire_' . $managedUser->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_admin_secretaires');
        }

        $monthInput = (string) $request->request->get('paid_month', '');
        if (!preg_match('/^\\d{4}-\\d{2}$/', $monthInput)) {
            $this->addFlash('danger', 'Veuillez sélectionner un mois valide.');

            return $this->redirectToRoute('app_admin_secretaires');
        }

        $monthLabel = \DateTime::createFromFormat('Y-m', $monthInput)?->format('m/Y') ?? $monthInput;

        $session = $request->getSession();
        $paidMonths = $session->get('admin_secretary_paid_months', []);
        $userId = $managedUser->getId() ?? 0;

        if (!isset($paidMonths[$userId]) || !is_array($paidMonths[$userId])) {
            $paidMonths[$userId] = [];
        }

        $paidMonths[$userId][$monthInput] = [
            'paidAt' => (new \DateTime())->format('Y-m-d H:i:s'),
        ];

        $session->set('admin_secretary_paid_months', $paidMonths);

        $this->addFlash('success', sprintf('Paiement enregistré pour %s %s (%s).', $managedUser->getPrenom() ?: '', $managedUser->getNom() ?: '', $monthLabel));

        return $this->redirectToRoute('app_admin_secretaires');
    }

    #[Route('/secretaires/{id}/schedule', name: 'secretaires_schedule_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateSecretaireSchedule(User $managedUser, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('update_secretaire_schedule_' . $managedUser->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');

            return $this->redirectToRoute('app_admin_secretaires');
        }

        $allowedSchedules = [
            'ROLE_SECRETAIRE' => 'Standard (08:00 - 14:00)',
            'ROLE_SECRETAIRE_MATIN' => 'Matin (08:00 - 13:30)',
            'ROLE_SECRETAIRE_NUIT' => 'Nuit (14:00 - 20:00)',
            'ROLE_SECRETAIRE_TEMPSPLEIN' => 'Temps plein (08:00 - 17:00)',
        ];

        $selectedRole = (string) $request->request->get('schedule_role', '');
        if (!array_key_exists($selectedRole, $allowedSchedules)) {
            $this->addFlash('danger', 'Planning sélectionné invalide.');

            return $this->redirectToRoute('app_admin_secretaires');
        }

        $managedUser->setRoles([$selectedRole]);
        $em->flush();

        $this->addFlash(
            'success',
            sprintf(
                'Planning mis à jour pour %s %s : %s.',
                $managedUser->getPrenom() ?: '',
                $managedUser->getNom() ?: '',
                $allowedSchedules[$selectedRole]
            )
        );

        return $this->redirectToRoute('app_admin_secretaires');
    }

    private function getSecretaireWorkLabel(User $user): string
    {
        $roles = $user->getRoles();

        if (in_array('ROLE_SECRETAIRE_MATIN', $roles, true)) {
            return 'Matin (08:00 - 13:30)';
        }

        if (in_array('ROLE_SECRETAIRE_NUIT', $roles, true)) {
            return 'Nuit (14:00 - 20:00)';
        }

        if (in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true)) {
            return 'Temps plein (08:00 - 17:00)';
        }

        return 'Standard (08:00 - 14:00)';
    }

    /**
     * Liste de tous les comptes utilisateurs.
     */
    #[Route('/accounts', name: 'accounts')]
    public function accounts(UserRepository $userRepository): Response
    {
        $users = $userRepository->findBy([], ['id' => 'DESC']);

        return $this->render('admin/accounts.html.twig', [
            'users' => $users,
            'currentUser' => $this->getUser(),
        ]);
    }

    #[Route('/patients', name: 'patients')]
    public function patients(Request $request, PatientRepository $patientRepository): Response
    {
        $search = trim((string) $request->query->get('search', ''));
        $typePatient = trim((string) $request->query->get('type_patient', ''));
        $sexe = trim((string) $request->query->get('sexe', ''));
        $sort = trim((string) $request->query->get('sort', 'desc'));

        $patients = $patientRepository->findForAdmin(
            $search !== '' ? $search : null,
            $typePatient !== '' ? $typePatient : null,
            $sexe !== '' ? $sexe : null,
            $sort
        );

        $today = new \DateTimeImmutable('today');
        $patientAges = [];
        foreach ($patients as $patient) {
            $birthDate = $patient->getDateNaissancenale();
            $patientAges[$patient->getId()] = $birthDate instanceof \DateTimeInterface
                ? $birthDate->diff($today)->y
                : null;
        }

        return $this->render('admin/patients.html.twig', [
            'patients' => $patients,
            'patientAges' => $patientAges,
            'filters' => [
                'search' => $search,
                'type_patient' => $typePatient,
                'sexe' => $sexe,
                'sort' => strtolower($sort) === 'asc' ? 'asc' : 'desc',
            ],
        ]);
    }

    #[Route('/patients/{id}', name: 'patient_show', requirements: ['id' => '\d+'])]
    public function showPatient(Patient $patient): Response
    {
        $today = new \DateTimeImmutable('today');
        $age = null;

        if ($patient->getDateNaissancenale() !== null) {
            $age = $patient->getDateNaissancenale()->diff($today)->y;
        }

        return $this->render('admin/patient_show.html.twig', [
            'patient' => $patient,
            'age' => $age,
        ]);
    }

    #[Route('/appointments', name: 'appointments')]
    public function appointments(Request $request, RendezVousRepository $rendezVousRepository): Response
    {
        $user = $this->getUser();
        $appointments = [];
        $selectedDateInput = (string) $request->query->get('date', (new \DateTime('today'))->format('Y-m-d'));
        $selectedDate = \DateTime::createFromFormat('Y-m-d', $selectedDateInput) ?: new \DateTime('today');

        if ($user instanceof User && in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $appointments = $rendezVousRepository->findConfirmedAppointmentsFromDate($selectedDate);
        }

        return $this->render('admin/appointments.html.twig', [
            'user' => $user,
            'appointments' => $appointments,
            'selectedDate' => $selectedDate,
        ]);
    }

    /**
     * Lecture d'un compte utilisateur.
     */
    #[Route('/accounts/{id}', name: 'account_show', requirements: ['id' => '\d+'])]
    public function showAccount(User $managedUser): Response
    {
        return $this->render('admin/account_show.html.twig', [
            'managedUser' => $managedUser,
        ]);
    }

    /**
     * Modification d'un compte utilisateur.
     */
    #[Route('/accounts/{id}/edit', name: 'account_edit', requirements: ['id' => '\d+'])]
    public function editAccount(Request $request, User $managedUser, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_user_' . $managedUser->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Token CSRF invalide.');
                return $this->redirectToRoute('app_admin_account_edit', ['id' => $managedUser->getId()]);
            }

            $managedUser->setEmail((string) $request->request->get('email', $managedUser->getEmail()));
            $managedUser->setNom($request->request->get('nom') ?: null);
            $managedUser->setPrenom($request->request->get('prenom') ?: null);
            $managedUser->setTelephone($request->request->get('telephone') ?: null);

            $roles = $request->request->all('roles');
            $managedUser->setRoles(is_array($roles) ? $roles : []);

            $managedUser->setIsVerified((bool) $request->request->get('is_verified', false));
            $managedUser->setIsActive((bool) $request->request->get('is_active', false));

            $em->flush();
            $this->addFlash('success', 'Compte utilisateur mis à jour avec succès.');

            return $this->redirectToRoute('app_admin_accounts');
        }

        return $this->render('admin/account_edit.html.twig', [
            'managedUser' => $managedUser,
            'roleChoices' => $this->getRoleChoices(),
        ]);
    }

    /**
     * Suppression d'un compte utilisateur.
     */
    #[Route('/accounts/{id}/delete', name: 'account_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteAccount(Request $request, User $managedUser, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_user_' . $managedUser->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_admin_accounts');
        }

        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $currentUser->getId() === $managedUser->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte administrateur.');
            return $this->redirectToRoute('app_admin_accounts');
        }

        $em->remove($managedUser);
        $em->flush();

        $this->addFlash('success', 'Compte utilisateur supprimé avec succès.');

        return $this->redirectToRoute('app_admin_accounts');
    }

    /**
     * @return array<string, string>
     */
    private function getRoleChoices(): array
    {
        return [
            'Administrateur' => 'ROLE_ADMIN',
            'Secrétaire Matin' => 'ROLE_SECRETAIRE_MATIN',
            'Secrétaire Nuit' => 'ROLE_SECRETAIRE_NUIT',
            'Secrétaire Temps Plein' => 'ROLE_SECRETAIRE_TEMPSPLEIN',
        ];
    }
}
