<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Shared\Domain\Repository;

interface TransactionManagerInterface
{
    public function transactional(callable $operation): mixed;
}