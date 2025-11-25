<?php

namespace App\Controller\Parent;

use App\Entity\PickupRequest;
use App\Repository\ActivityRepository;
use App\Repository\ChildRepository;
use App\Repository\PickupRequestRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/api/parent/pickup', name: 'api_parent_pickup_')]
#[IsGranted('ROLE_PARENT')]
class PickupController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ChildRepository $childRepository,
        private ActivityRepository $activityRepository,
        private PickupRequestRepository $pickupRequestRepository,
        private NotificationService $notificationService,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Get today's activities for all my children
     */
    #[Route('/today-activities', name: 'today_activities', methods: ['GET'])]
    public function todayActivities(): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            // Get all my children
            $children = $this->childRepository->findByFamilyMember($user);

            $result = [];
            $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Bucharest'));

            foreach ($children as $child) {
                foreach ($child->getActivities() as $activity) {
                    // Skip activities that are not active
                    if (!$activity->isActive()) {
                        continue;
                    }

                    $isWithinPickupTime = $activity->isWithinPickupTime($now);
                    $hasUpcomingPickupTime = $activity->hasUpcomingPickupTimeToday($now);

                    // Skip activities that don't have pickup time today (neither current nor upcoming)
                    if (!$isWithinPickupTime && !$hasUpcomingPickupTime) {
                        continue;
                    }

                    // Check if pickup already requested today
                    $pickupRequest = $this->pickupRequestRepository->findTodayByChildAndActivity($child, $activity);

                    $result[] = [
                        'child' => [
                            'id' => $child->getId()->toRfc4122(),
                            'firstName' => $child->getFirstName(),
                            'lastName' => $child->getLastName(),
                        ],
                        'activity' => [
                            'id' => $activity->getId()->toRfc4122(),
                            'name' => $activity->getName(),
                            'location' => $activity->getLocation(),
                            'organization' => [
                                'id' => $activity->getOrganization()->getId()->toRfc4122(),
                                'name' => $activity->getOrganization()->getName(),
                            ],
                        ],
                        'pickupRequested' => $pickupRequest !== null,
                        'pickupStatus' => $pickupRequest?->getStatus(),
                        'isAvailableNow' => $isWithinPickupTime,
                    ];
                }
            }

            return $this->json([
                'success' => true,
                'data' => $result,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch today\'s activities',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Request pickup for a child
     */
    #[Route('/request', name: 'request', methods: ['POST'])]
    public function requestPickup(Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            $data = json_decode($request->getContent(), true);
            $childId = $data['childId'] ?? null;
            $activityId = $data['activityId'] ?? null;

            if (!$childId || !Uuid::isValid($childId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Valid child ID is required',
                ], Response::HTTP_BAD_REQUEST);
            }

            if (!$activityId || !Uuid::isValid($activityId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Valid activity ID is required',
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
            if (!$this->childRepository->canUserAccessChild($user, $child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Access denied',
                ], Response::HTTP_FORBIDDEN);
            }

            $activity = $this->activityRepository->find($activityId);
            if (!$activity) {
                return $this->json([
                    'success' => false,
                    'message' => 'Activity not found',
                ], Response::HTTP_NOT_FOUND);
            }

            // Check if child is enrolled in activity
            if (!$activity->getChildren()->contains($child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child is not enrolled in this activity',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Check if already requested today
            if ($this->pickupRequestRepository->existsForToday($child, $activity)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Pickup already requested for today',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Create pickup request
            $pickupRequest = new PickupRequest();
            $pickupRequest->setChild($child);
            $pickupRequest->setActivity($activity);
            $pickupRequest->setRequestedBy($user);

            $this->entityManager->persist($pickupRequest);
            $this->entityManager->flush();

            // Send notifications to staff
            try {
                $notifiedCount = $this->notificationService->notifyStaffAboutPickup($pickupRequest);
                $this->logger->info('Pickup notifications sent', [
                    'pickup_request_id' => $pickupRequest->getId(),
                    'notified_count' => $notifiedCount,
                ]);
            } catch (\Exception $e) {
                // Log error but don't fail the request
                $this->logger->error('Failed to send pickup notifications', [
                    'error' => $e->getMessage(),
                    'pickup_request_id' => $pickupRequest->getId(),
                ]);
            }

            return $this->json([
                'success' => true,
                'message' => 'Pickup request created successfully',
                'data' => $pickupRequest,
            ], Response::HTTP_CREATED, [], ['groups' => ['pickup:read']]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create pickup request',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get my pickup requests for today
     */
    #[Route('/my-requests', name: 'my_requests', methods: ['GET'])]
    public function myRequests(): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            $requests = $this->pickupRequestRepository->findTodayByParent($user);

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
}

