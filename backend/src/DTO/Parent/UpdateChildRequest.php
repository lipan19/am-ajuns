<?php

namespace App\DTO\Parent;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateChildRequest
{
    #[Assert\Length(max: 100, maxMessage: 'First name cannot be longer than {{ limit }} characters')]
    public ?string $firstName = null;

    #[Assert\Length(max: 100, maxMessage: 'Last name cannot be longer than {{ limit }} characters')]
    public ?string $lastName = null;

    #[Assert\Date(message: 'Invalid date format')]
    public ?string $dateOfBirth = null; // Will be converted to DateTimeImmutable
}

