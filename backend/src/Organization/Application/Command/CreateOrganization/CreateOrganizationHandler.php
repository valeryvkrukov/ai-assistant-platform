<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Application\Command\CreateOrganization;

use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Enum\OrganizationRole;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Shared\Domain\Repository\TransactionManagerInterface;

final readonly class CreateOrganizationHandler
{
    public function __construct(
        private OrganizationRepositoryInterface $organizations,
        private OrganizationMembershipRepositoryInterface $memberships,
        private TransactionManagerInterface $transactions
    ) {
    }

    public function __invoke(CreateOrganization $command): Uuid
    {
        return $this->transactions->transactional(
            function () use ($command): Uuid {
                $organization = new Organization(
                    $command->name,
                    $command->slug,
                );

                $slug = $organization->getSlug();

                if ($this->organizations->findBySlug($slug) !== null) {
                    throw OrganizationSlugAlreadyExistsException::forSlug($slug);
                }

                $membership = new OrganizationMembership(
                    $organization,
                    $command->creatorUserId,
                    OrganizationRole::OWNER
                );
                $membership->activate();

                $this->organizations->save($organization);
                $this->memberships->save($membership);

                return $organization->getId();
            }
        );
    }
}