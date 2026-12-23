<?php
declare(strict_types=1);

namespace App\Models;

final class Status
{
    public function __construct(
        private ?int $id,
        private string $name,
        private string $slug,
        private int $sortOrder = 0
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['name'] ?? ''),
            (string) ($row['slug'] ?? ''),
            (int) ($row['sort_order'] ?? 0)
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function isCompleted(): bool
    {
        return $this->slug === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->slug === 'cancelled';
    }

    public function isClosed(): bool
    {
        return $this->isCompleted() || $this->isCancelled();
    }
}
