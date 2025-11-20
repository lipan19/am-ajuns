<?php

namespace App\DTO\Parent;

use Symfony\Component\Validator\Constraints as Assert;

class CreateChildRequest
{
    #[Assert\NotBlank(message: 'First name is required')]
    #[Assert\Length(max: 100, maxMessage: 'First name cannot be longer than {{ limit }} characters')]
    public string $firstName;

    #[Assert\NotBlank(message: 'Last name is required')]
    #[Assert\Length(max: 100, maxMessage: 'Last name cannot be longer than {{ limit }} characters')]
    public string $lastName;

    #[Assert\NotBlank(message: 'Date of birth is required')]
    #[Assert\Date(message: 'Invalid date format')]
    public string $dateOfBirth; // Will be converted to DateTimeImmutable
}

