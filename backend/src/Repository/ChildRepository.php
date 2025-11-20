<?php

namespace App\Repository;

use App\Entity\Child;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Child>
 */
class ChildRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Child::class);
    }

    /**
     * Save a child
     */
    public function save(Child $child, bool $flush = false): void
    {
        $this->getEntityManager()->persist($child);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a child
     */
    public function remove(Child $child, bool $flush = false): void
    {
        $this->getEntityManager()->remove($child);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find children by family member (user)
     */
    public function findByFamilyMember(User $familyMember): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.familyMembers', 'cfm')
            ->where('cfm.familyMember = :user')
            ->setParameter('user', $familyMember)
            ->orderBy('c.firstName', 'ASC')
            ->addOrderBy('c.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find children by activity
     */
    public function findByActivity($activityId): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.activities', 'a')
            ->where('a.id = :activityId')
            ->setParameter('activityId', $activityId)
            ->orderBy('c.firstName', 'ASC')
            ->addOrderBy('c.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Check if a user can access a child (is a family member)
     */
    public function canUserAccessChild(User $user, Child $child): bool
    {
        // Admin can access all children
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        // Check if user is a family member of this child
        foreach ($child->getFamilyMembers() as $familyMember) {
            if ($familyMember->getFamilyMember()->getId()->equals($user->getId())) {
                return true;
            }
        }

        return false;
    }
}

