<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Enum;

enum OrganizationMembershipStatus: string
{
    case ACTIVE = 'active';
    case INVITED = 'invited';
    case SUSPENDED = 'suspended';
}