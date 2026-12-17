<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Organization\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use VVK\AI\Platform\Shared\Domain\Entity\AbstractEntity;

#[ORM\Entity]
#[ORM\Table(name: 'organizations')]
class Organization extends AbstractEntity
{
    #[ORM\Column(length: 160)]
    private string $name;

    #[ORM\Column(length: 100, unique: true)]
    private string $slug;

    #[ORM\Column(length: 20)]
    private string $status = 'active';

    public function __construct(string $name, string $slug)
    {
        parent::__construct();

        $this->rename($name);
        $this->changeSlug($slug);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function rename(string $name): void
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 160) {
            throw new \InvalidArgumentException(
                'Organization name must contain between 1 and 160 characters.'
            );
        }

        $this->name = $name;
    }

    public function changeSlug(string $slug): void
    {
        $slug = strtolower(trim($slug));

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new \InvalidArgumentException('Invalid organization slug.');
        }

        if (strlen($slug) > 100) {
            throw new \InvalidArgumentException('Organization slug is too long.');
        }

        $this->slug = $slug;
    }

    public function suspend(): void
    {
        $this->status = 'suspended';
    }

    public function activate(): void
    {
        $this->status = 'active';
    }

    public function archive(): void
    {
        $this->status = 'archived';
    }
}