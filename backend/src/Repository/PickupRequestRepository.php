<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\Child;
use App\Entity\PickupRequest;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PickupRequest>
 */
class PickupRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PickupRequest::class);
    }

    /**
     * Save a pickup request
     */
    public function save(PickupRequest $pickupRequest, bool $flush = false): void
    {
        $this->getEntityManager()->persist($pickupRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a pickup request
     */
    public function remove(PickupRequest $pickupRequest, bool $flush = false): void
    {
        $this->getEntityManager()->remove($pickupRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Check if a pickup request exists for today
     */
    public function existsForToday(Child $child, Activity $activity): bool
    {
        $today = new \DateTimeImmutable('today');

        $result = $this->createQueryBuilder('pr')
            ->select('COUNT(pr.id)')
            ->where('pr.child = :child')
            ->andWhere('pr.activity = :activity')
            ->andWhere('pr.requestDate = :today')
            ->setParameter('child', $child)
            ->setParameter('activity', $activity)
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        return $result > 0;
    }

    /**
     * Find today's pickup request for a child and activity
     */
    public function findTodayByChildAndActivity(Child $child, Activity $activity): ?PickupRequest
    {
        $today = new \DateTimeImmutable('today');

        return $this->createQueryBuilder('pr')
            ->where('pr.child = :child')
            ->andWhere('pr.activity = :activity')
            ->andWhere('pr.requestDate = :today')
            ->setParameter('child', $child)
            ->setParameter('activity', $activity)
            ->setParameter('today', $today)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get today's pickup requests for an activity
     */
    public function findTodayByActivity(Activity $activity): array
    {
        $today = new \DateTimeImmutable('today');
        
        return $this->createQueryBuilder('pr')
            ->where('pr.activity = :activity')
            ->andWhere('pr.requestDate = :today')
            ->setParameter('activity', $activity)
            ->setParameter('today', $today)
            ->orderBy('pr.requestedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get today's pickup requests for a parent
     */
    public function findTodayByParent(User $parent): array
    {
        $today = new \DateTimeImmutable('today');
        
        return $this->createQueryBuilder('pr')
            ->where('pr.requestedBy = :parent')
            ->andWhere('pr.requestDate = :today')
            ->setParameter('parent', $parent)
            ->setParameter('today', $today)
            ->orderBy('pr.requestedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Delete all pickup requests before a given date
     */
    public function deleteBeforeDate(\DateTimeImmutable $date): int
    {
        return $this->createQueryBuilder('pr')
            ->delete()
            ->where('pr.requestDate < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }

    /**
     * Delete all pickup requests
     */
    public function deleteAll(): int
    {
        return $this->createQueryBuilder('pr')
            ->delete()
            ->getQuery()
            ->execute();
    }
}

