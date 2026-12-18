<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Application\Command\CreateOrganization;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Shared\Domain\Repository\TransactionManagerInterface;

final class CreateOrganizationHandlerTest extends TestCase
{
    public function testOrganizationAndOwnerMembershipAreCreated(): void
    {
        $creatorUserId = Uuid::v7();

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $transactions = $this->createMock(TransactionManagerInterface::class);

        $organizations
            ->expects(self::once())
            ->method('findBySlug')
            ->with('acme-inc')
            ->willReturn(null);

        $organizations
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (Organization $organization): bool =>
                    $organization->getName() === 'Acme Inc.'
                    && $organization->getSlug() === 'acme-inc'
            ));

        $memberships
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (OrganizationMembership $membership): bool =>
                    $membership->getUserId()->equals($creatorUserId)
                    && $membership->getRole() === OrganizationRole::OWNER
            ));

        $transactions
            ->expects(self::once())
            ->method('transactional')
            ->willReturnCallback(
                static fn (callable $operation): mixed => $operation()
            );

        $handler = new CreateOrganizationHandler(
            $organizations,
            $memberships,
            $transactions,
        );

        $id = $handler(
            new CreateOrganization('Acme Inc.', 'acme-inc', $creatorUserId)
        );

        self::assertInstanceOf(Uuid::class, $id);
    }

    public function testHandlerReturnsCreatedOrganizationId(): void
    {
        $creatorUserId = Uuid::v7();

        $organizations = $this->createStub(OrganizationRepositoryInterface::class);
        $memberships = $this->createStub(OrganizationMembershipRepositoryInterface::class);
        $transactions = $this->createStub(TransactionManagerInterface::class);

        $organizations
            ->method('findBySlug')
            ->willReturn(null);

        $transactions
            ->method('transactional')
            ->willReturnCallback(
                static fn (callable $operation): mixed => $operation()
            );

        $handler = new CreateOrganizationHandler(
            $organizations,
            $memberships,
            $transactions,
        );

        $id = $handler(
            new CreateOrganization('Example Ltd.', 'example', $creatorUserId)
        );

        self::assertTrue(Uuid::isValid($id->toRfc4122()));
    }

    public function testDuplicateSlugIsRejected(): void
    {
        $creatorUserId = Uuid::v7();
        $existingOrganization = new Organization('Existing Inc.', 'acme-inc');

        $organizations = $this->createMock(OrganizationRepositoryInterface::class);
        $memberships = $this->createMock(OrganizationMembershipRepositoryInterface::class);
        $transactions = $this->createMock(TransactionManagerInterface::class);

        $organizations
            ->expects(self::once())
            ->method('findBySlug')
            ->with('acme-inc')
            ->willReturn($existingOrganization);

        $organizations
            ->expects(self::never())
            ->method('save');

        $memberships
            ->expects(self::never())
            ->method('save');

        $transactions
            ->expects(self::once())
            ->method('transactional')
            ->willReturnCallback(
                static fn (callable $operation): mixed => $operation()
            );

        $handler = new CreateOrganizationHandler(
            $organizations,
            $memberships,
            $transactions,
        );

        $this->expectException(OrganizationSlugAlreadyExistsException::class);

        $handler(
            new CreateOrganization('New Inc.', 'acme-inc', $creatorUserId)
        );
    }
}
