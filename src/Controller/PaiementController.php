<?php

namespace App\Controller;

use App\Entity\Payment;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Repository\PaymentRepository;
use App\Repository\RendezVousRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/secretaire/payments', name: 'app_paiement_')]
class PaiementController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, PaymentRepository $paymentRepository): Response
    {
        $this->denyUnlessSecretaireOrAdmin();

        $search = trim((string) $request->query->get('search', ''));
        $planningConfig = $this->getSecretairePlanningConfig();
        [$startDateTime, $endDateTime] = $this->buildTodayDateRange(
            $planningConfig['start_time'],
            $planningConfig['end_time']
        );

        $payments = $paymentRepository->findByDateRangeAndPatientSearch($startDateTime, $endDateTime, $search);
        $total = $paymentRepository->sumByDateRangeAndPatientSearch($startDateTime, $endDateTime, $search);

        return $this->render('paiement/index.html.twig', [
            'payments' => $payments,
            'total' => $total,
            'search' => $search,
            'planningConfig' => $planningConfig,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        RendezVousRepository $rendezVousRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyUnlessSecretaireOrAdmin();

        $appointmentSearch = trim((string) $request->query->get('search', ''));
        $planningConfig = $this->getSecretairePlanningConfig();

        $rendezVousId = (int) ($request->request->get('rendez_vous_id') ?? $request->query->get('rendezVous', 0));
        $selectedRendezVous = $rendezVousId > 0 ? $rendezVousRepository->find($rendezVousId) : null;

        if ($selectedRendezVous instanceof RendezVous && ($selectedRendezVous->isPaid() || $selectedRendezVous->getPayment() !== null)) {
            $this->addFlash('danger', 'Ce rendez-vous est déjà payé.');

            return $this->redirectToRoute('app_secretaire_appointments');
        }

        if ($request->isMethod('POST')) {
            $csrfToken = (string) $request->request->get('_token');
            if (!$this->isCsrfTokenValid('encaisser_payment', $csrfToken)) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_paiement_new', ['rendezVous' => $rendezVousId > 0 ? $rendezVousId : null]);
            }

            if (!$selectedRendezVous instanceof RendezVous) {
                $this->addFlash('danger', 'Veuillez sélectionner un rendez-vous valide.');

                return $this->redirectToRoute('app_paiement_new');
            }

            $rawMontant = str_replace(',', '.', (string) $request->request->get('montant', '0'));
            $montant = (float) $rawMontant;
            $mode = Payment::MODE_ESPECES;

            if ($montant <= 0) {
                $this->addFlash('danger', 'Le montant doit être supérieur à 0.');

                return $this->redirectToRoute('app_paiement_new', ['rendezVous' => $selectedRendezVous->getId()]);
            }

            $encaisseur = $this->getUser();
            if (!$encaisseur instanceof User) {
                throw $this->createAccessDeniedException('Utilisateur invalide.');
            }

            try {
                $payment = new Payment();
                $payment
                    ->setRendezVous($selectedRendezVous)
                    ->setMontant(number_format($montant, 2, '.', ''))
                    ->setMode($mode)
                    ->setEncaissePar($encaisseur)
                    ->setCreatedAt(new \DateTime());

                $selectedRendezVous
                    ->setIsPaid(true)
                    ->setPaidAt(new \DateTime());

                $entityManager->persist($payment);
                $entityManager->flush();

                $this->addFlash('success', 'Paiement enregistré avec succès.');

                return $this->redirectToRoute('app_paiement_index');
            } catch (UniqueConstraintViolationException) {
                $this->addFlash('danger', 'Ce rendez-vous a déjà un paiement.');

                return $this->redirectToRoute('app_paiement_index');
            }
        }

        $unpaidAppointments = $rendezVousRepository->findUnpaidAppointmentsForDateInTimeRange(
            new \DateTime(),
            $planningConfig['start_time'],
            $planningConfig['end_time'],
            $appointmentSearch,
            100
        );

        if (
            !$selectedRendezVous instanceof RendezVous
            && $appointmentSearch !== ''
            && count($unpaidAppointments) === 1
        ) {
            $selectedRendezVous = $unpaidAppointments[0];
        }

        $searchedNoResult = $appointmentSearch !== '' && count($unpaidAppointments) === 0;

        return $this->render('paiement/new.html.twig', [
            'selectedRendezVous' => $selectedRendezVous,
            'unpaidAppointments' => $unpaidAppointments,
            'appointmentSearch' => $appointmentSearch,
            'searchedNoResult' => $searchedNoResult,
            'planningConfig' => $planningConfig,
            'user' => $this->getUser(),
            'date' => new \DateTime(),
        ]);
    }

    /**
     * @return array{0:\DateTimeInterface,1:\DateTimeInterface}
     */
    private function buildTodayDateRange(string $startTime, string $endTime): array
    {
        $today = new \DateTime('today');
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));

        $start = (clone $today)->setTime($startHour, $startMinute, 0);
        $end = (clone $today)->setTime($endHour, $endMinute, 59);

        return [$start, $end];
    }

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

        if (in_array('ROLE_ADMIN', $roles, true)) {
            return [
                'label' => 'Administration',
                'hours' => '00:00 - 23:59',
                'start_time' => '00:00',
                'end_time' => '23:59',
            ];
        }

        return [
            'label' => 'Secrétaire',
            'hours' => '08:00 - 14:00',
            'start_time' => '08:00',
            'end_time' => '14:00',
        ];
    }

    private function denyUnlessSecretaireOrAdmin(): void
    {
        $hasAccess = $this->isGranted('ROLE_ADMIN')
            || $this->isGranted('ROLE_SECRETAIRE')
            || $this->isGranted('ROLE_SECRETAIRE_MATIN')
            || $this->isGranted('ROLE_SECRETAIRE_NUIT')
            || $this->isGranted('ROLE_SECRETAIRE_TEMPSPLEIN');

        if (!$hasAccess) {
            throw $this->createAccessDeniedException('Accès réservé au secrétariat et à l\'administration.');
        }
    }
}
