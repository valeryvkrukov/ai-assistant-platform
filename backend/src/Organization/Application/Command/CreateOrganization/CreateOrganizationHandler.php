<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\CreateOrganization;

use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;
use Symfony\Component\Uid\Uuid;

final readonly class CreateOrganizationHandler
{
    public function __construct(
        private OrganizationRepositoryInterface $organizations,
    ) {
    }

    public function __invoke(CreateOrganization $command): Uuid
    {
        $organization = new Organization(
            $command->name,
            $command->slug,
        );

        $slug = $organization->getSlug();

        if ($this->organizations->findBySlug($slug) !== null) {
            throw OrganizationSlugAlreadyExistsException::forSlug($slug);
        }

        $this->organizations->save($organization);

        return $organization->getId();
    }
}