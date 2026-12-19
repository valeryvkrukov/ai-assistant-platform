<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole;

use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;

final readonly class ChangeOrganizationMemberRole
{
    public function __construct(
        public Uuid $organizationId,
        public Uuid $actorUserId,
        public Uuid $targetUserId,
        public OrganizationRole $newRole,
    ) {
    }
}
