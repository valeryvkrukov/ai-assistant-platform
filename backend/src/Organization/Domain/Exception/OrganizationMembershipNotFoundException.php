<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;
use Symfony\Component\Uid\Uuid;

final class OrganizationMembershipNotFoundException extends DomainException
{
    public static function forUserAndOrganization(Uuid $userId, Uuid $organizationId): self
    {
        return new self(
            sprintf(
                'Membership for user "%s" in organization "%s" was not found.',
                $userId->toRfc4122(),
                $organizationId->toRfc4122(),
            )
        );
    }
}
