<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Application\Command\ChangeOrganizationMemberRole;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole\ChangeOrganizationMemberRole;
use VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole\ChangeOrganizationMemberRoleHandler;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Exception\InvalidOrganizationMembershipStateException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationMembershipNotFoundException;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationNotFoundException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class ChangeOrganizationMemberRoleHandlerTest extends TestCase
{

    public function testOwnerCanPromoteMemberToAdmin(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $targetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::MEMBER);
        $targetMembership->activate();

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $organizations
            ->expects(self::once())
            ->method('findById')
            ->with($organization->getId()->toRfc4122())
            ->willReturn($organization);
        
        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, $targetMembership],
            ]);
        
        $memberships
            ->expects(self::once())
            ->method('save')
            ->with($targetMembership);
        
        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $ownerId,
            $targetUserId,
            OrganizationRole::ADMIN,
        ));

        self::assertSame(OrganizationRole::ADMIN, $targetMembership->getRole());
    }

    public function testAdminCanChangeMemberRoleToViewer(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $adminId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $adminMembership = new OrganizationMembership($organization, $adminId, OrganizationRole::ADMIN);
        $adminMembership->activate();

        $targetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::MEMBER);
        $targetMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $adminId, $adminMembership],
                [$organization, $targetUserId, $targetMembership],
            ]);
        
        $memberships->expects(self::once())->method('save')->with($targetMembership);

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $adminId,
            $targetUserId,
            OrganizationRole::VIEWER,
        ));

        self::assertSame(OrganizationRole::VIEWER, $targetMembership->getRole());
    }

    public function testAdminCannotPromoteMemberToAdmin(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $adminId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $adminMembership = new OrganizationMembership($organization, $adminId, OrganizationRole::ADMIN);
        $adminMembership->activate();

        $targetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::MEMBER);
        $targetMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $adminId, $adminMembership],
                [$organization, $targetUserId, $targetMembership],
            ]);
        
        $memberships->expects(self::never())->method('save');

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $adminId,
            $targetUserId,
            OrganizationRole::ADMIN,
        ));
    }

    public function testCannotAssignOwnerRole(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $targetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::ADMIN);
        $targetMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, $targetMembership],
            ]);
        
        $memberships->expects(self::never())->method('save');

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $ownerId,
            $targetUserId,
            OrganizationRole::OWNER,
        ));
    }

    public function testOwnerCannotDemoteSelf(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturn($ownerMembership);

        $memberships->expects(self::never())->method('save');

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $ownerId,
            $ownerId,
            OrganizationRole::ADMIN,
        ));
    }

    public function testThrowsWhenTargetMembershipIsSuspended(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $targetMembership = new OrganizationMembership($organization, $targetUserId, OrganizationRole::MEMBER);
        $targetMembership->suspend();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, $targetMembership],
            ]);

        $memberships->expects(self::never())->method('save');

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(InvalidOrganizationMembershipStateException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $ownerId,
            $targetUserId,
            OrganizationRole::VIEWER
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

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(OrganizationNotFoundException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organizationId,
            Uuid::v7(),
            Uuid::v7(),
            OrganizationRole::MEMBER,
        ));
    }

    public function testThrowsWhenTargetMembershipNotFound(): void
    {
        $organization = new Organization('Acme Corp', 'acme-corp');
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $ownerMembership = new OrganizationMembership($organization, $ownerId, OrganizationRole::OWNER);
        $ownerMembership->activate();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $organizations->method('findById')->willReturn($organization);

        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $memberships
            ->expects(self::exactly(2))
            ->method('findByOrganizationAndUser')
            ->willReturnMap([
                [$organization, $ownerId, $ownerMembership],
                [$organization, $targetUserId, null],
            ]);
        
        $memberships->expects(self::never())->method('save');

        $handler = new ChangeOrganizationMemberRoleHandler($organizations, $memberships);

        $this->expectException(OrganizationMembershipNotFoundException::class);

        $handler(new ChangeOrganizationMemberRole(
            $organization->getId(),
            $ownerId,
            $targetUserId,
            OrganizationRole::MEMBER,
        ));
    }
}