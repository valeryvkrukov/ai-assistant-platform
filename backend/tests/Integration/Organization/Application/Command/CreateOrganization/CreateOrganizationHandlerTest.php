<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Application\Command\CreateOrganization;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationMembershipStatus;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;

final class CreateOrganizationHandlerTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private CreateOrganizationHandler $handler;
    private OrganizationRepositoryInterface $organizations;
    private OrganizationMembershipRepositoryInterface $memberships;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->handler = $container->get(CreateOrganizationHandler::class);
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

    public function testOrganizationIsCreatedWithOwnerMembership(): void
    {
        $creatorUserId = Uuid::v7();

        $organizationId = ($this->handler)(
            new CreateOrganization(
                'Integration Test Inc.',
                'integration-test-owner',
                $creatorUserId,
            )
        );

        $organization = $this->organizations->findById(
            $organizationId->toRfc4122()
        );

        self::assertNotNull($organization);

        $membership = $this->memberships->findByOrganizationAndUser(
            $organization,
            $creatorUserId,
        );

        self::assertNotNull($membership);
        self::assertSame(OrganizationRole::OWNER, $membership->getRole());
        self::assertSame(
            OrganizationMembershipStatus::ACTIVE,
            $membership->getStatus(),
        );
    }
}
