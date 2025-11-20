<?php

namespace App\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

class ResetPasswordRequest
{
    #[Assert\NotBlank(message: 'Token is required')]
    public string $token;

    #[Assert\NotBlank(message: 'Password is required')]
    #[Assert\Length(
        min: 6,
        max: 255,
        minMessage: 'Password must be at least {{ limit }} characters long'
    )]
    public string $password;
}

