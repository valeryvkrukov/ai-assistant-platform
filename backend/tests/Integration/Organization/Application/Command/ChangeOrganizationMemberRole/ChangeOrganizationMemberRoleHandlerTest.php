<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Application\Command\ChangeOrganizationMemberRole;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole\ChangeOrganizationMemberRole;
use VVK\AI\Platform\Organization\Application\Command\ChangeOrganizationMemberRole\ChangeOrganizationMemberRoleHandler;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganization;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InsufficientOrganizationPermissionsException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;

final class ChangeOrganizationMemberRoleHandlerTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private CreateOrganizationHandler $createOrganizationHandler;
    private InviteMemberToOrganizationHandler $inviteHandler;
    private ChangeOrganizationMemberRoleHandler $changeRoleHandler;
    private OrganizationMembershipRepositoryInterface $memberships;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->createOrganizationHandler = $container->get(CreateOrganizationHandler::class);
        $this->inviteHandler = $container->get(InviteMemberToOrganizationHandler::class);
        $this->changeRoleHandler = $container->get(ChangeOrganizationMemberRoleHandler::class);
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

    public function testOwnerCanChangeMemberRoleAndPersist(): void
    {
        $ownerId = Uuid::v7();
        $targetUserId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Role Change Org',
                'role-change-org',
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

        ($this->changeRoleHandler)(
            new ChangeOrganizationMemberRole(
                $organizationId,
                $ownerId,
                $targetUserId,
                OrganizationRole::ADMIN,
            )
        );

        $this->entityManager->clear();

        $membership = $this->memberships->findById($membershipId);

        self::assertNotNull($membership);
        self::assertSame(OrganizationRole::ADMIN, $membership->getRole());
    }

    public function testCannotDemoteOwner(): void
    {
        $ownerId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Protect Owner Org',
                'protect-owner-org',
                $ownerId,
            )
        );

        $this->expectException(InsufficientOrganizationPermissionsException::class);

        ($this->changeRoleHandler)(
            new ChangeOrganizationMemberRole(
                $organizationId,
                $ownerId,
                $ownerId,
                OrganizationRole::MEMBER,
            )
        );
    }
}