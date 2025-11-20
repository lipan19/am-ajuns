<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Organization;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class OrganizationControllerTest extends WebTestCase
{
    private string $adminEmail;
    private string $adminToken;
    private string $adminUserId;
    private string $parentEmail;
    private string $parentToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupTestUsers();
    }

    private function setupTestUsers(): void
    {
        // Create an admin user
        $this->adminEmail = 'admin-' . uniqid() . '@example.com';
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $this->adminEmail,
            'password' => 'AdminPass123!',
            'firstName' => 'Admin',
            'lastName' => 'User',
            'locale' => 'en',
            'role' => 'ROLE_PARENT', // Will be upgraded to admin
        ]));

        $response = json_decode($client->getResponse()->getContent(), true);
        $this->adminToken = $response['token'];
        $this->adminUserId = $response['user']['id'];

        // Manually set user to admin role
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $userRepo = $entityManager->getRepository(User::class);
        $adminUser = $userRepo->find($this->adminUserId);
        $adminUser->setRoles(['ROLE_ADMIN']);
        $entityManager->flush();

        // Create a parent user (for testing authorization)
        $this->parentEmail = 'parent-' . uniqid() . '@example.com';
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => $this->parentEmail,
            'password' => 'ParentPass123!',
            'firstName' => 'Parent',
            'lastName' => 'User',
            'locale' => 'en',
            'role' => 'ROLE_PARENT',
        ]));

        $response = json_decode($client->getResponse()->getContent(), true);
        $this->parentToken = $response['token'];
    }

    private function cleanupOrganizations(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $orgRepo = $entityManager->getRepository(Organization::class);

        $organizations = $orgRepo->findAll();
        foreach ($organizations as $org) {
            $entityManager->remove($org);
        }
        $entityManager->flush();
    }

    protected function tearDown(): void
    {
        $this->cleanupOrganizations();
        parent::tearDown();
    }

    public function testCreateOrganizationSuccess(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test School',
            'address' => '123 Test Street, Test City',
            'phone' => '+40123456789',
            'email' => 'school@test.com',
            'adminId' => $this->adminUserId,
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Organization created successfully', $responseData['message']);
        $this->assertArrayHasKey('data', $responseData);
        $this->assertEquals('Test School', $responseData['data']['name']);
        $this->assertEquals('123 Test Street, Test City', $responseData['data']['address']);
        $this->assertEquals('+40123456789', $responseData['data']['phone']);
        $this->assertEquals('school@test.com', $responseData['data']['email']);
    }

    public function testCreateOrganizationWithoutAuth(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('POST', '/api/admin/organizations', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test School',
            'adminId' => $this->adminUserId,
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testCreateOrganizationAsParent(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->parentToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test School',
            'adminId' => $this->adminUserId,
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testCreateOrganizationWithInvalidData(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'T', // Too short
            'email' => 'invalid-email',
            'adminId' => 'invalid-uuid',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Validation failed', $responseData['message']);
        $this->assertArrayHasKey('errors', $responseData);
    }

    public function testCreateOrganizationWithNonExistentAdmin(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test School',
            'adminId' => '01234567-89ab-cdef-0123-456789abcdef', // Non-existent UUID
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Admin user not found', $responseData['message']);
    }

    public function testListOrganizations(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);

        // Create a few organizations first
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'School 1',
            'adminId' => $this->adminUserId,
        ]));

        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'School 2',
            'adminId' => $this->adminUserId,
        ]));

        // Now list all organizations
        $client->request('GET', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertArrayHasKey('data', $responseData);
        $this->assertIsArray($responseData['data']);
        $this->assertCount(2, $responseData['data']);
    }

    public function testGetOrganizationById(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);

        // Create an organization
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Test School',
            'address' => '123 Test Street',
            'adminId' => $this->adminUserId,
        ]));

        $createResponse = json_decode($client->getResponse()->getContent(), true);
        $orgId = $createResponse['data']['id'];

        // Get the organization by ID
        $client->request('GET', '/api/admin/organizations/' . $orgId, [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Test School', $responseData['data']['name']);
        $this->assertEquals('123 Test Street', $responseData['data']['address']);
    }

    public function testGetNonExistentOrganization(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('GET', '/api/admin/organizations/01234567-89ab-cdef-0123-456789abcdef', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Organization not found', $responseData['message']);
    }

    public function testGetOrganizationWithInvalidId(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('GET', '/api/admin/organizations/invalid-id', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Invalid organization ID format', $responseData['message']);
    }

    public function testUpdateOrganization(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);

        // Create an organization
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Original Name',
            'address' => 'Original Address',
            'adminId' => $this->adminUserId,
        ]));

        $createResponse = json_decode($client->getResponse()->getContent(), true);
        $orgId = $createResponse['data']['id'];

        // Update the organization
        $client->request('PUT', '/api/admin/organizations/' . $orgId, [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Updated Name',
            'address' => 'Updated Address',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Organization updated successfully', $responseData['message']);
        $this->assertEquals('Updated Name', $responseData['data']['name']);
        $this->assertEquals('Updated Address', $responseData['data']['address']);
    }

    public function testUpdateNonExistentOrganization(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('PUT', '/api/admin/organizations/01234567-89ab-cdef-0123-456789abcdef', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'Updated Name',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Organization not found', $responseData['message']);
    }

    public function testDeleteOrganization(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);

        // Create an organization
        $client->request('POST', '/api/admin/organizations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'name' => 'To Be Deleted',
            'adminId' => $this->adminUserId,
        ]));

        $createResponse = json_decode($client->getResponse()->getContent(), true);
        $orgId = $createResponse['data']['id'];

        // Delete the organization
        $client->request('DELETE', '/api/admin/organizations/' . $orgId, [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Organization deleted successfully', $responseData['message']);

        // Verify it's deleted
        $client->request('GET', '/api/admin/organizations/' . $orgId, [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeleteNonExistentOrganization(): void
    {
        $client = static::createClient(['environment' => 'test', 'debug' => false]);
        $client->request('DELETE', '/api/admin/organizations/01234567-89ab-cdef-0123-456789abcdef', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('Organization not found', $responseData['message']);
    }
}

