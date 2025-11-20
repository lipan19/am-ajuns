<?php

namespace App\Tests\Controller\Auth;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ValidateResetTokenTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private PasswordResetTokenRepository $tokenRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient(['environment' => 'test', 'debug' => false]);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->tokenRepository = static::getContainer()->get(PasswordResetTokenRepository::class);
    }

    public function testValidateValidToken(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createResetToken($user);

        $this->client->request('GET', '/api/auth/validate-reset-token', [
            'token' => $resetToken->getToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertTrue($response['valid']);
        $this->assertEquals('Token is valid', $response['message']);

        $this->cleanupTestUser($user);
    }

    public function testValidateInvalidToken(): void
    {
        $this->client->request('GET', '/api/auth/validate-reset-token', [
            'token' => 'invalid_token_that_does_not_exist',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertFalse($response['valid']);
        $this->assertStringContainsString('Invalid or expired', $response['message']);
    }

    public function testValidateExpiredToken(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createExpiredResetToken($user);

        $this->client->request('GET', '/api/auth/validate-reset-token', [
            'token' => $resetToken->getToken(),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertFalse($response['valid']);
        $this->assertStringContainsString('Invalid or expired', $response['message']);

        $this->cleanupTestUser($user);
    }

    public function testValidateMissingToken(): void
    {
        $this->client->request('GET', '/api/auth/validate-reset-token');

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertFalse($response['valid']);
        $this->assertEquals('Token is required', $response['message']);
    }

    private function createTestUser(string $email): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName('Test');
        $user->setLastName('User');
        $user->setPassword('hashed_password');
        $user->setRoles(['ROLE_PARENT']);
        $user->setLocale('en');
        $user->setIsActive(true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createResetToken(User $user): PasswordResetToken
    {
        $resetToken = new PasswordResetToken();
        $resetToken->setUser($user);

        $this->entityManager->persist($resetToken);
        $this->entityManager->flush();

        return $resetToken;
    }

    private function createExpiredResetToken(User $user): PasswordResetToken
    {
        $resetToken = new PasswordResetToken();
        $resetToken->setUser($user);

        // Use reflection to set the expiresAt to the past
        $reflection = new \ReflectionClass($resetToken);
        $property = $reflection->getProperty('expiresAt');
        $property->setAccessible(true);
        $property->setValue($resetToken, new \DateTimeImmutable('-1 hour'));

        $this->entityManager->persist($resetToken);
        $this->entityManager->flush();

        return $resetToken;
    }

    private function cleanupTestUser(User $user): void
    {
        // Refresh the entity manager to get a fresh instance
        $this->entityManager->clear();
        
        // Find the user by ID to get a managed instance
        $managedUser = $this->entityManager->find(User::class, $user->getId());
        
        if ($managedUser) {
            // Remove any associated tokens first
            $tokens = $this->tokenRepository->findBy(['user' => $managedUser]);
            foreach ($tokens as $token) {
                $this->entityManager->remove($token);
            }
            
            $this->entityManager->remove($managedUser);
            $this->entityManager->flush();
        }
    }
}

