<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization;

use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;

final readonly class InviteMemberToOrganization
{
    public function __construct(
        public Uuid $organizationId,
        public Uuid $invitedByUserId,
        public Uuid $targetUserId,
        public OrganizationRole $role = OrganizationRole::MEMBER,
    ) {
    }
}
