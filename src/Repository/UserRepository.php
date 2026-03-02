<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Repository for User entity.
 * 
 * This repository provides methods to interact with the User entity
 * in the database, including finding users by email and other common queries.
 * 
 * @extends ServiceEntityRepository<User>
 * 
 * @implements PasswordUpgraderInterface<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Find a user by email address.
     * 
     * @param string $email The email address to search for
     * 
     * @return User|null The user if found, null otherwise
     */
    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    /**
     * Find all active users.
     * 
     * @return User[] Array of active users
     */
    public function findAllActive(): array
    {
        return $this->findBy(['isActive' => true]);
    }

    /**
     * Find users by role.
     * 
     * @param string $role The role to search for (e.g., 'ROLE_ADMIN')
     * 
     * @return User[] Array of users with the specified role
     */
    public function findByRole(string $role): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%"' . $role . '"%')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find doctors for the cabinet context:
     * ROLE_MEDECIN users + ROLE_ADMIN (admin can be the main doctor).
     *
     * @return User[]
     */
    public function findDoctors(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :roleMedecin OR u.roles LIKE :roleAdmin')
            ->setParameter('roleMedecin', '%"ROLE_MEDECIN"%')
            ->setParameter('roleAdmin', '%"ROLE_ADMIN"%')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countDoctors(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(DISTINCT u.id)')
            ->andWhere('u.roles LIKE :roleMedecin OR u.roles LIKE :roleAdmin')
            ->setParameter('roleMedecin', '%"ROLE_MEDECIN"%')
            ->setParameter('roleAdmin', '%"ROLE_ADMIN"%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count all secretary users across classic and shift-based roles.
     */
    public function countAllSecretaires(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(DISTINCT u.id)')
            ->andWhere('u.roles LIKE :roleSecretaire OR u.roles LIKE :roleMatin OR u.roles LIKE :roleNuit OR u.roles LIKE :roleTempsPlein')
            ->setParameter('roleSecretaire', '%"ROLE_SECRETAIRE"%')
            ->setParameter('roleMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('roleNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('roleTempsPlein', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return User[]
     */
    public function findSecretairesForDashboard(int $limit = 3): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :roleSecretaire OR u.roles LIKE :roleMatin OR u.roles LIKE :roleNuit OR u.roles LIKE :roleTempsPlein')
            ->setParameter('roleSecretaire', '%"ROLE_SECRETAIRE"%')
            ->setParameter('roleMatin', '%"ROLE_SECRETAIRE_MATIN"%')
            ->setParameter('roleNuit', '%"ROLE_SECRETAIRE_NUIT"%')
            ->setParameter('roleTempsPlein', '%"ROLE_SECRETAIRE_TEMPSPLEIN"%')
            ->orderBy('u.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
