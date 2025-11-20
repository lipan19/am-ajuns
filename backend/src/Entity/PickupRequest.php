<?php

namespace App\Entity;

use App\Repository\PickupRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PickupRequestRepository::class)]
#[ORM\Table(name: 'pickup_requests')]
#[ORM\UniqueConstraint(name: 'unique_child_activity_date', columns: ['child_id', 'activity_id', 'request_date'])]
#[ORM\HasLifecycleCallbacks]
class PickupRequest
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['pickup:read'])]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(targetEntity: Child::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['pickup:read'])]
    private ?Child $child = null;

    #[ORM\ManyToOne(targetEntity: Activity::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['pickup:read'])]
    private ?Activity $activity = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['pickup:read'])]
    private ?User $requestedBy = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups(['pickup:read'])]
    private ?\DateTimeImmutable $requestDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['pickup:read'])]
    private ?\DateTimeImmutable $requestedAt = null;

    #[ORM\Column(length: 20)]
    #[Groups(['pickup:read'])]
    private string $status = 'pending'; // pending, completed, cancelled

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['pickup:read'])]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['pickup:read'])]
    private ?User $completedBy = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->requestedAt = new \DateTimeImmutable();
        $this->requestDate = new \DateTimeImmutable('today');
    }

    #[ORM\PrePersist]
    public function setRequestDateValue(): void
    {
        if ($this->requestDate === null) {
            $this->requestDate = new \DateTimeImmutable('today');
        }
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getChild(): ?Child
    {
        return $this->child;
    }

    public function setChild(?Child $child): static
    {
        $this->child = $child;
        return $this;
    }

    public function getActivity(): ?Activity
    {
        return $this->activity;
    }

    public function setActivity(?Activity $activity): static
    {
        $this->activity = $activity;
        return $this;
    }

    public function getRequestedBy(): ?User
    {
        return $this->requestedBy;
    }

    public function setRequestedBy(?User $requestedBy): static
    {
        $this->requestedBy = $requestedBy;
        return $this;
    }

    public function getRequestDate(): ?\DateTimeImmutable
    {
        return $this->requestDate;
    }

    public function setRequestDate(\DateTimeImmutable $requestDate): static
    {
        $this->requestDate = $requestDate;
        return $this;
    }

    public function getRequestedAt(): ?\DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function setRequestedAt(\DateTimeImmutable $requestedAt): static
    {
        $this->requestedAt = $requestedAt;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $completedAt): static
    {
        $this->completedAt = $completedAt;
        return $this;
    }

    public function getCompletedBy(): ?User
    {
        return $this->completedBy;
    }

    public function setCompletedBy(?User $completedBy): static
    {
        $this->completedBy = $completedBy;
        return $this;
    }
}

