<?php

namespace App\Entity;

use App\Repository\ChildFamilyMemberRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: ChildFamilyMemberRepository::class)]
#[ORM\Table(name: 'child_family_members')]
#[ORM\UniqueConstraint(name: 'unique_child_family_member', columns: ['child_id', 'family_member_id'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['child', 'familyMember'], message: 'This family member is already associated with this child.')]
class ChildFamilyMember
{
    public const RELATIONSHIP_PARENT = 'PARENT';
    public const RELATIONSHIP_GRANDPARENT = 'GRANDPARENT';
    public const RELATIONSHIP_GUARDIAN = 'GUARDIAN';
    public const RELATIONSHIP_AUTHORIZED_PERSON = 'AUTHORIZED_PERSON';
    public const RELATIONSHIP_OTHER = 'OTHER';

    public const RELATIONSHIPS = [
        self::RELATIONSHIP_PARENT,
        self::RELATIONSHIP_GRANDPARENT,
        self::RELATIONSHIP_GUARDIAN,
        self::RELATIONSHIP_AUTHORIZED_PERSON,
        self::RELATIONSHIP_OTHER,
    ];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['child:read'])]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(targetEntity: Child::class, inversedBy: 'familyMembers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Child $child = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['child:read'])]
    private ?User $familyMember = null;

    #[ORM\Column(length: 50)]
    #[Groups(['child:read', 'child:write'])]
    private ?string $relationship = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['child:read', 'child:write'])]
    private bool $canPickup = true;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['child:read'])]
    private bool $isPrimary = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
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

    public function getChild(): ?Child
    {
        return $this->child;
    }

    public function setChild(?Child $child): static
    {
        $this->child = $child;

        return $this;
    }

    public function getFamilyMember(): ?User
    {
        return $this->familyMember;
    }

    public function setFamilyMember(?User $familyMember): static
    {
        $this->familyMember = $familyMember;

        return $this;
    }

    public function getRelationship(): ?string
    {
        return $this->relationship;
    }

    public function setRelationship(string $relationship): static
    {
        if (!in_array($relationship, self::RELATIONSHIPS)) {
            throw new \InvalidArgumentException(sprintf('Invalid relationship type: %s', $relationship));
        }

        $this->relationship = $relationship;

        return $this;
    }

    public function canPickup(): bool
    {
        return $this->canPickup;
    }

    public function setCanPickup(bool $canPickup): static
    {
        $this->canPickup = $canPickup;

        return $this;
    }

    public function isPrimary(): bool
    {
        return $this->isPrimary;
    }

    public function setIsPrimary(bool $isPrimary): static
    {
        $this->isPrimary = $isPrimary;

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
}

