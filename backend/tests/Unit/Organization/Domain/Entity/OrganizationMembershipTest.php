<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Domain\Entity;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;

final class OrganizationMembershipTest extends TestCase
{
    public function testMembershipIsCreatedWithInvitedStatus(): void
    {
        $organization = new Organization('Acme Inc.', 'acme-inc');
        $userId = Uuid::v7();

        $membership = new OrganizationMembership($organization, $userId);

        self::assertSame($organization, $membership->getOrganization());
        self::assertSame($userId, $membership->getUserId());
        self::assertSame(OrganizationRole::MEMBER, $membership->getRole());
        self::assertSame(
            OrganizationMembershipStatus::INVITED,
            $membership->getStatus()
        );
    }

    public function testMembershipCanBeActivated(): void
    {
        $membership = new OrganizationMembership(
            new Organization('Acme Inc.', 'acme-inc'),
            Uuid::v7()
        );

        $membership->activate();

        self::assertSame(
            OrganizationMembershipStatus::ACTIVE,
            $membership->getStatus()
        );
    }

    public function testMembershipCanBeSuspended(): void
    {
        $membership = new OrganizationMembership(
            new Organization('Acme Inc.', 'acme-inc'),
            Uuid::v7()
        );

        $membership->activate();
        $membership->suspend();

        self::assertSame(
            OrganizationMembershipStatus::SUSPENDED,
            $membership->getStatus()
        );
    }

    public function testMembershipRoleCanBeChanged(): void
    {
        $membership = new OrganizationMembership(
            new Organization('Acme Inc.', 'acme-inc'),
            Uuid::v7()
        );

        $membership->changeRole(OrganizationRole::ADMIN);

        self::assertSame(
            OrganizationRole::ADMIN,
            $membership->getRole()
        );
    }
}