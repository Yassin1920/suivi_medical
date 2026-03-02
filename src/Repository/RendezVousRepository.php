<?php

namespace App\Repository;

use App\Entity\RendezVous;
use App\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository for RendezVous entity
 */
class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    /**
     * Find appointments for today
     */
    public function findTodayAppointments()
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return $this->createQueryBuilder('r')
            ->where('r.dateHeure >= :today')
            ->andWhere('r.dateHeure < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find appointments by date
     */
    public function findByDate(\DateTimeInterface $date)
    {
        $startOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('today');
        $endOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('tomorrow');

        return $this->createQueryBuilder('r')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure < :end')
            ->setParameter('start', $startOfDay)
            ->setParameter('end', $endOfDay)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find appointments by date and shift
     */
    public function findByDateAndShift(\DateTimeInterface $date, string $shift)
    {
        $startOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('today');
        $endOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('tomorrow');

        return $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->innerJoin('r.medecin', 'm')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure < :end')
            ->andWhere('r.shift = :shift')
            ->setParameter('start', $startOfDay)
            ->setParameter('end', $endOfDay)
            ->setParameter('shift', $shift)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find appointments by date restricted to a time range (inclusive).
     */
    public function findByDateInTimeRange(\DateTimeInterface $date, string $startTime, string $endTime): array
    {
        $startOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        $startOfRange->setTime($startHour, $startMinute, 0);

        $endOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $endOfRange->setTime($endHour, $endMinute, 59);

        return $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->innerJoin('r.medecin', 'm')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $startOfRange)
            ->setParameter('end', $endOfRange)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByDateInTimeRange(\DateTimeInterface $date, string $startTime, string $endTime): int
    {
        $startOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        $startOfRange->setTime($startHour, $startMinute, 0);

        $endOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $endOfRange->setTime($endHour, $endMinute, 59);

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $startOfRange)
            ->setParameter('end', $endOfRange)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countDistinctPatientsByDateInTimeRange(\DateTimeInterface $date, string $startTime, string $endTime): int
    {
        $startOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        $startOfRange->setTime($startHour, $startMinute, 0);

        $endOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $endOfRange->setTime($endHour, $endMinute, 59);

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(DISTINCT p.id)')
            ->innerJoin('r.patient', 'p')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $startOfRange)
            ->setParameter('end', $endOfRange)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countPendingByDateInTimeRange(\DateTimeInterface $date, string $startTime, string $endTime): int
    {
        $startOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        $startOfRange->setTime($startHour, $startMinute, 0);

        $endOfRange = (new \DateTime())->setTimestamp($date->getTimestamp());
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $endOfRange->setTime($endHour, $endMinute, 59);

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->andWhere('r.status = :status')
            ->setParameter('start', $startOfRange)
            ->setParameter('end', $endOfRange)
            ->setParameter('status', RendezVous::STATUS_PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find pending appointments
     */
    public function findPendingAppointments()
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :status')
            ->setParameter('status', RendezVous::STATUS_PENDING)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count today's appointments
     */
    public function countTodayAppointments(): int
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.dateHeure >= :today')
            ->andWhere('r.dateHeure < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count appointments for the same requested date and shift.
     */
    public function countByRequestedDateAndShift(\DateTimeInterface $date, string $shift): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.requestedDate = :requestedDate')
            ->andWhere('r.shift = :shift')
            ->setParameter('requestedDate', $date, Types::DATE_MUTABLE)
            ->setParameter('shift', $shift)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find appointments for a week (Monday to Friday, morning shift only: 8h-14h)
     */
    public function findByWeek(\DateTimeInterface $startDate)
    {
        // Get Monday of the week
        $startOfWeek = (new \DateTime())->setTimestamp($startDate->getTimestamp());
        $dayOfWeek = (int)$startOfWeek->format('N'); // 1 = Monday, 7 = Sunday
        $startOfWeek->modify('-' . ($dayOfWeek - 1) . ' days');
        $startOfWeek->setTime(0, 0, 0);

        // Get Friday of the week
        $endOfWeek = (new \DateTime())->setTimestamp($startOfWeek->getTimestamp());
        $endOfWeek->modify('+4 days'); // Friday
        $endOfWeek->setTime(23, 59, 59);

        return $this->createQueryBuilder('r')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->andWhere('r.shift = :shift')
            ->setParameter('start', $startOfWeek)
            ->setParameter('end', $endOfWeek)
            ->setParameter('shift', RendezVous::SHIFT_MORNING)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find appointments for a week filtered by time window (in minutes).
     * Example: 08:00 => 480, 13:30 => 810.
     */
    public function findByWeekInTimeRange(\DateTimeInterface $startDate, int $startMinutes, int $endMinutes): array
    {
        $startOfWeek = (new \DateTime())->setTimestamp($startDate->getTimestamp());
        $dayOfWeek = (int) $startOfWeek->format('N');
        $startOfWeek->modify('-' . ($dayOfWeek - 1) . ' days');
        $startOfWeek->setTime(0, 0, 0);

        $endOfWeek = (new \DateTime())->setTimestamp($startOfWeek->getTimestamp());
        $endOfWeek->modify('+4 days');
        $endOfWeek->setTime(23, 59, 59);

        return $this->createQueryBuilder('r')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $startOfWeek)
            ->setParameter('end', $endOfWeek)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find appointments for a specific day (morning shift only)
     */
    public function findByDay(\DateTimeInterface $date)
    {
        $startOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('today');
        $endOfDay = (new \DateTime())->setTimestamp($date->getTimestamp())->modify('tomorrow');

        return $this->createQueryBuilder('r')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure < :end')
            ->andWhere('r.shift = :shift')
            ->setParameter('start', $startOfDay)
            ->setParameter('end', $endOfDay)
            ->setParameter('shift', RendezVous::SHIFT_MORNING)
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find confirmed appointments for a specific doctor (admin acting as doctor).
     * Returns future/today appointments sorted by time ascending.
     */
    public function findConfirmedAppointmentsForDoctor(User $doctor): array
    {
        return $this->findConfirmedAppointmentsForDoctorFromDate($doctor, new \DateTime('today'));
    }

    public function findConfirmedAppointmentsForDoctorFromDate(User $doctor, \DateTimeInterface $fromDate): array
    {
        $startDate = (new \DateTime($fromDate->format('Y-m-d')))->setTime(0, 0, 0);

        return $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->innerJoin('r.createdBy', 'cb')
            ->where('r.medecin = :doctor')
            ->andWhere('r.status = :status')
            ->andWhere('r.dateHeure >= :startDate')
            ->andWhere('cb.roles LIKE :sec OR cb.roles LIKE :secMatin OR cb.roles LIKE :secNuit OR cb.roles LIKE :secTp')
            ->setParameter('doctor', $doctor)
            ->setParameter('status', RendezVous::STATUS_CONFIRMED)
            ->setParameter('startDate', $startDate)
            ->setParameter('sec', '%"ROLE_SECRETAIRE"%')
            ->setParameter('secMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('secNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('secTp', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all confirmed appointments from selected date (any doctor),
     * created/validated via secretariat accounts.
     */
    public function findConfirmedAppointmentsFromDate(\DateTimeInterface $fromDate): array
    {
        $startDate = (new \DateTime($fromDate->format('Y-m-d')))->setTime(0, 0, 0);

        return $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->innerJoin('r.createdBy', 'cb')
            ->where('r.status = :status')
            ->andWhere('r.dateHeure >= :startDate')
            ->andWhere('cb.roles LIKE :sec OR cb.roles LIKE :secMatin OR cb.roles LIKE :secNuit OR cb.roles LIKE :secTp')
            ->setParameter('status', RendezVous::STATUS_CONFIRMED)
            ->setParameter('startDate', $startDate)
            ->setParameter('sec', '%"ROLE_SECRETAIRE"%')
            ->setParameter('secMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('secNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('secTp', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->orderBy('r.dateHeure', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countConfirmedTodayForDoctor(User $doctor): int
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->innerJoin('r.createdBy', 'cb')
            ->where('r.medecin = :doctor')
            ->andWhere('r.status = :status')
            ->andWhere('r.dateHeure >= :today')
            ->andWhere('r.dateHeure < :tomorrow')
            ->andWhere('cb.roles LIKE :sec OR cb.roles LIKE :secMatin OR cb.roles LIKE :secNuit OR cb.roles LIKE :secTp')
            ->setParameter('doctor', $doctor)
            ->setParameter('status', RendezVous::STATUS_CONFIRMED)
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->setParameter('sec', '%"ROLE_SECRETAIRE"%')
            ->setParameter('secMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('secNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('secTp', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countConfirmedTodayFromSecretariat(): int
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->innerJoin('r.createdBy', 'cb')
            ->where('r.status = :status')
            ->andWhere('r.dateHeure >= :today')
            ->andWhere('r.dateHeure < :tomorrow')
            ->andWhere('cb.roles LIKE :sec OR cb.roles LIKE :secMatin OR cb.roles LIKE :secNuit OR cb.roles LIKE :secTp')
            ->setParameter('status', RendezVous::STATUS_CONFIRMED)
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->setParameter('sec', '%"ROLE_SECRETAIRE"%')
            ->setParameter('secMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('secNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('secTp', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return RendezVous[]
     */
    public function findUnpaidAppointments(int $limit = 100): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->where('r.isPaid = :isPaid')
            ->andWhere('r.status != :cancelled')
            ->setParameter('isPaid', false)
            ->setParameter('cancelled', RendezVous::STATUS_CANCELLED)
            ->orderBy('r.dateHeure', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return RendezVous[]
     */
    public function findUnpaidAppointmentsForDateInTimeRange(
        \DateTimeInterface $date,
        string $startTime,
        string $endTime,
        ?string $search = null,
        int $limit = 100
    ): array {
        $start = (new \DateTime($date->format('Y-m-d')));
        [$startHour, $startMinute] = array_map('intval', explode(':', $startTime));
        $start->setTime($startHour, $startMinute, 0);

        $end = (new \DateTime($date->format('Y-m-d')));
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $end->setTime($endHour, $endMinute, 59);

        $qb = $this->createQueryBuilder('r')
            ->innerJoin('r.patient', 'p')
            ->where('r.isPaid = :isPaid')
            ->andWhere('r.status != :cancelled')
            ->andWhere('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('isPaid', false)
            ->setParameter('cancelled', RendezVous::STATUS_CANCELLED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('r.dateHeure', 'ASC')
            ->setMaxResults($limit);

        $normalizedSearch = trim((string) $search);
        if ($normalizedSearch !== '') {
            $qb
                ->andWhere('LOWER(p.nom) LIKE :search OR LOWER(p.prenom) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($normalizedSearch) . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Top demanded services for the current month.
     *
     * @return array<int, array{service: string, count: int}>
     */
    public function findTopServicesForCurrentMonth(int $limit = 5): array
    {
        $monthStart = (new \DateTime('first day of this month'))->setTime(0, 0, 0);
        $nextMonthStart = (clone $monthStart)->modify('+1 month');

        $rows = $this->createQueryBuilder('r')
            ->select('r.serviceType AS service, COUNT(r.id) AS serviceCount')
            ->where('r.dateHeure >= :monthStart')
            ->andWhere('r.dateHeure < :nextMonthStart')
            ->andWhere('r.serviceType IS NOT NULL')
            ->andWhere('r.serviceType != :emptyService')
            ->setParameter('monthStart', $monthStart)
            ->setParameter('nextMonthStart', $nextMonthStart)
            ->setParameter('emptyService', '')
            ->groupBy('r.serviceType')
            ->orderBy('serviceCount', 'DESC')
            ->addOrderBy('r.serviceType', 'ASC')
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getArrayResult();

        return array_map(static function (array $row): array {
            return [
                'service' => (string) ($row['service'] ?? '-'),
                'count' => (int) ($row['serviceCount'] ?? 0),
            ];
        }, $rows);
    }

    public function countServicesForCurrentMonth(): int
    {
        $monthStart = (new \DateTime('first day of this month'))->setTime(0, 0, 0);
        $nextMonthStart = (clone $monthStart)->modify('+1 month');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.dateHeure >= :monthStart')
            ->andWhere('r.dateHeure < :nextMonthStart')
            ->andWhere('r.serviceType IS NOT NULL')
            ->andWhere('r.serviceType != :emptyService')
            ->setParameter('monthStart', $monthStart)
            ->setParameter('nextMonthStart', $nextMonthStart)
            ->setParameter('emptyService', '')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
