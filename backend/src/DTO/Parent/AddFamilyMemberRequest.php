<?php

namespace App\DTO\Parent;

use App\Entity\ChildFamilyMember;
use Symfony\Component\Validator\Constraints as Assert;

class AddFamilyMemberRequest
{
    #[Assert\NotBlank(message: 'Email is required')]
    #[Assert\Email(message: 'Invalid email address')]
    public string $email;

    #[Assert\NotBlank(message: 'Relationship is required')]
    #[Assert\Choice(
        choices: ChildFamilyMember::RELATIONSHIPS,
        message: 'Invalid relationship type'
    )]
    public string $relationship;

    public bool $canPickup = true;
}

