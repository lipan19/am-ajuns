<?php

namespace App\DTO\Admin;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateActivityRequest
{
    #[Assert\Length(max: 255, maxMessage: 'Activity name cannot be longer than {{ limit }} characters')]
    public ?string $name = null;

    public ?string $description = null;

    #[Assert\Length(max: 255, maxMessage: 'Location cannot be longer than {{ limit }} characters')]
    public ?string $location = null;

    public ?array $schedule = null;

    public ?array $pickupTimes = null;

    public ?bool $isActive = null;
}

