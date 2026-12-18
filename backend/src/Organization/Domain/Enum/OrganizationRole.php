<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Enum;

enum OrganizationRole: string
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case MEMBER = 'member';
    case VIEWER = 'viewer';

    public function canInviteMembers(): bool
    {
        return match ($this) {
            self::OWNER, self::ADMIN => true,
            self::MEMBER, self::VIEWER => false
        };
    }
}