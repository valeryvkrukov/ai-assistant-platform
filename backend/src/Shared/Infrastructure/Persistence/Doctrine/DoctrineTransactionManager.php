<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Shared\Infrastructure\Persistence\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use VVK\AI\Platform\Shared\Domain\Repository\TransactionManagerInterface;

final readonly class DoctrineTransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function transactional(callable $operation): mixed
    {
        return $this->entityManager->wrapInTransaction(
            static fn () => $operation()
        );
    }
}