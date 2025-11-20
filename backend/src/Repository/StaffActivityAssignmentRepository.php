<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\StaffActivityAssignment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StaffActivityAssignment>
 */
class StaffActivityAssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StaffActivityAssignment::class);
    }

    /**
     * Save a staff activity assignment
     */
    public function save(StaffActivityAssignment $assignment, bool $flush = false): void
    {
        $this->getEntityManager()->persist($assignment);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a staff activity assignment
     */
    public function remove(StaffActivityAssignment $assignment, bool $flush = false): void
    {
        $this->getEntityManager()->remove($assignment);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find assignments by staff member
     */
    public function findByStaff(User $staff): array
    {
        return $this->createQueryBuilder('saa')
            ->andWhere('saa.staff = :staff')
            ->setParameter('staff', $staff)
            ->orderBy('saa.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find assignments by activity
     */
    public function findByActivity(Activity $activity): array
    {
        return $this->createQueryBuilder('saa')
            ->andWhere('saa.activity = :activity')
            ->setParameter('activity', $activity)
            ->orderBy('saa.assignedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find staff members who should receive notifications for an activity
     * (notifications are active and within time window)
     */
    public function findActiveNotificationRecipients(Activity $activity): array
    {
        $assignments = $this->createQueryBuilder('saa')
            ->andWhere('saa.activity = :activity')
            ->andWhere('saa.isNotificationsActive = :active')
            ->setParameter('activity', $activity)
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();

        // Filter by time window
        return array_filter($assignments, function (StaffActivityAssignment $assignment) {
            return $assignment->isWithinNotificationWindow();
        });
    }

    /**
     * Check if a staff member is assigned to an activity
     */
    public function isStaffAssignedToActivity(User $staff, Activity $activity): bool
    {
        $result = $this->createQueryBuilder('saa')
            ->select('COUNT(saa.id)')
            ->andWhere('saa.staff = :staff')
            ->andWhere('saa.activity = :activity')
            ->setParameter('staff', $staff)
            ->setParameter('activity', $activity)
            ->getQuery()
            ->getSingleScalarResult();

        return $result > 0;
    }
}

