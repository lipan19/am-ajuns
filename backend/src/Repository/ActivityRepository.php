<?php

namespace App\Repository;

use App\Entity\Activity;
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
     * Find active activities by organization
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
}

