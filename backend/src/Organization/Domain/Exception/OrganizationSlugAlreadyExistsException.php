<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Exception;

use DomainException;

final class OrganizationSlugAlreadyExistsException extends DomainException
{
    public static function forSlug(string $slug): self
    {
        return new self(
            sprintf('Organization slug "%s" is already taken.', $slug)
        );
    }
}