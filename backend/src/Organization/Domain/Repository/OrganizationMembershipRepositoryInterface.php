<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Repository;

use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;

interface OrganizationMembershipRepositoryInterface
{
    public function save(OrganizationMembership $membership): void;

    public function remove(OrganizationMembership $membership): void;

    public function findById(Uuid $id): ?OrganizationMembership;

    public function findByOrganizationAndUser(
        Organization $organization,
        Uuid $userId,
    ): ?OrganizationMembership;
}