<?php

namespace App\Repository;

use App\Entity\Child;
use App\Entity\ChildFamilyMember;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ChildFamilyMember>
 */
class ChildFamilyMemberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChildFamilyMember::class);
    }

    /**
     * Save a child family member relationship
     */
    public function save(ChildFamilyMember $childFamilyMember, bool $flush = false): void
    {
        $this->getEntityManager()->persist($childFamilyMember);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove a child family member relationship
     */
    public function remove(ChildFamilyMember $childFamilyMember, bool $flush = false): void
    {
        $this->getEntityManager()->remove($childFamilyMember);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find family members who can pick up a specific child
     */
    public function findAuthorizedPickupPersons(Child $child): array
    {
        return $this->createQueryBuilder('cfm')
            ->andWhere('cfm.child = :child')
            ->andWhere('cfm.canPickup = :canPickup')
            ->setParameter('child', $child)
            ->setParameter('canPickup', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find if a user is authorized to pick up a child
     */
    public function isAuthorizedForPickup(Child $child, User $user): bool
    {
        $result = $this->createQueryBuilder('cfm')
            ->select('COUNT(cfm.id)')
            ->andWhere('cfm.child = :child')
            ->andWhere('cfm.familyMember = :user')
            ->andWhere('cfm.canPickup = :canPickup')
            ->setParameter('child', $child)
            ->setParameter('user', $user)
            ->setParameter('canPickup', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $result > 0;
    }

    /**
     * Find primary contact for a child
     */
    public function findPrimaryContact(Child $child): ?ChildFamilyMember
    {
        return $this->createQueryBuilder('cfm')
            ->andWhere('cfm.child = :child')
            ->andWhere('cfm.isPrimary = :isPrimary')
            ->setParameter('child', $child)
            ->setParameter('isPrimary', true)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

