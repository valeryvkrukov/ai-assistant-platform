<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Repository;

use VVK\AI\Platform\Organization\Domain\Entity\Organization;

interface OrganizationRepositoryInterface
{
    public function save(Organization $organization): void;

    public function remove(Organization $organization): void;

    public function findById(string $id): ?Organization;

    public function findBySlug(string $slug): ?Organization;
}