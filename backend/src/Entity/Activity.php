<?php

namespace App\Entity;

use App\Repository\ActivityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
#[ORM\Table(name: 'activities')]
#[ORM\HasLifecycleCallbacks]
class Activity
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['activity:read', 'child:read', 'pickup:read'])]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['activity:read', 'activity:write', 'child:read', 'pickup:read'])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['activity:read', 'activity:write'])]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['activity:read', 'activity:write'])]
    private ?string $location = null;

    #[ORM\ManyToOne(targetEntity: Organization::class, inversedBy: 'activities')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['activity:read'])]
    private ?Organization $organization = null;

    #[ORM\OneToMany(targetEntity: StaffActivityAssignment::class, mappedBy: 'activity', cascade: ['remove'])]
    #[Groups(['activity:read'])]
    private Collection $staffAssignments;

    #[ORM\ManyToMany(targetEntity: Child::class, mappedBy: 'activities')]
    #[Groups(['activity:read'])]
    private Collection $children;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['activity:read', 'activity:write'])]
    private ?array $schedule = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['activity:read', 'activity:write'])]
    private ?array $pickupTimes = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['activity:read', 'activity:write'])]
    private bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['activity:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['activity:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->staffAssignments = new ArrayCollection();
        $this->children = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTimeImmutable();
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    public function setOrganization(?Organization $organization): static
    {
        $this->organization = $organization;

        return $this;
    }

    /**
     * @return Collection<int, StaffActivityAssignment>
     */
    public function getStaffAssignments(): Collection
    {
        return $this->staffAssignments;
    }

    public function addStaffAssignment(StaffActivityAssignment $staffAssignment): static
    {
        if (!$this->staffAssignments->contains($staffAssignment)) {
            $this->staffAssignments->add($staffAssignment);
            $staffAssignment->setActivity($this);
        }

        return $this;
    }

    public function removeStaffAssignment(StaffActivityAssignment $staffAssignment): static
    {
        if ($this->staffAssignments->removeElement($staffAssignment)) {
            // set the owning side to null (unless already changed)
            if ($staffAssignment->getActivity() === $this) {
                $staffAssignment->setActivity(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Child>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(Child $child): static
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->addActivity($this);
        }

        return $this;
    }

    public function removeChild(Child $child): static
    {
        if ($this->children->removeElement($child)) {
            $child->removeActivity($this);
        }

        return $this;
    }

    public function getSchedule(): ?array
    {
        return $this->schedule;
    }

    public function setSchedule(?array $schedule): static
    {
        $this->schedule = $schedule;

        return $this;
    }

    public function getPickupTimes(): ?array
    {
        return $this->pickupTimes;
    }

    public function setPickupTimes(?array $pickupTimes): static
    {
        $this->pickupTimes = $pickupTimes;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Check if the activity is currently within pickup time
     * Pickup times format: [
     *   {
     *     "dayOfWeek": 1, // 1=Monday, 7=Sunday
     *     "startTime": "15:00",
     *     "endTime": "18:00"
     *   }
     * ]
     */
    public function isWithinPickupTime(?\DateTimeImmutable $dateTime = null): bool
    {
        if ($dateTime === null) {
            $dateTime = new \DateTimeImmutable();
        }

        if (empty($this->pickupTimes)) {
            return false;
        }

        $currentDayOfWeek = (int) $dateTime->format('N'); // 1 (Monday) through 7 (Sunday)
        $currentTime = $dateTime->format('H:i');

        foreach ($this->pickupTimes as $pickupTime) {
            if (!isset($pickupTime['dayOfWeek'], $pickupTime['startTime'], $pickupTime['endTime'])) {
                continue;
            }

            if ((int) $pickupTime['dayOfWeek'] === $currentDayOfWeek) {
                if ($currentTime >= $pickupTime['startTime'] && $currentTime <= $pickupTime['endTime']) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if the activity has a pickup time today that hasn't started yet
     * Returns true if there's a pickup time slot today and current time is before the start time
     */
    public function hasUpcomingPickupTimeToday(?\DateTimeImmutable $dateTime = null): bool
    {
        if ($dateTime === null) {
            $dateTime = new \DateTimeImmutable();
        }

        if (empty($this->pickupTimes)) {
            return false;
        }

        $currentDayOfWeek = (int) $dateTime->format('N'); // 1 (Monday) through 7 (Sunday)
        $currentTime = $dateTime->format('H:i');

        foreach ($this->pickupTimes as $pickupTime) {
            if (!isset($pickupTime['dayOfWeek'], $pickupTime['startTime'], $pickupTime['endTime'])) {
                continue;
            }

            if ((int) $pickupTime['dayOfWeek'] === $currentDayOfWeek) {
                // Check if the current time is before the start time
                if ($currentTime < $pickupTime['startTime']) {
                    return true;
                }
            }
        }

        return false;
    }
}

