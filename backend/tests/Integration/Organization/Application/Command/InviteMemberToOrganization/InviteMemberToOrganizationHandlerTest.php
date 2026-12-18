<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Application\Command\InviteMemberToOrganization;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganization;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Exception\MemberAlreadyExistsException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class InviteMemberToOrganizationHandlerTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private CreateOrganizationHandler $createOrganizationHandler;
    private InviteMemberToOrganizationHandler $inviteHandler;
    private OrganizationRepositoryInterface $organizations;
    private OrganizationMembershipRepositoryInterface $memberships;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->createOrganizationHandler = $container->get(CreateOrganizationHandler::class);
        $this->inviteHandler = $container->get(InviteMemberToOrganizationHandler::class);
        $this->organizations = $container->get(OrganizationRepositoryInterface::class);
        $this->memberships = $container->get(OrganizationMembershipRepositoryInterface::class);

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        if (isset($this->entityManager) && $this->entityManager->isOpen()) {
            $this->entityManager->close();
        }

        parent::tearDown();
    }

    public function testOwnerCanInviteMemberAndPersistMembership(): void
    {
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Invite Integration Org',
                'invite-integration-org',
                $ownerId,
            )
        );

        $membershipId = ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $targetUserId,
                OrganizationRole::MEMBER,
            )
        );

        $this->entityManager->clear();

        $organization = $this->organizations->findById($organizationId->toRfc4122());
        self::assertNotNull($organization);

        $membership = $this->memberships->findById($membershipId);
        self::assertNotNull($membership);
        self::assertTrue($targetUserId->equals($membership->getUserId()));
        self::assertSame(OrganizationRole::MEMBER, $membership->getRole());
        self::assertSame(OrganizationMembershipStatus::INVITED, $membership->getStatus());
    }

    public function testCannotInviteSameUserTwice(): void
    {
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Duplicate Invite Org',
                'duplicate-invite-org',
                $ownerId,
            )
        );

        ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $targetUserId,
            )
        );

        $this->expectException(MemberAlreadyExistsException::class);

        ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $targetUserId,
            )
        );
    }

    public function testRegularMemberCannotInviteOthers(): void
    {
        $ownerId = Uuid::v7();
        $memberId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Permission Check Org',
                'permission-check-org',
                $ownerId,
            )
        );

        ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $memberId,
                OrganizationRole::MEMBER,
            )
        );

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $memberId,
                Uuid::v7(),
            )
        );
    }
}