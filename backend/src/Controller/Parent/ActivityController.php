<?php

namespace App\Controller\Parent;

use App\Entity\Child;
use App\Repository\ActivityRepository;
use App\Repository\ChildRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/api/activities', name: 'api_activities_')]
class ActivityController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ActivityRepository $activityRepository,
        private ChildRepository $childRepository,
    ) {
    }

    /**
     * Public activity view - for shareable links
     * Authenticated users only
     * 
     * Role-based access:
     * - ADMIN/STAFF: See all children and all staff
     * - PARENT: See only their own children and all staff
     */
    #[Route('/{id}/view', name: 'view', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function view(string $id): JsonResponse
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

            /** @var \App\Entity\User $user */
            $user = $this->getUser();
            $userRoles = $user->getRoles();

            // Determine if user is admin or staff (can see all children)
            $canSeeAllChildren = in_array('ROLE_ADMIN', $userRoles) || 
                                  in_array('ROLE_STAFF', $userRoles) ||
                                  in_array('ROLE_ORGANIZATION_ADMIN', $userRoles);

            // Serialize activity with children and staff
            $activityData = $this->json(
                $activity,
                Response::HTTP_OK,
                [],
                ['groups' => ['activity:read']]
            );

            $decodedActivity = json_decode($activityData->getContent(), true);

            // Filter children if parent
            if (!$canSeeAllChildren && in_array('ROLE_PARENT', $userRoles)) {
                // Get parent's children IDs
                $parentChildren = $this->childRepository->findByFamilyMember($user);
                $parentChildrenIds = array_map(fn($child) => $child->getId()->toRfc4122(), $parentChildren);

                // Filter activity children to only include parent's children
                if (isset($decodedActivity['children'])) {
                    $decodedActivity['children'] = array_filter(
                        $decodedActivity['children'],
                        fn($child) => in_array($child['id'], $parentChildrenIds)
                    );
                    // Re-index array
                    $decodedActivity['children'] = array_values($decodedActivity['children']);
                }
            }

            // Add user role info for frontend to handle display
            $decodedActivity['userRole'] = $canSeeAllChildren ? 'admin_or_staff' : 'parent';

            return $this->json([
                'success' => true,
                'data' => $decodedActivity,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to fetch activity',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Enroll a child in an activity
     * Parent only
     */
    #[Route('/{activityId}/enroll', name: 'enroll_child', methods: ['POST'])]
    #[IsGranted('ROLE_PARENT')]
    public function enrollChild(string $activityId, Request $request): JsonResponse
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

            $data = json_decode($request->getContent(), true);
            $childId = $data['childId'] ?? null;

            if (!$childId || !Uuid::isValid($childId)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Valid child ID is required',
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

            // Check if already enrolled
            if ($activity->getChildren()->contains($child)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Child is already enrolled in this activity',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Enroll child
            $activity->addChild($child);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Child enrolled successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to enroll child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Unenroll a child from an activity
     * Parent only
     */
    #[Route('/{activityId}/children/{childId}', name: 'unenroll_child', methods: ['DELETE'])]
    #[IsGranted('ROLE_PARENT')]
    public function unenrollChild(string $activityId, string $childId): JsonResponse
    {
        try {
            if (!Uuid::isValid($activityId) || !Uuid::isValid($childId)) {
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

            // Unenroll child
            $activity->removeChild($child);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Child unenrolled successfully',
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to unenroll child',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

