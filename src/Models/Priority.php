<?php
declare(strict_types=1);

namespace App\Models;

final class Priority
{
    public function __construct(
        private ?int $id,
        private string $name,
        private int $level,
        private string $color = '#64748b'
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['name'] ?? ''),
            (int) ($row['level'] ?? 1),
            (string) ($row['color'] ?? '#64748b')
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

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getColor(): string
    {
        return $this->color;
    }
}
