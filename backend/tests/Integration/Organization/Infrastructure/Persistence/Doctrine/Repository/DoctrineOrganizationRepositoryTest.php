<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Integration\Organization\Infrastructure\Persistence\Doctrine\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;

final class DoctrineOrganizationRepositoryTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;
    private OrganizationRepositoryInterface $repository;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->repository = $container->get(OrganizationRepositoryInterface::class);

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

    public function testOrganizationCanBeSavedAndFoundById(): void
    {
        $organization = new Organization('Acme Inc.', 'acme-id-test');

        $this->repository->save($organization);

        $found = $this->repository->findById(
            $organization->getId()->toRfc4122()
        );

        self::assertNotNull($found);
        self::assertSame('Acme Inc.', $found->getName());
        self::assertSame('acme-id-test', $found->getSlug());
    }

    public function testOrganizationCanBeFoundBySlug(): void
    {
        $organization = new Organization('Example Ltd.', 'example-slug-test');

        $this->repository->save($organization);

        $found = $this->repository->findBySlug('example-slug-test');

        self::assertNotNull($found);
        self::assertSame(
            $organization->getId()->toRfc4122(),
            $found->getId()->toRfc4122()
        );
    }

    public function testUnknownSlugReturnsNull(): void
    {
        self::assertNull(
            $this->repository->findBySlug('non-existent-organization')
        );
    }

    public function testDuplicateSlugIsRejected(): void
    {
        $first = new Organization('First Inc.', 'duplicate-slug-test');
        $second = new Organization('Second Inc.', 'duplicate-slug-test');

        $this->repository->save($first);
        
        try {
            $this->repository->save($second);
            
            self::fail('Expected a duplicate slug exception.');
        } catch (OrganizationSlugAlreadyExistsException) {
            self::assertFalse(
                $this->entityManager->isOpen(),
                'EntityManager should be closed after a failed flush.'
            );
        }
    }

    public function testOrganizationCanBeRemoved(): void
    {
        $organization = new Organization('Delete Me Inc.', 'delete-me-test');
        
        $this->repository->save($organization);
        $this->repository->remove($organization);
        
        self::assertNull(
            $this->repository->findById(
                $organization->getId()->toRfc4122()
            )
        );
    }
}