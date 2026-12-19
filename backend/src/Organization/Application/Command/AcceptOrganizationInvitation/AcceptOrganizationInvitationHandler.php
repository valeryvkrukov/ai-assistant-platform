<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation;

use VVK\AI\Platform\Organization\Domain\Exception\OrganizationMembershipNotFoundException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final readonly class AcceptOrganizationInvitationHandler
{
    public function __construct(
        private OrganizationRepositoryInterface $organizations,
        private OrganizationMembershipRepositoryInterface $memberships,
    ) {
    }

    public function __invoke(AcceptOrganizationInvitation $command): void
    {
        $organization = $this->organizations->findById(
            $command->organizationId->toRfc4122(),
        );

        if ($organization === null) {
            throw OrganizationNotFoundException::withId($command->organizationId);
        }

        $membership = $this->memberships->findByOrganizationAndUser(
            $organization,
            $command->userId,
        );

        if ($membership === null) {
            throw OrganizationMembershipNotFoundException::forUserAndOrganization(
                $command->userId,
                $command->organizationId,
            );
        }

        $membership->acceptInvitation();

        $this->memberships->save($membership);
    }
}
