<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;

final class InsufficientOrganizationPermissionsException extends DomainException
{
    public static function cannotInviteMembers(): self
    {
        return new self(
            'User does not have sufficient permissions to invite members to this organization.'
        );
    }

    public static function cannotAssignOwnerRole(): self
    {
        return new self(
            'Cannot invite a user directly with the OWNER role.'
        );
    }

    public static function cannotChangeMemberRole(): self
    {
        return new self(
            'User does not have sufficient permissions to change this member role.'
        );
    }
}
