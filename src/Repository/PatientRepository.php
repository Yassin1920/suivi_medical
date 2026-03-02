<?php

namespace App\Repository;

use App\Entity\Patient;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository for Patient entity
 */
class PatientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Patient::class);
    }

    /**
     * Search patients by name or telephone
     */
    public function search(string $query)
    {
        return $this->createQueryBuilder('p')
            ->where('p.nom LIKE :query')
            ->orWhere('p.prenom LIKE :query')
            ->orWhere('p.telephone LIKE :query')
            ->orWhere('p.cin LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all patients ordered by name
     */
    public function findAllOrdered()
    {
        return $this->findBy([], ['prenom' => 'ASC', 'nom' => 'ASC']);
    }

    /**
     * List patients for admin with optional filters.
     *
     * @return Patient[]
     */
    public function findForAdmin(?string $search, ?string $typePatient, ?string $sexe, string $sort = 'desc'): array
    {
        $qb = $this->createQueryBuilder('p');

        if ($search !== null && $search !== '') {
            $qb->andWhere('p.nom LIKE :q OR p.prenom LIKE :q OR p.telephone LIKE :q OR p.cin LIKE :q')
                ->setParameter('q', '%' . $search . '%');
        }

        if ($typePatient !== null && $typePatient !== '') {
            $qb->andWhere('p.typePatient = :typePatient')
                ->setParameter('typePatient', $typePatient);
        }

        if ($sexe !== null && $sexe !== '') {
            $qb->andWhere('p.sexe = :sexe')
                ->setParameter('sexe', $sexe);
        }

        $direction = strtolower($sort) === 'asc' ? 'ASC' : 'DESC';

        return $qb
            ->orderBy('p.createdAt', $direction)
            ->addOrderBy('p.id', $direction)
            ->getQuery()
            ->getResult();
    }
}
