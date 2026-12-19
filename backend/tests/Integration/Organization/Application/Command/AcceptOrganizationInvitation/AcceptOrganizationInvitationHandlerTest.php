<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Application\Command\AcceptOrganizationInvitation;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation\AcceptOrganizationInvitation;
use VVK\AI\Platform\Organization\Application\Command\AcceptOrganizationInvitation\AcceptOrganizationInvitationHandler;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganization;
use VVK\AI\Platform\Organization\Application\Command\InviteMemberToOrganization\InviteMemberToOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\InvalidOrganizationMembershipStateException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class AcceptOrganizationInvitationHandlerTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private CreateOrganizationHandler $createOrganizationHandler;
    private InviteMemberToOrganizationHandler $inviteHandler;
    private AcceptOrganizationInvitationHandler $acceptHandler;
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
        $this->acceptHandler = $container->get(AcceptOrganizationInvitationHandler::class);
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

    public function testInvitedMemberCanAcceptInvitationAndPersistActiveStatus(): void
    {
        $ownerId = Uuid::v7();
        $invitedUserId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Accept Invite Org',
                'accept-invite-org',
                $ownerId,
            )
        );

        $membershipId = ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $invitedUserId,
                OrganizationRole::MEMBER,
            )
        );

        ($this->acceptHandler)(
            new AcceptOrganizationInvitation(
                $organizationId,
                $invitedUserId,
            )
        );

        $this->entityManager->clear();

        $membership = $this->memberships->findById($membershipId);
        self::assertNotNull($membership);
        self::assertSame(OrganizationMembershipStatus::ACTIVE, $membership->getStatus());
    }

    public function testCannotAcceptAlreadyAcceptedInvitation(): void
    {
        $ownerId = Uuid::v7();
        $invitedUserId = Uuid::v7();

        $organizationId = ($this->createOrganizationHandler)(
            new CreateOrganization(
                'Double Accept Org',
                'double-accept-org',
                $ownerId,
            )
        );

        ($this->inviteHandler)(
            new InviteMemberToOrganization(
                $organizationId,
                $ownerId,
                $invitedUserId,
            )
        );

        ($this->acceptHandler)(
            new AcceptOrganizationInvitation(
                $organizationId,
                $invitedUserId,
            )
        );

        $this->expectException(InvalidOrganizationMembershipStateException::class);

        ($this->acceptHandler)(
            new AcceptOrganizationInvitation(
                $organizationId,
                $invitedUserId,
            )
        );
    }
}
