<?php

namespace App\Repository;

use App\Entity\OrdonnanceMedicale;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrdonnanceMedicale>
 */
class OrdonnanceMedicaleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrdonnanceMedicale::class);
    }

    /**
     * @return OrdonnanceMedicale[]
     */
    public function findLatest(int $limit = 200): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.patient', 'p')->addSelect('p')
            ->leftJoin('o.createdBy', 'u')->addSelect('u')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
