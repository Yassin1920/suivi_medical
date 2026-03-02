<?php

namespace App\Controller;

use App\Entity\RendezVous;
use App\Entity\User;
use App\Repository\RendezVousRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/secretaire/planning', name: 'app_secretaire_planning_')]
#[IsGranted('ROLE_SECRETAIRE')]
class SecretairePlanningController extends AbstractController
{
    /**
     * Weekly planning view (Monday to Friday, 8h-14h)
     */
    #[Route('', name: 'week')]
    public function weekPlanning(
        RendezVousRepository $rendezVousRepo,
        Request $request
    ): Response {
        $planningConfig = $this->getSecretairePlanningConfig();

        // Get the week parameter or use current week
        $weekStart = $request->query->get('week');
        
        if ($weekStart) {
            $startDate = new \DateTime($weekStart);
        } else {
            // Get current week's Monday
            $startDate = new \DateTime();
            $dayOfWeek = (int)$startDate->format('N'); // 1 = Monday
            $startDate->modify('-' . ($dayOfWeek - 1) . ' days');
        }
        
        $startDate->setTime(0, 0, 0);
        
        // Calculate week days (Monday to Friday)
        $weekDays = [];
        $dayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
        
        for ($i = 0; $i < 5; $i++) {
            $day = clone $startDate;
            $day->modify("+{$i} days");
            $weekDays[] = [
                'date' => $day,
                'name' => $dayNames[$i],
                'shortName' => substr($dayNames[$i], 0, 3),
                'dayNumber' => (int)$day->format('d'),
                'month' => $day->format('m'),
            ];
        }
        
        // Get appointments for the week based on connected secretary role schedule
        $appointments = $rendezVousRepo->findByWeekInTimeRange(
            $startDate,
            $planningConfig['startMinutes'],
            $planningConfig['endMinutes']
        );

        $appointments = array_values(array_filter(
            $appointments,
            function (RendezVous $appointment) use ($planningConfig): bool {
                $minutes = ((int) $appointment->getDateHeure()->format('H')) * 60
                    + (int) $appointment->getDateHeure()->format('i');

                return $minutes >= $planningConfig['startMinutes']
                    && $minutes < $planningConfig['endMinutes'];
            }
        ));
        
        // Organize appointments by day and time slot
        $appointmentsBySlot = [];
        foreach ($appointments as $appointment) {
            $dayIndex = (int)$appointment->getDateHeure()->format('N') - 1; // 0-4 for Mon-Fri
            if ($dayIndex < 0 || $dayIndex > 4) {
                continue;
            }
            $timeKey = $appointment->getDateHeure()->format('H:i');
            $appointmentsBySlot[$dayIndex][$timeKey] = $appointment;
        }
        
        // Generate time slots using role schedule (30-minute intervals)
        $timeSlots = $this->generateTimeSlots(
            $planningConfig['startMinutes'],
            $planningConfig['endMinutes']
        );
        
        // Calculate statistics
        $totalSlots = 5 * count($timeSlots); // 5 days * 13 time slots
        $occupiedSlots = count($appointments);
        $freeSlots = $totalSlots - $occupiedSlots;
        
        // Count by status
        $confirmedCount = 0;
        $pendingCount = 0;
        foreach ($appointments as $appointment) {
            if ($appointment->getStatus() === RendezVous::STATUS_CONFIRMED) {
                $confirmedCount++;
            } elseif ($appointment->getStatus() === RendezVous::STATUS_PENDING) {
                $pendingCount++;
            }
        }
        
        // Calculate previous and next week
        $prevWeek = clone $startDate;
        $prevWeek->modify('-7 days');
        
        $nextWeek = clone $startDate;
        $nextWeek->modify('+7 days');
        
        // Format week range for display
        $endOfWeek = clone $startDate;
        $endOfWeek->modify('+4 days');
        
        if ($startDate->format('m') === $endOfWeek->format('m')) {
            $weekRange = sprintf('%d - %d %s %d', 
                (int)$startDate->format('d'), 
                (int)$endOfWeek->format('d'),
                $this->getMonthName((int)$endOfWeek->format('m')),
                (int)$endOfWeek->format('Y')
            );
        } else {
            $weekRange = sprintf('%d %s - %d %s %d', 
                (int)$startDate->format('d'),
                $this->getMonthName((int)$startDate->format('m')),
                (int)$endOfWeek->format('d'),
                $this->getMonthName((int)$endOfWeek->format('m')),
                (int)$endOfWeek->format('Y')
            );
        }
        
        // Check if viewing current week
        $currentWeekStart = new \DateTime();
        $currentDayOfWeek = (int)$currentWeekStart->format('N');
        $currentWeekStart->modify('-' . ($currentDayOfWeek - 1) . ' days');
        $currentWeekStart->setTime(0, 0, 0);
        $isCurrentWeek = $startDate->format('Y-m-d') === $currentWeekStart->format('Y-m-d');
        
        return $this->render('secretaire/planning_week.html.twig', [
            'weekDays' => $weekDays,
            'timeSlots' => $timeSlots,
            'appointmentsBySlot' => $appointmentsBySlot,
            'startDate' => $startDate,
            'prevWeek' => $prevWeek,
            'nextWeek' => $nextWeek,
            'weekRange' => $weekRange,
            'isCurrentWeek' => $isCurrentWeek,
            'stats' => [
                'totalSlots' => $totalSlots,
                'occupiedSlots' => $occupiedSlots,
                'freeSlots' => $freeSlots,
                'confirmedCount' => $confirmedCount,
                'pendingCount' => $pendingCount,
            ],
            'statusConstants' => [
                'pending' => RendezVous::STATUS_PENDING,
                'confirmed' => RendezVous::STATUS_CONFIRMED,
                'completed' => RendezVous::STATUS_COMPLETED,
                'cancelled' => RendezVous::STATUS_CANCELLED,
            ],
            'planningConfig' => $planningConfig,
            'user' => $this->getUser(),
        ]);
    }

    /**
     * Determine planning hours based on connected secretary role.
     */
    private function getSecretairePlanningConfig(): array
    {
        $user = $this->getUser();
        $roles = $user instanceof User ? $user->getRoles() : [];

        if (in_array('ROLE_SECRETAIRE_MATIN', $roles, true)) {
            return [
                'role' => 'ROLE_SECRETAIRE_MATIN',
                'label' => 'Secrétaire Matin',
                'hours' => '08:00 - 13:30',
                'startMinutes' => 8 * 60,
                'endMinutes' => 13 * 60 + 30,
            ];
        }

        if (in_array('ROLE_SECRETAIRE_NUIT', $roles, true)) {
            return [
                'role' => 'ROLE_SECRETAIRE_NUIT',
                'label' => 'Secrétaire Nuit',
                'hours' => '14:00 - 20:00',
                'startMinutes' => 14 * 60,
                'endMinutes' => 20 * 60,
            ];
        }

        if (in_array('ROLE_SECRETAIRE_TEMPSPLEIN', $roles, true)) {
            return [
                'role' => 'ROLE_SECRETAIRE_TEMPSPLEIN',
                'label' => 'Secrétaire Temps Plein',
                'hours' => '08:00 - 17:00',
                'startMinutes' => 8 * 60,
                'endMinutes' => 17 * 60,
            ];
        }

        return [
            'role' => 'ROLE_SECRETAIRE',
            'label' => 'Secrétaire',
            'hours' => '08:00 - 14:00',
            'startMinutes' => 8 * 60,
            'endMinutes' => 14 * 60,
        ];
    }

    /**
     * @return string[]
     */
    private function generateTimeSlots(int $startMinutes, int $endMinutes): array
    {
        $slots = [];

        for ($minute = $startMinutes; $minute < $endMinutes; $minute += 30) {
            $hours = intdiv($minute, 60);
            $mins = $minute % 60;
            $slots[] = sprintf('%02d:%02d', $hours, $mins);
        }

        return $slots;
    }
    
    /**
     * Get month name in French
     */
    private function getMonthName(int $month): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        return $months[$month] ?? '';
    }
}
