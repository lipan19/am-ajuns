<?php

namespace App\Controller\Staff;

use App\Repository\ActivityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/staff/activities', name: 'api_staff_activities_')]
#[IsGranted('ROLE_STAFF')]
class StaffActivityController extends AbstractController
{
    public function __construct(
        private ActivityRepository $activityRepository,
        private int $defaultPageSize = 20,
    ) {
    }

    /**
     * Get all activities assigned to the current staff member (paginated)
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try {
            /** @var \App\Entity\User $user */
            $user = $this->getUser();

            $page = $request->query->getInt('page', 1);
            $pageSize = $request->query->getInt('pageSize', $this->defaultPageSize);

            // Clamp page size between 1 and 100
            $pageSize = max(1, min(100, $pageSize));

            $paginatedData = $this->activityRepository->findByStaffMemberPaginated(
                $user,
                $page,
                $pageSize
            );

            return $this->json([
                'success' => true,
                'data' => $paginatedData['items'],
                'pagination' => [
                    'total' => $paginatedData['total'],
                    'page' => $paginatedData['page'],
                    'pageSize' => $paginatedData['pageSize'],
                    'totalPages' => $paginatedData['totalPages'],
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
}

