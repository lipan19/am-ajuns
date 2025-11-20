<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/users', name: 'api_admin_users_')]
class UserController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    /**
     * Search for users with admin roles (ROLE_ADMIN or ROLE_ORGANIZATION_ADMIN)
     * Used for selecting organization administrators
     */
    #[Route('/search-admins', name: 'search_admins', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function searchAdmins(Request $request): JsonResponse
    {
        try {
            $query = $request->query->get('q', '');
            
            // Get all users with admin roles
            $users = $this->userRepository->findAdminUsers($query);

            $result = array_map(function ($user) {
                return [
                    'id' => $user->getId()->toRfc4122(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'fullName' => $user->getFullName(),
                    'roles' => $user->getRoles(),
                ];
            }, $users);

            return $this->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to search admin users',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

