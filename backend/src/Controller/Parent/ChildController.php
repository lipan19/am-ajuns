<?php

namespace App\Controller\Parent;

use App\DTO\Parent\AddFamilyMemberRequest;
use App\DTO\Parent\CreateChildRequest;
use App\DTO\Parent\UpdateChildRequest;
use App\Entity\Child;
use App\Entity\ChildFamilyMember;
use App\Repository\ChildRepository;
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

#[Route('/api/parent/children', name: 'api_parent_children_')]
#[IsGranted('ROLE_PARENT')]
class ChildController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer,
        private ChildRepository $childRepository,
        private UserRepository $userRepository,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Get all children where this user is a family member
            $children = $this->childRepository->findByFamilyMember($user);

            return $this->json([
                'success' => true,
                'data' => $children,
            ], Response::HTTP_OK, [], ['groups' => ['child:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch children',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid child ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $child = $this->childRepository->find($id);
            if (!$child) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user has access to this child
            if (!$this->childRepository->canUserAccessChild($this->getUser(), $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            return $this->json([
                'success' => true,
                'data' => $child,
            ], Response::HTTP_OK, [], ['groups' => ['child:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Deserialize and validate request
            $createRequest = $this->serializer->deserialize(
                $request->getContent(),
                CreateChildRequest::class,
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

            // Create child
            $child = new Child();
            $child->setFirstName($createRequest->firstName);
            $child->setLastName($createRequest->lastName);
            $child->setDateOfBirth(new \DateTimeImmutable($createRequest->dateOfBirth));

            // Create primary family member relationship
            $familyMember = new ChildFamilyMember();
            $familyMember->setChild($child);
            $familyMember->setFamilyMember($user);
            $familyMember->setRelationship(ChildFamilyMember::RELATIONSHIP_PARENT);
            $familyMember->setCanPickup(true);
            $familyMember->setIsPrimary(true);

            $this->entityManager->persist($child);
            $this->entityManager->persist($familyMember);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Child created successfully',
                'data' => $child,
            ], Response::HTTP_CREATED, [], ['groups' => ['child:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid child ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $child = $this->childRepository->find($id);
            if (!$child) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user has access to this child
            if (!$this->childRepository->canUserAccessChild($this->getUser(), $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Deserialize and validate request
            $updateRequest = $this->serializer->deserialize(
                $request->getContent(),
                UpdateChildRequest::class,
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

            // Update child
            if ($updateRequest->firstName !== null) {
                $child->setFirstName($updateRequest->firstName);
            }
            if ($updateRequest->lastName !== null) {
                $child->setLastName($updateRequest->lastName);
            }
            if ($updateRequest->dateOfBirth !== null) {
                $child->setDateOfBirth(new \DateTimeImmutable($updateRequest->dateOfBirth));
            }

            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Child updated successfully',
                'data' => $child,
            ], Response::HTTP_OK, [], ['groups' => ['child:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid child ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $child = $this->childRepository->find($id);
            if (!$child) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user has access to this child
            if (!$this->childRepository->canUserAccessChild($this->getUser(), $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            $this->entityManager->remove($child);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Child deleted successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to delete child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // Family Member Management

    #[Route('/{childId}/family-members', name: 'add_family_member', methods: ['POST'])]
    public function addFamilyMember(string $childId, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($childId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid child ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $child = $this->childRepository->find($childId);
            if (!$child) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user has access to this child
            if (!$this->childRepository->canUserAccessChild($this->getUser(), $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Deserialize and validate request
            $addRequest = $this->serializer->deserialize(
                $request->getContent(),
                AddFamilyMemberRequest::class,
                'json'
            );

            $errors = $this->validator->validate($addRequest);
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

            // Find user by email
            $familyMemberUser = $this->userRepository->findOneByEmail($addRequest->email);
            if (!$familyMemberUser) {
                return $this->json([
                    'success' => false,
                    'message' => 'User not found with email: ' . $addRequest->email,
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if already a family member
            foreach ($child->getFamilyMembers() as $existing) {
                if ($existing->getFamilyMember()->getId()->equals($familyMemberUser->getId())) {
                    return $this->json([
                        'success' => false,
                        'message' => 'This user is already a family member of this child',
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            // Create family member relationship
            $familyMember = new ChildFamilyMember();
            $familyMember->setChild($child);
            $familyMember->setFamilyMember($familyMemberUser);
            $familyMember->setRelationship($addRequest->relationship);
            $familyMember->setCanPickup($addRequest->canPickup);
            $familyMember->setIsPrimary(false);

            $this->entityManager->persist($familyMember);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Family member added successfully',
                'data' => $familyMember,
            ], Response::HTTP_CREATED, [], ['groups' => ['child:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to add family member',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{childId}/family-members/{memberId}', name: 'remove_family_member', methods: ['DELETE'])]
    public function removeFamilyMember(string $childId, string $memberId): JsonResponse
    {
        try {
            if (!Uuid::isValid($childId) || !Uuid::isValid($memberId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $child = $this->childRepository->find($childId);
            if (!$child) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user has access to this child
            if (!$this->childRepository->canUserAccessChild($this->getUser(), $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Find the family member relationship
            $familyMemberToRemove = null;
            foreach ($child->getFamilyMembers() as $familyMember) {
                if ($familyMember->getId()->toRfc4122() === $memberId) {
                    $familyMemberToRemove = $familyMember;
                    break;
                }
            }

            if (!$familyMemberToRemove) {
                return $this->json([
                    'success' => false,
                    'message' => 'Family member not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Don't allow removing primary contact if they're the only one
            if ($familyMemberToRemove->isPrimary() && count($child->getFamilyMembers()) === 1) {
                return $this->json([
                    'success' => false,
                    'message' => 'Cannot remove the only family member',
                ], Response::HTTP_BAD_REQUEST);
            }

            $this->entityManager->remove($familyMemberToRemove);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Family member removed successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to remove family member',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

