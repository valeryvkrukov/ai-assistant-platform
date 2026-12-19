<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole;

use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationMembershipNotFoundException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final readonly class ChangeOrganizationMemberRoleHandler
{
    public function __construct(
        private OrganizationRepositoryInterface $organizations,
        private OrganizationMembershipRepositoryInterface $memberships,
    ) {
    }

    public function __invoke(ChangeOrganizationMemberRole $command): void
    {
        $organization = $this->organizations->findById(
            $command->organizationId->toRfc4122(),
        );

        if ($organization === null) {
            throw OrganizationNotFoundException::withId($command->organizationId);
        }

        $actorMembership = $this->memberships->findByOrganizationAndUser(
            $organization,
            $command->actorUserId,
        );

        if ($actorMembership === null || $actorMembership->getStatus() !== OrganizationMembershipStatus::ACTIVE) {
            throw InsufficientOrganizationPermissionsException::cannotChangeMemberRole();
        }

        $targetMembership = $this->memberships->findByOrganizationAndUser(
            $organization,
            $command->targetUserId,
        );

        if ($targetMembership === null) {
            throw OrganizationMembershipNotFoundException::forUserAndOrganization(
                $command->targetUserId,
                $command->organizationId,
            );
        }

        if (!$actorMembership->getRole()->canChangeRoleOf($targetMembership->getRole(), $command->newRole)) {
            throw InsufficientOrganizationPermissionsException::cannotChangeMemberRole();
        }

        $targetMembership->changeRole($command->newRole);

        $this->memberships->save($targetMembership);
    }
}