<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Application\Command\InviteMemberToOrganization;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganization;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Exception\MemberAlreadyExistsException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class InviteMemberToOrganizationHandlerTest extends TestCase
{

    public function testOwnerCanInviteNewMember(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $organizations
            ->expects(self::once())
            ->method('findById')
            ->with($organization->getId()->toRfc4122())
            ->willReturn($organization);
        
        $savedMembership = null;

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, null],
            ]);
        
        $memberships
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (OrganizationMembership $membership) use (&$savedMembership): void {
                $savedMembership = $membership;
            });

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $membershipId = $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $ownerId,
            $targetUserId,
            OrganizationRole::ADMIN
        ));

        self::assertInstanceOf(OrganizationMembership::class, $savedMembership);
        self::assertTrue($membershipId->equals($savedMembership->getId()));
        self::assertSame($organization, $savedMembership->getOrganization());
        self::assertTrue($targetUserId->equals($savedMembership->getUserId()));
        self::assertSame(OrganizationRole::ADMIN, $savedMembership->getRole());
        self::assertSame(OrganizationMembershipStatus::INVITED, $savedMembership->getStatus());
    }

    public function testAdminCanInviteNewMember(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $adminId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $adminMembership = new OrganizationMembership($organization, $adminId, OrganizationRole::ADMIN);
        $adminMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $adminId, $adminMembership],
                [$organization, $targetUserId, null],
            ]);
        
        $memberships->expects(self::once())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $adminId,
            $targetUserId,
        ));
    }

    public function testThrowsWhenAssigningOwnerRole(): void
    {
        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $organizations->expects(self::never())->method('findById');

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships->expects(self::never())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new InviteMemberToOrganization(
            Uuid::v7(),
            Uuid::v7(),
            Uuid::v7(),
            OrganizationRole::OWNER,
        ));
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

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(OrganizationNotFoundException::class);

        $handler(new InviteMemberToOrganization(
            $organizationId,
            Uuid::v7(),
            Uuid::v7(),
        ));
    }

    public function testThrowsWhenInviterIsNotMemberOfOrganization(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $strangerId = Uuid::v7();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $strangerId)
            ->willReturn(null);

        $memberships->expects(self::never())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $strangerId,
            Uuid::v7(),
        ));
    }

    public function testThrowsWhenInviterIsNotActive(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $invitedAdminId = Uuid::v7();

        $invitedAdminMembership = new OrganizationMembership($organization, $invitedAdminId, OrganizationRole::ADMIN);

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $invitedAdminId)
            ->willReturn($invitedAdminMembership);

        $memberships->expects(self::never())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $invitedAdminId,
            Uuid::v7(),
        ));
    }

    public function testThrowsWhenInviterHasInsufficientRole(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $memberId = Uuid::v7();

        $regularMembership = new OrganizationMembership($organization, $memberId, OrganizationRole::MEMBER);
        $regularMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::once())
            ->method('findByOrganizationAndUser')
            ->with($organization, $memberId)
            ->willReturn($regularMembership);

        $memberships->expects(self::never())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $memberId,
            Uuid::v7(),
        ));
    }

    public function testThrowsWhenTargetUserAlreadyExistsInOrganization(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $existingTargetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::VIEWER);

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, $existingTargetMembership],
            ]);

        $memberships->expects(self::never())->method('save');

        $handler = new InviteMemberToOrganizationHandler($organizations, $memberships);

        $this->expectException(MemberAlreadyExistsException::class);

        $handler(new InviteMemberToOrganization(
            $organization->getId(),
            $ownerId,
            $targetUserId,
        ));
    }
}