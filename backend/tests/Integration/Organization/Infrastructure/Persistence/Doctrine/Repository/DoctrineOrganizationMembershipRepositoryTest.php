<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Infrastructure\Persistence\Doctrine\Repository;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;

final class DoctrineOrganizationMembershipRepositoryTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private OrganizationMembershipRepositoryInterface $repository;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->repository = $container->get(OrganizationMembershipRepositoryInterface::class);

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

    public function testMembershipCanBeSavedAndFoundById(): void
    {
        $organization = new Organization('Membership Test Inc.', 'membership-id-test');

        $this->entityManager->persist($organization);

        $membership = new OrganizationMembership(
            $organization,
            Uuid::v7(),
            OrganizationRole::MEMBER,
        );

        $this->repository->save($membership);

        $found = $this->repository->findById($membership->getId());

        self::assertNotNull($found);
        self::assertSame(
            $membership->getId()->toRfc4122(),
            $found->getId()->toRfc4122(),
        );
        self::assertSame(OrganizationRole::MEMBER, $found->getRole());
    }

    public function testMembershipCanBeFoundByOrganizationAndUser(): void
    {
        $organization = new Organization('Membership Lookup Inc.', 'membership-lookup-test');
        $this->entityManager->persist($organization);

        $userId = Uuid::v7();

        $membership = new OrganizationMembership($organization, $userId);
        $this->repository->save($membership);

        $found = $this->repository->findByOrganizationAndUser(
            $organization,
            $userId,
        );

        self::assertNotNull($found);
        self::assertSame(
            $membership->getId()->toRfc4122(),
            $found->getId()->toRfc4122(),
        );
    }

    public function testUnknownMembershipReturnsNull(): void
    {
        $organization = new Organization('Unknown Membership Inc.', 'unknown-membership-test');
        $this->entityManager->persist($organization);

        self::assertNull(
            $this->repository->findByOrganizationAndUser(
                $organization,
                Uuid::v7(),
            )
        );
    }

    public function testMembershipCanBeRemoved(): void
    {
        $organization = new Organization('Remove Membership Inc.', 'remove-membership-test');
        $this->entityManager->persist($organization);

        $membership = new OrganizationMembership(
            $organization,
            Uuid::v7(),
        );

        $this->repository->save($membership);
        $this->repository->remove($membership);

        self::assertNull(
            $this->repository->findById($membership->getId())
        );
    }
}