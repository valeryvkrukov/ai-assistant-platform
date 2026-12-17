<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Enum;

enum OrganizationRole: string
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case MEMBER = 'member';
    case VIEWER = 'viewer';
}