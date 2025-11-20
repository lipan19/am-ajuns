<?php

namespace App\Repository;

use App\Entity\Organization;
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
}

