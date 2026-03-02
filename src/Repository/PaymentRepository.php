<?php

namespace App\Repository;

use App\Entity\Payment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository for Payment entity
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Find today's payments
     */
    public function findTodayPayments(): array
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return $this->createQueryBuilder('p')
            ->join('p.rendezVous', 'r')
            ->join('r.patient', 'patient')
            ->join('p.encaissePar', 'encaisseur')
            ->where('p.createdAt >= :today')
            ->andWhere('p.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Sum today's payments
     */
    public function sumTodayPayments(): float
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->where('p.createdAt >= :today')
            ->andWhere('p.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    /**
     * Find payments by patient
     */
    public function findByPatient(int $patientId): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.rendezVous', 'r')
            ->where('r.patient = :patientId')
            ->setParameter('patientId', $patientId)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByPeriod(string $period = 'today'): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);

        return $this->createQueryBuilder('p')
            ->join('p.rendezVous', 'r')
            ->join('r.patient', 'patient')
            ->join('p.encaissePar', 'encaisseur')
            ->where('p.createdAt >= :start')
            ->andWhere('p.createdAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find payments for a specific datetime range with optional patient name search.
     */
    public function findByDateRangeAndPatientSearch(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $search = null
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->join('p.rendezVous', 'r')
            ->join('r.patient', 'patient')
            ->join('p.encaissePar', 'encaisseur')
            ->where('p.createdAt >= :start')
            ->andWhere('p.createdAt <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('p.createdAt', 'DESC');

        $normalizedSearch = trim((string) $search);
        if ($normalizedSearch !== '') {
            $qb
                ->andWhere('LOWER(patient.nom) LIKE :search OR LOWER(patient.prenom) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($normalizedSearch) . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Sum payments for a specific datetime range with optional patient name search.
     */
    public function sumByDateRangeAndPatientSearch(
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?string $search = null
    ): float {
        $qb = $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->join('p.rendezVous', 'r')
            ->join('r.patient', 'patient')
            ->where('p.createdAt >= :start')
            ->andWhere('p.createdAt <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        $normalizedSearch = trim((string) $search);
        if ($normalizedSearch !== '') {
            $qb
                ->andWhere('LOWER(patient.nom) LIKE :search OR LOWER(patient.prenom) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($normalizedSearch) . '%');
        }

        $result = $qb->getQuery()->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    public function sumByPeriod(string $period = 'today'): float
    {
        [$start, $end] = $this->resolvePeriodRange($period);

        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->where('p.createdAt >= :start')
            ->andWhere('p.createdAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    /**
     * Sum payments for a specific month and year.
     */
    public function sumPaymentsForMonth(int $year, int $month): float
    {
        $start = (new \DateTime())->setDate($year, $month, 1)->setTime(0, 0, 0);
        $end = (clone $start)->modify('first day of next month');

        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->where('p.createdAt >= :start')
            ->andWhere('p.createdAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    /**
     * Returns 12 monthly totals for the given year, indexed 1..12.
     *
     * @return array<int, float>
     */
    public function getMonthlyTotalsForYear(int $year): array
    {
        $connection = $this->getEntityManager()->getConnection();

        $rows = $connection->executeQuery(
            'SELECT MONTH(created_at) AS monthNumber, SUM(montant) AS totalAmount
             FROM payment
             WHERE YEAR(created_at) = :year
             GROUP BY MONTH(created_at)
             ORDER BY MONTH(created_at) ASC',
            ['year' => $year]
        )->fetchAllAssociative();

        $monthly = array_fill(1, 12, 0.0);
        foreach ($rows as $row) {
            $month = (int) ($row['monthNumber'] ?? 0);
            if ($month >= 1 && $month <= 12) {
                $monthly[$month] = (float) ($row['totalAmount'] ?? 0);
            }
        }

        return $monthly;
    }

    /**
     * @return array{0:\DateTimeInterface,1:\DateTimeInterface}
     */
    private function resolvePeriodRange(string $period): array
    {
        $today = new \DateTime('today');

        return match ($period) {
            'week' => [
                (clone $today)->modify('monday this week'),
                (clone $today)->modify('monday next week'),
            ],
            'month' => [
                (clone $today)->modify('first day of this month'),
                (clone $today)->modify('first day of next month'),
            ],
            default => [
                $today,
                (clone $today)->modify('+1 day'),
            ],
        };
    }
}
