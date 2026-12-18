<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\CreateOrganization;

use Symfony\Component\Uid\Uuid;

final readonly class CreateOrganization
{
    public function __construct(
        public string $name,
        public string $slug,
        public Uuid $creatorUserId
    ) {
    }
}