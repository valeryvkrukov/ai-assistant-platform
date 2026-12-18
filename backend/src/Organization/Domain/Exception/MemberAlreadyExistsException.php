<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;
use Symfony\Component\Uid\Uuid;

final class MemberAlreadyExistsException extends DomainException
{
    public static function forUserAndOrganization(Uuid $userId, Uuid $organizationId): self
    {
        return new self(
            sprintf(
                'User "%s" is already a member of organization "%s".',
                $userId->toRfc4122(),
                $organizationId->toRfc4122(),
            )
        );
    }
}
