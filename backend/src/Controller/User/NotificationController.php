<?php

namespace App\Controller\User;

use App\Service\OneSignalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/user/notifications', name: 'api_user_notifications_')]
#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OneSignalService $oneSignalService
    ) {
    }

    /**
     * Register or update OneSignal player ID for the current user
     */
    #[Route('/register-device', name: 'register_device', methods: ['POST'])]
    public function registerDevice(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['playerId']) || empty($data['playerId'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Player ID is required',
            ], Response::HTTP_BAD_REQUEST);
        }

        $playerId = $data['playerId'];
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        try {
            // Register device with OneSignal, linking it to the user's UUID
            $this->oneSignalService->registerDevice(
                $playerId,
                (string) $user->getId(),
                [
                    'role' => implode(',', $user->getRoles()),
                    'locale' => $user->getLocale(),
                    'user_name' => $user->getFullName(),
                ]
            );

            // Store player ID in user record
            $user->setOneSignalPlayerId($playerId);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Device registered successfully',
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to register device: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Unregister OneSignal player ID for the current user
     */
    #[Route('/unregister-device', name: 'unregister_device', methods: ['POST'])]
    public function unregisterDevice(): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $playerId = $user->getOneSignalPlayerId();

        if (!$playerId) {
            return new JsonResponse([
                'success' => false,
                'message' => 'No device registered',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Remove device from OneSignal
            $this->oneSignalService->unregisterDevice($playerId);

            // Remove player ID from user record
            $user->setOneSignalPlayerId(null);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Device unregistered successfully',
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to unregister device: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get current notification status
     */
    #[Route('/status', name: 'status', methods: ['GET'])]
    public function getStatus(): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        return new JsonResponse([
            'success' => true,
            'data' => [
                'isRegistered' => $user->getOneSignalPlayerId() !== null,
                'playerId' => $user->getOneSignalPlayerId(),
            ],
        ]);
    }
}
