<?php

namespace App\DTO\Admin;

use Symfony\Component\Validator\Constraints as Assert;

class CreateActivityRequest
{
    #[Assert\NotBlank(message: 'Activity name is required')]
    #[Assert\Length(max: 255, maxMessage: 'Activity name cannot be longer than {{ limit }} characters')]
    public string $name;

    public ?string $description = null;

    #[Assert\Length(max: 255, maxMessage: 'Location cannot be longer than {{ limit }} characters')]
    public ?string $location = null;

    #[Assert\NotBlank(message: 'Organization ID is required')]
    #[Assert\Uuid(message: 'Invalid organization ID format')]
    public string $organizationId;

    public ?array $schedule = null;

    public ?array $pickupTimes = null;

    public bool $isActive = true;
}

