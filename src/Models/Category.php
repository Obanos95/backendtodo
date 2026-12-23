<?php
declare(strict_types=1);

namespace App\Models;

final class Category
{
    public function __construct(
        private ?int $id,
        private string $name,
        private string $color = '#2563eb',
        private ?string $createdAt = null,
        private int $taskCount = 0
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['name'] ?? ''),
            (string) ($row['color'] ?? '#2563eb'),
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            isset($row['task_count']) ? (int) $row['task_count'] : 0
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

    public function getColor(): string
    {
        return $this->color;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getTaskCount(): int
    {
        return $this->taskCount;
    }

    public function validate(): array
    {
        $errors = [];
        $trimmed = trim($this->name);
        if ($trimmed === '' || mb_strlen($trimmed) > 60) {
            $errors[] = 'Category name must be between 1 and 60 characters.';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $this->color)) {
            $errors[] = 'Category color must be a valid hex code.';
        }
        return $errors;
    }
}
