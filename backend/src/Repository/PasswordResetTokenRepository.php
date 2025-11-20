<?php

namespace App\Repository;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PasswordResetToken>
 */
class PasswordResetTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PasswordResetToken::class);
    }

    public function findValidToken(string $token): ?PasswordResetToken
    {
        $resetToken = $this->findOneBy(['token' => $token]);
        
        if ($resetToken && $resetToken->isValid()) {
            return $resetToken;
        }
        
        return null;
    }

    public function deleteUserTokens(User $user): int
    {
        $qb = $this->createQueryBuilder('prt')
            ->delete()
            ->where('prt.user = :user')
            ->setParameter('user', $user);
        
        return $qb->getQuery()->execute();
    }

    public function cleanupExpiredTokens(): int
    {
        $qb = $this->createQueryBuilder('prt')
            ->delete()
            ->where('prt.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable());
        
        return $qb->getQuery()->execute();
    }
}

