<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization;

use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Exception\MemberAlreadyExistsException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final readonly class InviteMemberToOrganizationHandler
{
    public function __construct(
        private OrganizationRepositoryInterface $organizations,
        private OrganizationMembershipRepositoryInterface $memberships,
    ) {
    }

    public function __invoke(InviteMemberToOrganization $command): Uuid
    {
        if ($command->role === OrganizationRole::OWNER) {
            throw InsufficientOrganizationPermissionsException::cannotAssignOwnerRole();
        }

        $organization = $this->organizations->findById(
            $command->organizationId->toRfc4122(),
        );

        if ($organization === null) {
            throw OrganizationNotFoundException::withId($command->organizationId);
        }

        $inviterMembership = $this->memberships->findByOrganizationAndUser(
            $organization,
            $command->invitedByUserId,
        );

        if (
            $inviterMembership === null
            || $inviterMembership->getStatus() !== OrganizationMembershipStatus::ACTIVE
            || !$inviterMembership->getRole()->canInviteMembers()
        ) {
            throw InsufficientOrganizationPermissionsException::cannotInviteMembers();
        }

        if ($this->memberships->findByOrganizationAndUser($organization, $command->targetUserId) !== null) {
            throw MemberAlreadyExistsException::forUserAndOrganization(
                $command->targetUserId,
                $command->organizationId,
            );
        }

        $membership = new OrganizationMembership(
            $organization,
            $command->targetUserId,
            $command->role,
        );

        $this->memberships->save($membership);

        return $membership->getId();
    }
}
