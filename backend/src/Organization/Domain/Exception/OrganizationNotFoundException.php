<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;
use Symfony\Component\Uid\Uuid;

final class OrganizationNotFoundException extends DomainException
{
    public static function withId(Uuid $id): self
    {
        return new self(
            sprintf('Organization with ID "%s" was not found.', $id->toRfc4122())
        );
    }
}
