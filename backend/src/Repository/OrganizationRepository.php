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
     * Find organizations accessible by a user (paginated)
     * - General admins (ROLE_ADMIN) see all organizations
     * - Organization admins (ROLE_ORGANIZATION_ADMIN) see only their own organizations
     * 
     * @return array{items: Organization[], total: int, page: int, pageSize: int, totalPages: int}
     */
    public function findAccessibleByUserPaginated(User $user, int $page = 1, int $pageSize = 20): array
    {
        $qb = $this->createQueryBuilder('o');

        // Organization admins see only their own organizations
        if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles()) && !in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->where('o.admin = :user')
                ->setParameter('user', $user);
        }
        // General admins see everything (no additional filter needed)

        // Get total count (without ORDER BY to avoid PostgreSQL grouping issues)
        $countQb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)');
        
        // Apply same filters to count query
        if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles()) && !in_array('ROLE_ADMIN', $user->getRoles())) {
            $countQb->where('o.admin = :user')
                ->setParameter('user', $user);
        }
        
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        // Apply ordering and pagination to main query
        $qb->orderBy('o.name', 'ASC')
            ->setFirstResult(($page - 1) * $pageSize)
            ->setMaxResults($pageSize);

        $items = $qb->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'totalPages' => (int) ceil($total / $pageSize),
        ];
    }

    /**
     * Find organizations accessible by a user (deprecated - use findAccessibleByUserPaginated)
     * - General admins (ROLE_ADMIN) see all organizations
     * - Organization admins (ROLE_ORGANIZATION_ADMIN) see only their own organizations
     * 
     * @deprecated Use findAccessibleByUserPaginated for better performance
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

