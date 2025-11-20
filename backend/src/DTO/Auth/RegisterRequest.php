<?php

namespace App\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

class RegisterRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 4096)]
    public string $password;

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public string $firstName;

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public string $lastName;

    #[Assert\Length(max: 20)]
    public ?string $phone = null;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['en', 'ro'])]
    public string $locale = 'en';

    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['ROLE_PARENT', 'ROLE_STAFF', 'ROLE_ORGANIZATION_ADMIN'])]
    public string $role = 'ROLE_PARENT';
}
