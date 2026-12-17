<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Tests\Unit\Organization\Domain\Entity;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;

final class OrganizationTest extends TestCase
{
    public function testOrganizationCanBeCreated(): void
    {
        $organization = new Organization('Acme Inc.', 'acme-inc');

        self::assertSame('Acme Inc.', $organization->getName());
        self::assertSame('acme-inc', $organization->getSlug());
        self::assertSame('active', $organization->getStatus());
    }

    public function testNameIsTrimmed(): void
    {
        $organization = new Organization('  Acme Inc.  ', 'acme');

        self::assertSame('Acme Inc.', $organization->getName());
    }

    public function testSlugIsNormalized(): void
    {
        $organization = new Organization('Acme Inc.', '  ACME-INC  ');

        self::assertSame('acme-inc', $organization->getSlug());
    }

    public function testEmptyNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Organization('   ', 'acme');
    }

    public function testInvalidSlugIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Organization('Acme Inc.', 'invalid slug!');
    }

    public function testOrganizationStatusCanBeChanged(): void
    {
        $organization = new Organization('Acme Inc.', 'acme');

        $organization->suspend();
        self::assertSame('suspended', $organization->getStatus());

        $organization->activate();
        self::assertSame('active', $organization->getStatus());

        $organization->archive();
        self::assertSame('archived', $organization->getStatus());
    }
}