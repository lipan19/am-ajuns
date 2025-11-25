<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activity::class);
    }

    /**
     * Save an activity
     */
    public function save(Activity $activity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($activity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove an activity
     */
    public function remove(Activity $activity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($activity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find activities by organization (paginated)
     * 
     * @return array{items: Activity[], total: int, page: int, pageSize: int, totalPages: int}
     */
    public function findByOrganizationPaginated(string $organizationId, int $page = 1, int $pageSize = 20): array
    {
        // Count query
        $countQb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.organization = :orgId')
            ->setParameter('orgId', $organizationId);
        
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        // Data query with pagination
        $qb = $this->createQueryBuilder('a')
            ->where('a.organization = :orgId')
            ->setParameter('orgId', $organizationId)
            ->orderBy('a.name', 'ASC')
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
     * Find activities by staff member (paginated)
     * 
     * @return array{items: Activity[], total: int, page: int, pageSize: int, totalPages: int}
     */
    public function findByStaffMemberPaginated(User $staffMember, int $page = 1, int $pageSize = 20): array
    {
        // Count query
        $countQb = $this->createQueryBuilder('a')
            ->select('COUNT(DISTINCT a.id)')
            ->innerJoin('a.staffAssignments', 'sa')
            ->where('sa.staff = :staff')
            ->setParameter('staff', $staffMember);
        
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        // Data query with pagination
        $qb = $this->createQueryBuilder('a')
            ->innerJoin('a.staffAssignments', 'sa')
            ->where('sa.staff = :staff')
            ->setParameter('staff', $staffMember)
            ->orderBy('a.name', 'ASC')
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
     * Find active activities by organization
     * @deprecated Use findByOrganizationPaginated for better performance
     */
    public function findActiveByOrganization($organizationId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.organization = :orgId')
            ->andWhere('a.isActive = :active')
            ->setParameter('orgId', $organizationId)
            ->setParameter('active', true)
            ->orderBy('a.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find activities that are within their pickup time windows
     * Filters activities based on their pickupTimes configuration (day of week and time ranges)
     *
     * @param \DateTimeImmutable|null $dateTime The datetime to check (defaults to now)
     * @return Activity[]
     */
    public function findActivitiesWithinPickupTime(?\DateTimeImmutable $dateTime = null): array
    {
        if ($dateTime === null) {
            $dateTime = new \DateTimeImmutable();
        }

        // Get all active activities with pickup times configured
        $activities = $this->createQueryBuilder('a')
            ->where('a.isActive = :active')
            ->andWhere('a.pickupTimes IS NOT NULL')
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();

        // Filter in PHP since JSON querying is complex and not portable
        return array_filter($activities, function (Activity $activity) use ($dateTime) {
            return $activity->isWithinPickupTime($dateTime);
        });
    }
}

