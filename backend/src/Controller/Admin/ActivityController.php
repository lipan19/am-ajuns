<?php

namespace App\Controller\Admin;

use App\DTO\Admin\CreateActivityRequest;
use App\DTO\Admin\UpdateActivityRequest;
use App\Entity\Activity;
use App\Entity\StaffActivityAssignment;
use App\Repository\ActivityRepository;
use App\Repository\OrganizationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/admin/organizations/{organizationId}/activities', name: 'api_admin_activities_')]
class ActivityController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer,
        private ActivityRepository $activityRepository,
        private OrganizationRepository $organizationRepository,
        private UserRepository $userRepository,
        private int $defaultPageSize,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(string $organizationId, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($organizationId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid organization ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if organization exists
            $organization = $this->organizationRepository->find($organizationId);
            if (!$organization) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user can access this organization
            if (!$this->organizationRepository->canUserAccessOrganization($this->getUser(), $organization)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Get pagination parameters
            $page = max(1, (int) $request->query->get('page', 1));
            $pageSize = max(1, min(100, (int) $request->query->get('pageSize', $this->defaultPageSize)));

            // Get paginated activities
            $result = $this->activityRepository->findByOrganizationPaginated($organizationId, $page, $pageSize);

            return $this->json([
                'success' => true,
                'data' => $result['items'],
                'pagination' => [
                    'page' => $result['page'],
                    'pageSize' => $result['pageSize'],
                    'total' => $result['total'],
                    'totalPages' => $result['totalPages'],
                ],
            ], Response::HTTP_OK, [], ['groups' => ['activity:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch activities',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(string $organizationId, string $id): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($id);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if activity belongs to the specified organization
            if ($activity->getOrganization()->getId()->toRfc4122() !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity does not belong to this organization',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if user can access this activity
            if (!$this->isGranted('VIEW', $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            return $this->json([
                'success' => true,
                'data' => $activity,
            ], Response::HTTP_OK, [], ['groups' => ['activity:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch activity',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(string $organizationId, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($organizationId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid organization ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if organization exists
            $organization = $this->organizationRepository->find($organizationId);
            if (!$organization) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if user can access this organization
            if (!$this->organizationRepository->canUserAccessOrganization($this->getUser(), $organization)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Deserialize and validate request
            $createRequest = $this->serializer->deserialize(
                $request->getContent(),
                CreateActivityRequest::class,
                'json'
            );

            // Ensure organizationId matches the route parameter
            if ($createRequest->organizationId !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Organization ID mismatch',
                ], Response::HTTP_BAD_REQUEST);
            }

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

            // Create activity
            $activity = new Activity();
            $activity->setName($createRequest->name);
            $activity->setDescription($createRequest->description);
            $activity->setLocation($createRequest->location);
            $activity->setOrganization($organization);
            $activity->setSchedule($createRequest->schedule);
            $activity->setPickupTimes($createRequest->pickupTimes);
            $activity->setIsActive($createRequest->isActive);

            $this->activityRepository->save($activity, true);

            return $this->json([
                'success' => true,
                'message' => 'Activity created successfully',
                'data' => $activity,
            ], Response::HTTP_CREATED, [], ['groups' => ['activity:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create activity',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(string $organizationId, string $id, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($id);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if activity belongs to the specified organization
            if ($activity->getOrganization()->getId()->toRfc4122() !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity does not belong to this organization',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if user can edit this activity
            if (!$this->isGranted('EDIT', $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Deserialize and validate request
            $updateRequest = $this->serializer->deserialize(
                $request->getContent(),
                UpdateActivityRequest::class,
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

            // Update activity
            if ($updateRequest->name !== null) {
                $activity->setName($updateRequest->name);
            }
            if ($updateRequest->description !== null) {
                $activity->setDescription($updateRequest->description);
            }
            if ($updateRequest->location !== null) {
                $activity->setLocation($updateRequest->location);
            }
            if ($updateRequest->schedule !== null) {
                $activity->setSchedule($updateRequest->schedule);
            }
            if ($updateRequest->pickupTimes !== null) {
                $activity->setPickupTimes($updateRequest->pickupTimes);
            }
            if ($updateRequest->isActive !== null) {
                $activity->setIsActive($updateRequest->isActive);
            }

            $this->activityRepository->save($activity, true);

            return $this->json([
                'success' => true,
                'message' => 'Activity updated successfully',
                'data' => $activity,
            ], Response::HTTP_OK, [], ['groups' => ['activity:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to update activity',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $organizationId, string $id): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($id);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if activity belongs to the specified organization
            if ($activity->getOrganization()->getId()->toRfc4122() !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity does not belong to this organization',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if user can delete this activity
            if (!$this->isGranted('DELETE', $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            $this->activityRepository->remove($activity, true);

            return $this->json([
                'success' => true,
                'message' => 'Activity deleted successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to delete activity',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}/staff', name: 'assign_staff', methods: ['POST'])]
    public function assignStaff(string $organizationId, string $id, Request $request): JsonResponse
    {
        try {
            if (!Uuid::isValid($id)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($id);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if activity belongs to the specified organization
            if ($activity->getOrganization()->getId()->toRfc4122() !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity does not belong to this organization',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if user can edit this activity
            if (!$this->isGranted('EDIT', $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            $data = json_decode($request->getContent(), true);
            $staffIds = $data['staffIds'] ?? [];

            if (!is_array($staffIds) || empty($staffIds)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Staff IDs are required',
                ], Response::HTTP_BAD_REQUEST);
            }

            $assignedCount = 0;
            foreach ($staffIds as $staffId) {
                if (!Uuid::isValid($staffId)) {
                    continue;
                }

                $staff = $this->userRepository->find($staffId);
                if (!$staff || !in_array('ROLE_STAFF', $staff->getRoles())) {
                    continue;
                }

                // Check if already assigned
                $alreadyAssigned = false;
                foreach ($activity->getStaffAssignments() as $assignment) {
                    if ($assignment->getStaff()->getId()->equals($staff->getId())) {
                        $alreadyAssigned = true;
                        break;
                    }
                }

                if (!$alreadyAssigned) {
                    $assignment = new StaffActivityAssignment();
                    $assignment->setStaff($staff);
                    $assignment->setActivity($activity);
                    $this->entityManager->persist($assignment);
                    $assignedCount++;
                }
            }

            if ($assignedCount > 0) {
                $this->entityManager->flush();
            }

            return $this->json([
                'success' => true,
                'message' => "$assignedCount staff member(s) assigned successfully",
                'data' => $activity,
            ], Response::HTTP_OK, [], ['groups' => ['activity:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to assign staff',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}/staff/{staffId}', name: 'remove_staff', methods: ['DELETE'])]
    public function removeStaff(string $organizationId, string $id, string $staffId): JsonResponse
    {
        try {
            if (!Uuid::isValid($id) || !Uuid::isValid($staffId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($id);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if activity belongs to the specified organization
            if ($activity->getOrganization()->getId()->toRfc4122() !== $organizationId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity does not belong to this organization',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if user can edit this activity
            if (!$this->isGranted('EDIT', $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            // Find and remove the assignment
            $removed = false;
            foreach ($activity->getStaffAssignments() as $assignment) {
                if ($assignment->getStaff()->getId()->toRfc4122() === $staffId) {
                    $this->entityManager->remove($assignment);
                    $removed = true;
                    break;
                }
            }

            if ($removed) {
                $this->entityManager->flush();
                return $this->json([
                    'success' => true,
                    'message' => 'Staff member removed successfully',
                ]);
            } else {
                return $this->json([
                    'success' => false,
                    'message' => 'Staff member not assigned to this activity',
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to remove staff',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

