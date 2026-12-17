<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Infrastructure\Persistence\Doctrine\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use VVK\AI\Platform\Organization\Domain\Entity\Organization;
use VVK\AI\Platform\Organization\Domain\Repository\OrganizationRepositoryInterface;
use VVK\AI\Platform\Organization\Domain\Exception\OrganizationSlugAlreadyExistsException;

final class DoctrineOrganizationRepository extends ServiceEntityRepository implements OrganizationRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organization::class);
    }

    public function save(Organization $organization): void
    {
        $entityManager = $this->getEntityManager();

        $entityManager->persist($organization);

        try {
             $entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw OrganizationSlugAlreadyExistsException::forSlug(
                $organization->getSlug()
            );
        }
    }

    public function remove(Organization $organization): void
    {
        $this->getEntityManager()->remove($organization);
        $this->getEntityManager()->flush();
    }

    public function findById(string $id): ?Organization
    {
        return $this->find($id);
    }

    public function findBySlug(string $slug): ?Organization
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}