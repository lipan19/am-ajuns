<?php

namespace App\Controller\Admin;

use App\DTO\Admin\CreateOrganizationRequest;
use App\DTO\Admin\UpdateOrganizationRequest;
use App\Entity\Organization;
use App\Repository\OrganizationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/admin/organizations', name: 'api_admin_organizations_')]
class OrganizationController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer,
        private OrganizationRepository $organizationRepository,
        private UserRepository $userRepository,
        private int $defaultPageSize,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();
            
            // Check if user has admin access (either general admin or organization admin)
            if (!in_array('ROLE_ADMIN', $user->getRoles()) && !in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }
            
            // Get pagination parameters from query string
            $page = max(1, (int) $request->query->get('page', 1));
            $pageSize = max(1, min(100, (int) $request->query->get('pageSize', $this->defaultPageSize)));
            
            // Get paginated organizations accessible by this user
            $result = $this->organizationRepository->findAccessibleByUserPaginated($user, $page, $pageSize);

            return $this->json([
                'success' => true,
                'data' => $result['items'],
                'pagination' => [
                    'page' => $result['page'],
                    'pageSize' => $result['pageSize'],
                    'total' => $result['total'],
                    'totalPages' => $result['totalPages'],
                ],
            ], Response::HTTP_OK, [], ['groups' => ['organization:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch organizations',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();
            
            // Check if user has admin access
            if (!in_array('ROLE_ADMIN', $user->getRoles()) && !in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }
            
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid organization ID format',
                ], Response::HTTP_BAD_REQUEST);
            }

            $organization = $this->organizationRepository->find(Uuid::fromString($id));

            if (!$organization) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user can view this organization
            $this->denyAccessUnlessGranted('ORGANIZATION_VIEW', $organization);

            return $this->json([
                'success' => true,
                'data' => $organization,
            ], Response::HTTP_OK, [], ['groups' => ['organization:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch organization',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $currentUser */
            $currentUser = $this->getUser();
            
            // Check if user has admin access
            if (!in_array('ROLE_ADMIN', $currentUser->getRoles()) && !in_array('ROLE_ORGANIZATION_ADMIN', $currentUser->getRoles())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }
            
            /** @var CreateOrganizationRequest $createRequest */
            $createRequest = $this->serializer->deserialize(
                $request->getContent(),
                CreateOrganizationRequest::class,
                'json'
            );

            $errors = $this->validator->validate($createRequest);
            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[$error->getPropertyPath()] = $error->getMessage();
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $errorMessages,
                ], Response::HTTP_BAD_REQUEST);
            }

            // Find admin user
            $admin = $this->userRepository->find(Uuid::fromString($createRequest->adminId));
            if (!$admin) {
                return $this->json([
                    'success' => false,
                    'message' => 'Admin user not found',
                ], Response::HTTP_BAD_REQUEST);
            }

            // General admins (ROLE_ADMIN) can set any user as admin
            // Organization admins (ROLE_ORGANIZATION_ADMIN) can only set themselves as admin
            $isGeneralAdmin = in_array('ROLE_ADMIN', $currentUser->getRoles());
            
            if (!$isGeneralAdmin && $admin->getId() !== $currentUser->getId()) {
                return $this->json([
                    'success' => false,
                    'message' => 'You can only create organizations where you are the admin',
                ], Response::HTTP_FORBIDDEN);
            }

            // Create organization
            $organization = new Organization();
            $organization->setName($createRequest->name);
            $organization->setAddress($createRequest->address);
            $organization->setPhone($createRequest->phone);
            $organization->setEmail($createRequest->email);
            $organization->setAdmin($admin);

            $this->entityManager->persist($organization);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Organization created successfully',
                'data' => $organization,
            ], Response::HTTP_CREATED, [], ['groups' => ['organization:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create organization',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(string $id, Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $currentUser */
            $currentUser = $this->getUser();
            
            // Check if user has admin access
            if (!in_array('ROLE_ADMIN', $currentUser->getRoles()) && !in_array('ROLE_ORGANIZATION_ADMIN', $currentUser->getRoles())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }
            
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid organization ID format',
                ], Response::HTTP_BAD_REQUEST);
            }

            $organization = $this->organizationRepository->find(Uuid::fromString($id));
            if (!$organization) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user can edit this organization
            $this->denyAccessUnlessGranted('ORGANIZATION_EDIT', $organization);

            /** @var UpdateOrganizationRequest $updateRequest */
            $updateRequest = $this->serializer->deserialize(
                $request->getContent(),
                UpdateOrganizationRequest::class,
                'json'
            );

            $errors = $this->validator->validate($updateRequest);
            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[$error->getPropertyPath()] = $error->getMessage();
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $errorMessages,
                ], Response::HTTP_BAD_REQUEST);
            }

            // Update fields if provided
            if ($updateRequest->name !== null) {
                $organization->setName($updateRequest->name);
            }
            if ($updateRequest->address !== null) {
                $organization->setAddress($updateRequest->address);
            }
            if ($updateRequest->phone !== null) {
                $organization->setPhone($updateRequest->phone);
            }
            if ($updateRequest->email !== null) {
                $organization->setEmail($updateRequest->email);
            }
            if ($updateRequest->adminId !== null) {
                $admin = $this->userRepository->find(Uuid::fromString($updateRequest->adminId));
                if (!$admin) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Admin user not found',
                    ], Response::HTTP_BAD_REQUEST);
                }

                // General admins (ROLE_ADMIN) can change to any admin
                // Organization admins (ROLE_ORGANIZATION_ADMIN) can only keep themselves as admin
                $isGeneralAdmin = in_array('ROLE_ADMIN', $currentUser->getRoles());
                
                if (!$isGeneralAdmin && $admin->getId() !== $currentUser->getId()) {
                    return $this->json([
                        'success' => false,
                        'message' => 'You can only set yourself as admin',
                    ], Response::HTTP_FORBIDDEN);
                }

                $organization->setAdmin($admin);
            }

            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Organization updated successfully',
                'data' => $organization,
            ], Response::HTTP_OK, [], ['groups' => ['organization:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update organization',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();
            
            // Check if user has admin access
            if (!in_array('ROLE_ADMIN', $user->getRoles()) && !in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }
            
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid organization ID format',
                ], Response::HTTP_BAD_REQUEST);
            }

            $organization = $this->organizationRepository->find(Uuid::fromString($id));
            if (!$organization) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user can delete this organization
            $this->denyAccessUnlessGranted('ORGANIZATION_DELETE', $organization);

            $this->entityManager->remove($organization);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Organization deleted successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to delete organization',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

