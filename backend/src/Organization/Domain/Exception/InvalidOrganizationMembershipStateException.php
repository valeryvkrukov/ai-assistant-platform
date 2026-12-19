<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;

final class InvalidOrganizationMembershipStateException extends DomainException
{
    public static function cannotAcceptInvitationFromStatus(OrganizationMembershipStatus $status): self
    {
        return new self(
            sprintf(
                'Cannot accept invitation when membership status is "%s".',
                $status->value,
            )
        );
    }

    public static function cannotChangeRoleWhenSuspended(): self
    {
        return new self(
            'Cannot change role of a suspended organization member.'
        );
    }
}
