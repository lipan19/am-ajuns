<?php

namespace App\Controller\Auth;

use App\DTO\Auth\ForgotPasswordRequest;
use App\DTO\Auth\LoginRequest;
use App\DTO\Auth\RegisterRequest;
use App\DTO\Auth\ResetPasswordRequest;
use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\UserRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

#[Route('/api/auth', name: 'api_auth_')]
class AuthController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer,
        private UserRepository $userRepository,
        private JWTTokenManagerInterface $jwtManager,
        private PasswordResetTokenRepository $passwordResetTokenRepository,
        private EmailService $emailService,
    ) {
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            /** @var LoginRequest $loginRequest */
            $loginRequest = $this->serializer->deserialize(
                $request->getContent(),
                LoginRequest::class,
                'json'
            );

            // Validate the DTO
            $errors = $this->validator->validate($loginRequest);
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
            $user = $this->userRepository->findOneByEmail($loginRequest->email);
            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Check if user is active
            if (!$user->isActive()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Account is not active',
                ], Response::HTTP_FORBIDDEN);
            }

            // Verify password
            if (!$this->passwordHasher->isPasswordValid($user, $loginRequest->password)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Generate JWT token
            $token = $this->jwtManager->create($user);

            return $this->json([
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user->getId()->toRfc4122(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'fullName' => $user->getFullName(),
                    'phone' => $user->getPhone(),
                    'locale' => $user->getLocale(),
                    'roles' => $user->getRoles(),
                ],
                'token' => $token,
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Login failed: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        try {
            /** @var RegisterRequest $registerRequest */
            $registerRequest = $this->serializer->deserialize(
                $request->getContent(),
                RegisterRequest::class,
                'json'
            );

            // Validate the DTO
            $errors = $this->validator->validate($registerRequest);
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

            // Additional security check: prevent ADMIN role registration
            if ($registerRequest->role === 'ROLE_ADMIN' ||
                !in_array($registerRequest->role, ['ROLE_PARENT', 'ROLE_STAFF', 'ROLE_ORGANIZATION_ADMIN'])) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid role. Only PARENT, STAFF and ORGANIZATION_ADMIN roles can be registered.',
                ], Response::HTTP_FORBIDDEN);
            }

            // Check if email already exists
            if ($this->userRepository->findOneByEmail($registerRequest->email)) {
                return $this->json([
                    'success' => false,
                    'message' => 'This email is already registered',
                ], Response::HTTP_CONFLICT);
            }

            // Create new user
            $user = new User();
            $user->setEmail($registerRequest->email);
            $user->setFirstName($registerRequest->firstName);
            $user->setLastName($registerRequest->lastName);
            $user->setPhone($registerRequest->phone);
            $user->setLocale($registerRequest->locale);
            $user->setRoles([$registerRequest->role]);

            // Hash the password
            $hashedPassword = $this->passwordHasher->hashPassword(
                $user,
                $registerRequest->password
            );
            $user->setPassword($hashedPassword);

            // Persist the user
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            // Generate JWT token
            $token = $this->jwtManager->create($user);

            return $this->json([
                'success' => true,
                'message' => 'User registered successfully',
                'user' => [
                    'id' => $user->getId()->toRfc4122(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'phone' => $user->getPhone(),
                    'locale' => $user->getLocale(),
                    'roles' => $user->getRoles(),
                ],
                'token' => $token,
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json([
            'success' => true,
            'user' => [
                'id' => $user->getId()->toRfc4122(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'fullName' => $user->getFullName(),
                'phone' => $user->getPhone(),
                'locale' => $user->getLocale(),
                'roles' => $user->getRoles(),
                'isActive' => $user->isActive(),
                'createdAt' => $user->getCreatedAt()->format('c'),
            ],
        ]);
    }

    #[Route('/logout', name: 'logout', methods: ['POST'])]
    public function logout(): JsonResponse
    {
        // JWT is stateless, so logout is handled client-side by removing the token
        return $this->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    #[Route('/renew-token', name: 'renew_token', methods: ['POST'])]
    public function renewToken(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Check if user is still active
        if (!$user->isActive()) {
            return $this->json([
                'success' => false,
                'message' => 'Account is not active',
            ], Response::HTTP_FORBIDDEN);
        }

        // Generate new JWT token with fresh 7-day expiry
        $token = $this->jwtManager->create($user);

        return $this->json([
            'success' => true,
            'message' => 'Token renewed successfully',
            'token' => $token,
        ]);
    }

    #[Route('/forgot-password', name: 'forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            /** @var ForgotPasswordRequest $forgotPasswordRequest */
            $forgotPasswordRequest = $this->serializer->deserialize(
                $request->getContent(),
                ForgotPasswordRequest::class,
                'json'
            );

            // Validate the DTO
            $errors = $this->validator->validate($forgotPasswordRequest);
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
            $user = $this->userRepository->findOneByEmail($forgotPasswordRequest->email);
            
            // Always return success to prevent email enumeration
            if (!$user) {
                return $this->json([
                    'success' => true,
                    'message' => 'If an account exists with that email, a password reset link has been sent.',
                ]);
            }

            // Delete any existing tokens for this user
            $this->passwordResetTokenRepository->deleteUserTokens($user);

            // Create new reset token
            $resetToken = new PasswordResetToken();
            $resetToken->setUser($user);

            $this->entityManager->persist($resetToken);
            $this->entityManager->flush();

            // Send email
            $this->emailService->sendPasswordResetEmail($resetToken);

            return $this->json([
                'success' => true,
                'message' => 'If an account exists with that email, a password reset link has been sent.',
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to process password reset request: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/validate-reset-token', name: 'validate_reset_token', methods: ['GET'])]
    public function validateResetToken(Request $request): JsonResponse
    {
        $token = $request->query->get('token');
        
        if (!$token) {
            return $this->json([
                'success' => false,
                'valid' => false,
                'message' => 'Token is required',
            ], Response::HTTP_BAD_REQUEST);
        }

        $resetToken = $this->passwordResetTokenRepository->findValidToken($token);
        
        if (!$resetToken) {
            return $this->json([
                'success' => true,
                'valid' => false,
                'message' => 'Invalid or expired reset token',
            ]);
        }

        return $this->json([
            'success' => true,
            'valid' => true,
            'message' => 'Token is valid',
        ]);
    }

    #[Route('/reset-password', name: 'reset_password', methods: ['POST'])]
    public function resetPassword(Request $request): JsonResponse
    {
        try {
            /** @var ResetPasswordRequest $resetPasswordRequest */
            $resetPasswordRequest = $this->serializer->deserialize(
                $request->getContent(),
                ResetPasswordRequest::class,
                'json'
            );

            // Validate the DTO
            $errors = $this->validator->validate($resetPasswordRequest);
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

            // Find and validate token
            $resetToken = $this->passwordResetTokenRepository->findValidToken($resetPasswordRequest->token);
            
            if (!$resetToken) {
                return $this->json([
                    'success' => false,
                    'message' => 'Invalid or expired reset token',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Get user and update password
            $user = $resetToken->getUser();
            $hashedPassword = $this->passwordHasher->hashPassword(
                $user,
                $resetPasswordRequest->password
            );
            $user->setPassword($hashedPassword);

            // Delete the token (one-time use)
            $this->entityManager->remove($resetToken);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Password has been reset successfully. You can now login with your new password.',
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to reset password: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
