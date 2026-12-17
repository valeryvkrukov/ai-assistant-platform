<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Infrastructure\Persistence\Doctrine\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Entity\OrganizationMembership;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationMembershipRepositoryInterface;

final class DoctrineOrganizationMembershipRepository extends ServiceEntityRepository implements OrganizationMembershipRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrganizationMembership::class);
    }

    public function save(OrganizationMembership $membership): void
    {
        $entityManager = $this->getEntityManager();

        $entityManager->persist($membership);
        $entityManager->flush();
    }

    public function remove(OrganizationMembership $membership): void
    {
        $entityManager = $this->getEntityManager();

        $entityManager->remove($membership);
        $entityManager->flush();
    }

    public function findById(Uuid $id): ?OrganizationMembership
    {
        return $this->find($id);
    }

    public function findByOrganizationAndUser(
        Organization $organization,
        Uuid $userId,
    ): ?OrganizationMembership {

        return $this->findOneBy([
            'organization' => $organization,
            'userId' => $userId,
        ]);
    }
}
