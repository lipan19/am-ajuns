<?php

namespace App\DTO\Admin;

use Symfony\Component\Validator\Constraints as Assert;

class CreateOrganizationRequest
{
    #[Assert\NotBlank(message: 'Name is required')]
    #[Assert\Length(min: 2, max: 255)]
    public string $name;

    #[Assert\Length(max: 1000)]
    public ?string $address = null;

    #[Assert\Length(max: 50)]
    #[Assert\Regex(
        pattern: '/^[\d\s\-\+\(\)]+$/',
        message: 'Phone number can only contain digits, spaces, and +-()'
    )]
    public ?string $phone = null;

    #[Assert\Email(message: 'Invalid email address')]
    #[Assert\Length(max: 255)]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Admin user ID is required')]
    #[Assert\Uuid(message: 'Invalid admin user ID format')]
    public string $adminId;
}

