<?php

namespace App\Tests\Controller\Auth;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class AuthControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    private function cleanupTestUsers(): void
    {
        $client = static::createClient();
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $userRepository = $entityManager->getRepository(User::class);

        $testEmails = [
            'test@example.com',
            'newuser@example.com',
            'inactive@example.com',
        ];

        foreach ($testEmails as $email) {
            $user = $userRepository->findOneByEmail($email);
            if ($user) {
                $entityManager->remove($user);
            }
        }
        $entityManager->flush();
    }

    public function testRegisterSuccess(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'newuser@example.com',
            'password' => 'SecurePass123!',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'phone' => '+40123456789',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($client->getResponse()->getContent(), true);

        $this->assertTrue($responseData['success']);
        $this->assertEquals('User registered successfully', $responseData['message']);
        $this->assertArrayHasKey('user', $responseData);
        $this->assertArrayHasKey('token', $responseData);

        $this->assertEquals('newuser@example.com', $responseData['user']['email']);
        $this->assertEquals('John', $responseData['user']['firstName']);
        $this->assertEquals('Doe', $responseData['user']['lastName']);
        $this->assertContains('ROLE_PARENT', $responseData['user']['roles']);
    }

    public function testRegisterWithDuplicateEmail(): void
    {
        $client = static::createClient();

        // Create first user
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        // Try to create another user with same email
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'AnotherPass123!',
            'firstName' => 'Jane',
            'lastName' => 'Smith',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CONFLICT);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('This email is already registered', $responseData['message']);
    }

    public function testRegisterWithInvalidData(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'invalid-email',
            'password' => 'short',
            'firstName' => 'J',
            'lastName' => 'D',
            'locale' => 'invalid',
            'role' => 'INVALID_ROLE',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Validation failed', $responseData['message']);
        $this->assertArrayHasKey('errors', $responseData);
    }

    public function testLoginSuccess(): void
    {
        $client = static::createClient();

        // First create a user
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        // Now try to login
        $client->request('POST', '/api/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Login successful', $responseData['message']);
        $this->assertArrayHasKey('user', $responseData);
        $this->assertArrayHasKey('token', $responseData);
    }

    public function testLoginWithInvalidCredentials(): void
    {
        $client = static::createClient();

        // First create a user
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        // Try to login with wrong password
        $client->request('POST', '/api/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'WrongPassword123!',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Invalid credentials', $responseData['message']);
    }

    public function testLoginWithNonexistentUser(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'nonexistent@example.com',
            'password' => 'SomePassword123!',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Invalid credentials', $responseData['message']);
    }

    public function testLoginWithInactiveUser(): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $passwordHasher = self::getContainer()->get('security.user_password_hasher');

        // Create an inactive user directly
        $user = new User();
        $user->setEmail('inactive@example.com');
        $user->setFirstName('Inactive');
        $user->setLastName('User');
        $user->setLocale('en');
        $user->setRoles(['ROLE_PARENT']);
        $hashedPassword = $passwordHasher->hashPassword($user, 'SecurePass123!');
        $user->setPassword($hashedPassword);
        $user->setIsActive(false);

        $entityManager->persist($user);
        $entityManager->flush();

        // Try to login
        $client = static::createClient();
        $client->request('POST', '/api/auth/login', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'inactive@example.com',
            'password' => 'SecurePass123!',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Account is not active', $responseData['message']);
    }

    public function testGetMeWithValidToken(): void
    {
        $client = static::createClient();

        // Register and get token
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        $registerResponse = json_decode($client->getResponse()->getContent(), true);
        $token = $registerResponse['token'];

        // Call /me endpoint
        $client->request('GET', '/api/auth/me', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertArrayHasKey('user', $responseData);
        $this->assertEquals('test@example.com', $responseData['user']['email']);
    }

    public function testGetMeWithoutToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/auth/me');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetMeWithInvalidToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/auth/me', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer invalid.token.here',
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testLogout(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/logout');

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Logged out successfully', $responseData['message']);
    }
}
