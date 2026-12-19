<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Shared\Domain\Entity\AbstractEntity;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InvalidOrganizationMembershipStateException;

#[ORM\Entity]
#[ORM\Table(name: 'organization_memberships')]
#[ORM\UniqueConstraint(
    name: 'uniq_org_membership_user',
    columns: ['organization_id', 'user_id'],
)]
#[ORM\Index(
    name: 'idx_org_membership_user',
    columns: ['user_id'],
)]
class OrganizationMembership extends AbstractEntity
{
    #[ORM\ManyToOne(targetEntity: Organization::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Organization $organization;

    #[ORM\Column(type: 'uuid')]
    private Uuid $userId;

    #[ORM\Column(length: 20, enumType: OrganizationRole::class)]
    private OrganizationRole $role;

    #[ORM\Column(length: 20, enumType: OrganizationMembershipStatus::class)]
    private OrganizationMembershipStatus $status;

    public function __construct(
        Organization $organization,
        Uuid $userId,
        OrganizationRole $role = OrganizationRole::MEMBER
    ) {
        parent::__construct();

        $this->organization = $organization;
        $this->userId = $userId;
        $this->role = $role;
        $this->status = OrganizationMembershipStatus::INVITED;
    }

    public function getOrganization(): Organization
    {
        return $this->organization;
    }

    public function getUserId(): Uuid
    {
        return $this->userId;
    }

    public function getRole(): OrganizationRole
    {
        return $this->role;
    }

    public function getStatus(): OrganizationMembershipStatus
    {
        return $this->status;
    }

    public function activate(): void
    {
        $this->status = OrganizationMembershipStatus::ACTIVE;
    }

    public function suspend(): void
    {
        $this->status = OrganizationMembershipStatus::SUSPENDED;
    }

    public function changeRole(OrganizationRole $role): void
    {
        if ($this->status === OrganizationMembershipStatus::SUSPENDED) {
            throw InvalidOrganizationMembershipStateException::cannotChangeRoleWhenSuspended();
        }
        
        $this->role = $role;
    }

    public function acceptInvitation(): void
    {
        if ($this->status !== OrganizationMembershipStatus::INVITED) {
            throw InvalidOrganizationMembershipStateException::cannotAcceptInvitationFromStatus($this->status);
        }

        $this->status = OrganizationMembershipStatus::ACTIVE;
    }
}