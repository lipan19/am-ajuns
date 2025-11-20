<?php

namespace App\Tests\Controller\Auth;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ResetPasswordTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private UserRepository $userRepository;
    private PasswordResetTokenRepository $tokenRepository;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        $this->client = static::createClient(['environment' => 'test', 'debug' => false]);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->tokenRepository = static::getContainer()->get(PasswordResetTokenRepository::class);
        $this->passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
    }

    public function testResetPasswordWithValidToken(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createResetToken($user);
        $tokenString = $resetToken->getToken();

        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $tokenString,
            'password' => 'newpassword123',
        ]));

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertStringContainsString('Password has been reset successfully', $response['message']);

        // Verify token was deleted
        $this->entityManager->clear();
        $deletedToken = $this->tokenRepository->findOneBy(['token' => $tokenString]);
        $this->assertNull($deletedToken);

        // Verify password was updated
        $this->entityManager->clear();
        $updatedUser = $this->userRepository->findOneByEmail($email);
        $this->assertTrue($this->passwordHasher->isPasswordValid($updatedUser, 'newpassword123'));

        $this->cleanupTestUser($updatedUser);
    }

    public function testResetPasswordWithInvalidToken(): void
    {
        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => 'invalid_token',
            'password' => 'newpassword123',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('Invalid or expired', $response['message']);
    }

    public function testResetPasswordWithExpiredToken(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createExpiredResetToken($user);

        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $resetToken->getToken(),
            'password' => 'newpassword123',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('Invalid or expired', $response['message']);

        $this->cleanupTestUser($user);
    }

    public function testResetPasswordWithShortPassword(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createResetToken($user);

        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $resetToken->getToken(),
            'password' => '123', // Too short
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('errors', $response);

        $this->cleanupTestUser($user);
    }

    public function testResetPasswordWithMissingPassword(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createResetToken($user);

        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $resetToken->getToken(),
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('errors', $response);

        $this->cleanupTestUser($user);
    }

    public function testResetPasswordWithMissingToken(): void
    {
        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'password' => 'newpassword123',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('errors', $response);
    }

    public function testResetPasswordTokenCanOnlyBeUsedOnce(): void
    {
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);
        $resetToken = $this->createResetToken($user);
        $tokenString = $resetToken->getToken();

        // First reset - should succeed
        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $tokenString,
            'password' => 'newpassword123',
        ]));

        $this->assertResponseIsSuccessful();

        // Second reset with same token - should fail
        $this->client->request('POST', '/api/auth/reset-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'token' => $tokenString,
            'password' => 'anotherpassword456',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('Invalid or expired', $response['message']);

        $this->entityManager->clear();
        $updatedUser = $this->userRepository->findOneByEmail($email);
        $this->cleanupTestUser($updatedUser);
    }

    private function createTestUser(string $email): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName('Test');
        $user->setLastName('User');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'oldpassword'));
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

