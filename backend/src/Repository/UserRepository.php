<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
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
     * Find user by email
     */
    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    /**
     * Find active users by role
     *
     * @return User[]
     */
    public function findActiveByRole(string $role): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('JSON_CONTAINS(u.roles, :role) = 1')
            ->andWhere('u.isActive = :active')
            ->setParameter('role', json_encode($role))
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all active users
     *
     * @return User[]
     */
    public function findAllActive(): array
    {
        return $this->findBy(['isActive' => true]);
    }

    /**
     * Find users with admin roles (ROLE_ADMIN or ROLE_ORGANIZATION_ADMIN)
     * Optionally filter by search query (name or email)
     * 
     * NOTE: This method uses native SQL with parameterized queries for security.
     * All user inputs are bound as parameters (:roleAdmin, :roleOrgAdmin, :query)
     * and never concatenated into the SQL string, preventing SQL injection.
     *
     * @param string $searchQuery Optional search term for filtering by name/email
     * @return User[]
     */
    public function findAdminUsers(string $searchQuery = ''): array
    {
        $conn = $this->getEntityManager()->getConnection();
        
        // SECURITY: All values are passed as bound parameters, NOT concatenated into SQL
        // This prevents SQL injection as Doctrine properly escapes all parameter values
        
        // Base SQL query using PostgreSQL syntax for JSON fields
        $sql = "
            SELECT u.* 
            FROM \"user\" u
            WHERE u.is_active = :isActive
            AND (
                u.roles::text LIKE :roleAdmin 
                OR u.roles::text LIKE :roleOrgAdmin
            )
        ";
        
        // Parameters array - all values are bound safely
        $params = [
            'isActive' => true,
            'roleAdmin' => '%"ROLE_ADMIN"%',
            'roleOrgAdmin' => '%"ROLE_ORGANIZATION_ADMIN"%',
        ];
        
        // Parameter types for explicit type binding (extra security layer)
        $types = [
            'isActive' => \Doctrine\DBAL\ParameterType::BOOLEAN,
            'roleAdmin' => \Doctrine\DBAL\ParameterType::STRING,
            'roleOrgAdmin' => \Doctrine\DBAL\ParameterType::STRING,
        ];
        
        // Add search filter if query provided - again using parameter binding
        if (!empty($searchQuery)) {
            // Sanitize input: remove any null bytes and trim whitespace
            $searchQuery = str_replace("\0", '', trim($searchQuery));
            
            $sql .= " AND (
                u.first_name ILIKE :query 
                OR u.last_name ILIKE :query 
                OR u.email ILIKE :query
                OR (u.first_name || ' ' || u.last_name) ILIKE :query
            )";
            
            // Add wildcards for LIKE search - parameter will be properly escaped
            $params['query'] = '%' . $searchQuery . '%';
            $types['query'] = \Doctrine\DBAL\ParameterType::STRING;
        }
        
        $sql .= " ORDER BY u.first_name ASC, u.last_name ASC LIMIT 10";
        
        // Execute with bound parameters and explicit types
        $result = $conn->executeQuery($sql, $params, $types);
        
        // Convert raw results to User entities (hydration)
        $users = [];
        foreach ($result->fetchAllAssociative() as $row) {
            $user = $this->find($row['id']);
            if ($user instanceof User) {
                $users[] = $user;
            }
        }
        
        return $users;
    }

    /**
     * Find users with ROLE_STAFF
     * Optionally filter by search query (name or email)
     * 
     * @param string $searchQuery Optional search term for filtering by name/email
     * @return User[]
     */
    public function findStaffUsers(string $searchQuery = ''): array
    {
        $conn = $this->getEntityManager()->getConnection();
        
        // Base SQL query using PostgreSQL syntax for JSON fields
        $sql = "
            SELECT u.* 
            FROM \"user\" u
            WHERE u.is_active = :isActive
            AND u.roles::text LIKE :roleStaff
        ";
        
        // Parameters array - all values are bound safely
        $params = [
            'isActive' => true,
            'roleStaff' => '%"ROLE_STAFF"%',
        ];
        
        // Parameter types for explicit type binding
        $types = [
            'isActive' => \Doctrine\DBAL\ParameterType::BOOLEAN,
            'roleStaff' => \Doctrine\DBAL\ParameterType::STRING,
        ];
        
        // Add search filter if query provided
        if (!empty($searchQuery)) {
            // Sanitize input: remove any null bytes and trim whitespace
            $searchQuery = str_replace("\0", '', trim($searchQuery));
            
            $sql .= " AND (
                u.first_name ILIKE :query 
                OR u.last_name ILIKE :query 
                OR u.email ILIKE :query
                OR (u.first_name || ' ' || u.last_name) ILIKE :query
            )";
            
            $params['query'] = '%' . $searchQuery . '%';
            $types['query'] = \Doctrine\DBAL\ParameterType::STRING;
        }
        
        $sql .= " ORDER BY u.first_name ASC, u.last_name ASC LIMIT 20";
        
        // Execute with bound parameters and explicit types
        $result = $conn->executeQuery($sql, $params, $types);
        
        // Convert raw results to User entities (hydration)
        $users = [];
        foreach ($result->fetchAllAssociative() as $row) {
            $user = $this->find($row['id']);
            if ($user instanceof User) {
                $users[] = $user;
            }
        }
        
        return $users;
    }
}
