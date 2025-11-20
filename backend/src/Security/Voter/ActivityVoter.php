<?php

namespace App\Security\Voter;

use App\Entity\Activity;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ActivityVoter extends Voter
{
    public const VIEW = 'VIEW';
    public const EDIT = 'EDIT';
    public const DELETE = 'DELETE';

    public function __construct(
        private Security $security,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        // Only vote on Activity objects
        if (!$subject instanceof Activity) {
            return false;
        }

        // Only vote on the supported attributes
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE]);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // User must be logged in
        if (!$user instanceof User) {
            return false;
        }

        // General admins (ROLE_ADMIN) have full access to all activities
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        /** @var Activity $activity */
        $activity = $subject;

        // Organization admins can only access activities from their own organizations
        if ($this->security->isGranted('ROLE_ORGANIZATION_ADMIN')) {
            $organization = $activity->getOrganization();
            if ($organization && $organization->getAdmin()->getId()->equals($user->getId())) {
                return true;
            }
        }

        // Deny access by default
        return false;
    }
}

