<?php

namespace App\Entity;

use App\Repository\StaffActivityAssignmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: StaffActivityAssignmentRepository::class)]
#[ORM\Table(name: 'staff_activity_assignments')]
#[ORM\UniqueConstraint(name: 'unique_staff_activity', columns: ['staff_id', 'activity_id'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['staff', 'activity'], message: 'This staff member is already assigned to this activity.')]
class StaffActivityAssignment
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['activity:read'])]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['activity:read'])]
    private ?User $staff = null;

    #[ORM\ManyToOne(targetEntity: Activity::class, inversedBy: 'staffAssignments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Activity $activity = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isNotificationsActive = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['activity:read'])]
    private bool $notificationsEnabled = false;

    #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $notificationStartTime = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $notificationEndTime = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $assignedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
    }

    #[ORM\PrePersist]
    public function setAssignedAtValue(): void
    {
        $this->assignedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getStaff(): ?User
    {
        return $this->staff;
    }

    public function setStaff(?User $staff): static
    {
        $this->staff = $staff;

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

    public function isNotificationsActive(): bool
    {
        return $this->isNotificationsActive;
    }

    public function setIsNotificationsActive(bool $isNotificationsActive): static
    {
        $this->isNotificationsActive = $isNotificationsActive;

        return $this;
    }

    public function getNotificationStartTime(): ?\DateTimeImmutable
    {
        return $this->notificationStartTime;
    }

    public function setNotificationStartTime(?\DateTimeImmutable $notificationStartTime): static
    {
        $this->notificationStartTime = $notificationStartTime;

        return $this;
    }

    public function getNotificationEndTime(): ?\DateTimeImmutable
    {
        return $this->notificationEndTime;
    }

    public function setNotificationEndTime(?\DateTimeImmutable $notificationEndTime): static
    {
        $this->notificationEndTime = $notificationEndTime;

        return $this;
    }

    /**
     * Check if notifications are currently within the allowed time window
     */
    public function isWithinNotificationWindow(): bool
    {
        if (!$this->isNotificationsActive) {
            return false;
        }

        if ($this->notificationStartTime === null || $this->notificationEndTime === null) {
            return true; // If no time window is set, always allow
        }

        $now = new \DateTimeImmutable();
        $currentTime = $now->format('H:i:s');
        $startTime = $this->notificationStartTime->format('H:i:s');
        $endTime = $this->notificationEndTime->format('H:i:s');

        return $currentTime >= $startTime && $currentTime <= $endTime;
    }

    public function isNotificationsEnabled(): bool
    {
        return $this->notificationsEnabled;
    }

    public function setNotificationsEnabled(bool $notificationsEnabled): static
    {
        $this->notificationsEnabled = $notificationsEnabled;
        return $this;
    }

    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}

