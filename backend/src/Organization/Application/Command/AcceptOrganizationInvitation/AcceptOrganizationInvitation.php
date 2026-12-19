<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation;

use Symfony\Component\Uid\Uuid;

final readonly class AcceptOrganizationInvitation
{
    public function __construct(
        public Uuid $organizationId,
        public Uuid $userId,
    ) {
    }
}
