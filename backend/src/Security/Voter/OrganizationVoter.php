<?php

namespace App\Security\Voter;

use App\Entity\Organization;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class OrganizationVoter extends Voter
{
    public const VIEW = 'ORGANIZATION_VIEW';
    public const EDIT = 'ORGANIZATION_EDIT';
    public const DELETE = 'ORGANIZATION_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Organization;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // User must be logged in
        if (!$user instanceof User) {
            return false;
        }

        /** @var Organization $organization */
        $organization = $subject;

        // General admins (ROLE_ADMIN) can do everything
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        // Organization admins can only manage their own organizations
        if (in_array('ROLE_ORGANIZATION_ADMIN', $user->getRoles())) {
            return match($attribute) {
                self::VIEW, self::EDIT, self::DELETE => $this->canManage($organization, $user),
                default => false,
            };
        }

        return false;
    }

    private function canManage(Organization $organization, User $user): bool
    {
        // User must be the admin of this organization
        return $organization->getAdmin()->getId() === $user->getId();
    }
}

