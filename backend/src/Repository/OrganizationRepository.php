<?php

namespace App\Repository;

use App\Entity\Organization;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Organization>
 */
class OrganizationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organization::class);
    }

    /**
     * Save an organization
     */
    public function save(Organization $organization, bool $flush = false): void
    {
        $this->getEntityManager()->persist($organization);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove an organization
     */
    public function remove(Organization $organization, bool $flush = false): void
    {
        $this->getEntityManager()->remove($organization);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find organizations accessible by a user
     * - General admins (ROLE_ADMIN) see all organizations
     * - Organization admins (ROLE_ORGANIZATION_ADMIN) see only their own organizations
     */
    public function findAccessibleByUser(User $user): array
    {
        // General admins see everything
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return $this->findAll();
        }

        // Organization admins see only their own organizations
        if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
            return $this->createQueryBuilder('o')
                ->where('o.admin = :user')
                ->setParameter('user', $user)
                ->orderBy('o.name', 'ASC')
                ->getQuery()
                ->getResult();
        }

        // Other users see nothing
        return [];
    }

    /**
     * Check if a user can access/manage an organization
     */
    public function canUserAccessOrganization(User $user, Organization $organization): bool
    {
        // General admins can access everything
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        // Organization admins can only access their own organizations
        if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
            return $organization->getAdmin()->getId() === $user->getId();
        }

        return false;
    }

    /**
     * Find organizations where the user is the admin
     */
    public function findByAdmin(User $admin): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.admin = :admin')
            ->setParameter('admin', $admin)
            ->orderBy('o.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

