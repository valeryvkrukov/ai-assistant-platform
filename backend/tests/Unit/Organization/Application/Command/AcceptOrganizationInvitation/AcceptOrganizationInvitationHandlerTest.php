<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Application\Command\AcceptOrganizationInvitation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation\AcceptOrganizationInvitation;
use VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation\AcceptOrganizationInvitationHandler;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InvalidOrganizationMembershipStateException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationMembershipNotFoundException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class AcceptOrganizationInvitationHandlerTest extends TestCase
{
    public function testUserCanAcceptInvitation(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $userId = Uuid::v7();
        $membership = new OrganizationMembership($organization, $userId, OrganizationRole::MEMBER);

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $organizations
            ->expects(self::once())
            ->method('findById')
            ->with($organization->getId()->toRfc4122())
            ->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $userId)
            ->willReturn($membership);

        $memberships
            ->expects(self::once())
            ->method('save')
            ->with($membership);

        $handler = new AcceptOrganizationInvitationHandler($organizations, $memberships);

        $handler(new AcceptOrganizationInvitation(
            $organization->getId(),
            $userId,
        ));

        self::assertSame(OrganizationMembershipStatus::ACTIVE, $membership->getStatus());
    }

    public function testThrowsWhenOrganizationNotFound(): void
    {
        $organizationId = Uuid::v7();

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $organizations
            ->expects(self::once())
            ->method('findById')
            ->with($organizationId->toRfc4122())
            ->willReturn(null);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships->expects(self::never())->method('save');

        $handler = new AcceptOrganizationInvitationHandler($organizations, $memberships);

        $this->expectException(OrganizationNotFoundException::class);

        $handler(new AcceptOrganizationInvitation(
            $organizationId,
            Uuid::v7(),
        ));
    }

    public function testThrowsWhenMembershipNotFound(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $userId = Uuid::v7();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $userId)
            ->willReturn(null);

        $memberships->expects(self::never())->method('save');

        $handler = new AcceptOrganizationInvitationHandler($organizations, $memberships);

        $this->expectException(OrganizationMembershipNotFoundException::class);

        $handler(new AcceptOrganizationInvitation(
            $organization->getId(),
            $userId,
        ));
    }

    public function testThrowsWhenMembershipIsAlreadyActive(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $userId = Uuid::v7();
        $membership = new OrganizationMembership($organization, $userId, OrganizationRole::MEMBER);
        $membership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $userId)
            ->willReturn($membership);

        $memberships->expects(self::never())->method('save');

        $handler = new AcceptOrganizationInvitationHandler($organizations, $memberships);

        $this->expectException(InvalidOrganizationMembershipStateException::class);

        $handler(new AcceptOrganizationInvitation(
            $organization->getId(),
            $userId,
        ));
    }

    public function testThrowsWhenMembershipIsSuspended(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $userId = Uuid::v7();
        $membership = new OrganizationMembership($organization, $userId, OrganizationRole::MEMBER);
        $membership->suspend();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $userId)
            ->willReturn($membership);

        $memberships->expects(self::never())->method('save');

        $handler = new AcceptOrganizationInvitationHandler($organizations, $memberships);

        $this->expectException(InvalidOrganizationMembershipStateException::class);

        $handler(new AcceptOrganizationInvitation(
            $organization->getId(),
            $userId,
        ));
    }
}
