<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Application\Command\CreateOrganization;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganization;
use VVK\AI\Platform\Organization\Application\Command\CreateOrganization\CreateOrganizationHandler;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;

final class CreateOrganizationHandlerTest extends TestCase
{
    public function testOrganizationIsCreatedAndSaved(): void
    {
        $repository = $this->createMock(OrganizationRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findBySlug')
            ->with('acme-inc')
            ->willReturn(null);

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (Organization $organization): bool =>
                    $organization->getName() === 'Acme Inc.'
                    && $organization->getSlug() === 'acme-inc'
            ));

        $handler = new CreateOrganizationHandler($repository);

        $id = $handler(new CreateOrganization('Acme Inc.', 'acme-inc'));

        self::assertInstanceOf(Uuid::class, $id);
    }

    public function testHandlerReturnsCreatedOrganizationId(): void
    {
        $repository = $this->createMock(OrganizationRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findBySlug')
            ->with('example')
            ->willReturn(null);

        $repository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(
                static function (Organization $organization): void {
                    // The repository receives the newly created entity.
                    self::assertNotNull($organization->getId());
                }
            );

        $handler = new CreateOrganizationHandler($repository);

        $id = $handler(new CreateOrganization('Example Ltd.', 'example'));

        self::assertTrue(Uuid::isValid($id->toRfc4122()));
    }

    public function testDuplicateSlugIsRejected(): void
    {
        $existingOrganization = new Organization('Existing Inc.', 'acme-inc');

        $repository = $this->createMock(OrganizationRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findBySlug')
            ->with('acme-inc')
            ->willReturn($existingOrganization);

        $repository
            ->expects(self::never())
            ->method('save');

        $handler = new CreateOrganizationHandler($repository);

        $this->expectException(OrganizationSlugAlreadyExistsException::class);

        $handler(new CreateOrganization('New Inc.', 'acme-inc'));
    }
}