<?php

namespace App\Controller\Staff;

use App\Repository\ActivityRepository;
use App\Repository\PickupRequestRepository;
use App\Repository\StaffActivityAssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/api/staff/activities/{activityId}/pickup', name: 'api_staff_pickup_')]
#[IsGranted('ROLE_STAFF')]
class PickupController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ActivityRepository $activityRepository,
        private PickupRequestRepository $pickupRequestRepository,
        private StaffActivityAssignmentRepository $staffActivityAssignmentRepository,
    ) {
    }

    /**
     * Get today's pickup requests for an activity
     */
    #[Route('/requests', name: 'requests', methods: ['GET'])]
    public function getRequests(string $activityId): JsonResponse
    {
        try {
            if (!Uuid::isValid($activityId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($activityId);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Check if staff is assigned to this activity
            $assignment = $this->staffActivityAssignmentRepository->findOneBy([
                'activity' => $activity,
                'staff' => $user,
            ]);

            if (!$assignment) {
                return $this->json([
                    'success' => false,
                    'message' => 'You are not assigned to this activity',
                ], Response::HTTP_FORBIDDEN);
            }

            $requests = $this->pickupRequestRepository->findTodayByActivity($activity);

            return $this->json([
                'success' => true,
                'data' => $requests,
            ], Response::HTTP_OK, [], ['groups' => ['pickup:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch pickup requests',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Subscribe to notifications for an activity
     */
    #[Route('/subscribe', name: 'subscribe', methods: ['POST'])]
    public function subscribe(string $activityId): JsonResponse
    {
        try {
            if (!Uuid::isValid($activityId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($activityId);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Find assignment
            $assignment = $this->staffActivityAssignmentRepository->findOneBy([
                'activity' => $activity,
                'staff' => $user,
            ]);

            if (!$assignment) {
                return $this->json([
                    'success' => false,
                    'message' => 'You are not assigned to this activity',
                ], Response::HTTP_FORBIDDEN);
            }

            $assignment->setNotificationsEnabled(true);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Notifications enabled successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to enable notifications',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Unsubscribe from notifications for an activity
     */
    #[Route('/unsubscribe', name: 'unsubscribe', methods: ['POST'])]
    public function unsubscribe(string $activityId): JsonResponse
    {
        try {
            if (!Uuid::isValid($activityId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid activity ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($activityId);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Find assignment
            $assignment = $this->staffActivityAssignmentRepository->findOneBy([
                'activity' => $activity,
                'staff' => $user,
            ]);

            if (!$assignment) {
                return $this->json([
                    'success' => false,
                    'message' => 'You are not assigned to this activity',
                ], Response::HTTP_FORBIDDEN);
            }

            $assignment->setNotificationsEnabled(false);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Notifications disabled successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to disable notifications',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Acknowledge/Complete a pickup request
     */
    #[Route('/requests/{requestId}/acknowledge', name: 'acknowledge', methods: ['POST'])]
    public function acknowledgeRequest(string $activityId, string $requestId): JsonResponse
    {
        try {
            if (!Uuid::isValid($activityId) || !Uuid::isValid($requestId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid ID',
                ], Response::HTTP_BAD_REQUEST);
            }

            $activity = $this->activityRepository->find($activityId);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Check if staff is assigned to this activity
            $assignment = $this->staffActivityAssignmentRepository->findOneBy([
                'activity' => $activity,
                'staff' => $user,
            ]);

            if (!$assignment) {
                return $this->json([
                    'success' => false,
                    'message' => 'You are not assigned to this activity',
                ], Response::HTTP_FORBIDDEN);
            }

            $pickupRequest = $this->pickupRequestRepository->find($requestId);
            if (!$pickupRequest) {
                return $this->json([
                    'success' => false,
                    'message' => 'Pickup request not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Verify the request is for this activity
            if ($pickupRequest->getActivity()->getId()->toRfc4122() !== $activityId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Pickup request does not belong to this activity',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Mark as completed
            $pickupRequest->setStatus('completed');
            $pickupRequest->setCompletedAt(new \DateTimeImmutable());
            $pickupRequest->setCompletedBy($user);

            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Pickup request acknowledged successfully',
                'data' => $pickupRequest,
            ], Response::HTTP_OK, [], ['groups' => ['pickup:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to acknowledge pickup request',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

