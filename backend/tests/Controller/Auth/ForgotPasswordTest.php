<?php

namespace App\Tests\Controller\Auth;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ForgotPasswordTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private UserRepository $userRepository;
    private PasswordResetTokenRepository $tokenRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient(['environment' => 'test', 'debug' => false]);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->tokenRepository = static::getContainer()->get(PasswordResetTokenRepository::class);
    }

    public function testForgotPasswordWithValidEmail(): void
    {
        // Create a test user
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);

        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
        ]));

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertStringContainsString('password reset link has been sent', $response['message']);

        // Verify token was created
        $tokens = $this->tokenRepository->findBy(['user' => $user]);
        $this->assertCount(1, $tokens);
        $this->assertInstanceOf(PasswordResetToken::class, $tokens[0]);
        $this->assertTrue($tokens[0]->isValid());

        // Cleanup
        $this->cleanupTestUser($user);
    }

    public function testForgotPasswordWithNonExistentEmail(): void
    {
        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'nonexistent@example.com',
        ]));

        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        // Should still return success to prevent email enumeration
        $this->assertStringContainsString('password reset link has been sent', $response['message']);
    }

    public function testForgotPasswordWithInvalidEmail(): void
    {
        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'invalid-email',
        ]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('errors', $response);
    }

    public function testForgotPasswordWithMissingEmail(): void
    {
        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([]));

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('errors', $response);
    }

    public function testForgotPasswordReplacesOldTokens(): void
    {
        // Create a test user
        $email = 'test-' . uniqid() . '@example.com';
        $user = $this->createTestUser($email);

        // Request password reset first time
        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
        ]));

        $this->assertResponseIsSuccessful();

        // Get the first token
        $this->entityManager->clear();
        $tokens = $this->tokenRepository->findBy(['user' => $user]);
        $this->assertCount(1, $tokens);
        $firstToken = $tokens[0]->getToken();

        // Request password reset second time
        $this->client->request('POST', '/api/auth/forgot-password', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $email,
        ]));

        $this->assertResponseIsSuccessful();

        // Verify old token was removed and new one created
        $this->entityManager->clear();
        $tokens = $this->tokenRepository->findBy(['user' => $user]);
        $this->assertCount(1, $tokens);
        $this->assertNotEquals($firstToken, $tokens[0]->getToken());

        // Cleanup
        $this->cleanupTestUser($user);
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

    private function cleanupTestUser(User $user): void
    {
        // Refresh the entity manager to get a fresh instance
        $this->entityManager->clear();
        
        // Find the user by email to get a managed instance
        $managedUser = $this->userRepository->findOneByEmail($user->getEmail());
        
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

