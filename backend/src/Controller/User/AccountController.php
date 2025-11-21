<?php

namespace App\Controller\User;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/user', name: 'api_user_')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    /**
     * Update user profile information
     */
    #[Route('/profile', name: 'update_profile', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        // Validate required fields
        if (empty($data['firstName']) || empty($data['lastName']) || empty($data['email'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'First name, last name, and email are required',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Check if email is already taken by another user
        if ($data['email'] !== $user->getEmail()) {
            $existingUser = $this->em->getRepository(\App\Entity\User::class)
                ->findOneBy(['email' => $data['email']]);

            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'This email is already registered',
                ], Response::HTTP_CONFLICT);
            }
        }

        // Update user fields
        $user->setFirstName(trim($data['firstName']));
        $user->setLastName(trim($data['lastName']));
        $user->setEmail(trim($data['email']));

        // Update phone number if provided (nullable field)
        if (isset($data['phoneNumber'])) {
            $user->setPhone($data['phoneNumber'] ? trim($data['phoneNumber']) : null);
        }

        // Update locale if provided (must be 'en' or 'ro')
        if (isset($data['locale']) && \in_array($data['locale'], ['en', 'ro'], true)) {
            $user->setLocale($data['locale']);
        }

        // Validate entity
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }

            return new JsonResponse([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errorMessages,
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->em->flush();

            // Return updated user data
            $userData = json_decode(
                $this->serializer->serialize($user, 'json', ['groups' => ['user:read']]),
                true
            );

            // Add computed fields
            $userData['fullName'] = $user->getFullName();
            $userData['phoneNumber'] = $user->getPhone();

            return new JsonResponse($userData);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Change user password
     */
    #[Route('/change-password', name: 'change_password', methods: ['PUT'])]
    public function changePassword(Request $request): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        // Validate required fields
        if (empty($data['currentPassword']) || empty($data['newPassword'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Current password and new password are required',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Validate current password
        if (!$this->passwordHasher->isPasswordValid($user, $data['currentPassword'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Current password is incorrect',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Validate new password length
        if (strlen($data['newPassword']) < 6) {
            return new JsonResponse([
                'success' => false,
                'message' => 'New password must be at least 6 characters long',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Hash and set new password
            $hashedPassword = $this->passwordHasher->hashPassword($user, $data['newPassword']);
            $user->setPassword($hashedPassword);

            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to change password: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
