<?php
declare(strict_types=1);

namespace App\Models;

final class Task
{
    /** @var Tag[] */
    private array $tags = [];

    public function __construct(
        private ?int $id,
        private string $title,
        private ?string $description,
        private int $categoryId,
        private int $priorityId,
        private int $statusId,
        private ?string $dueDate = null,
        private int $completionPct = 0,
        private bool $isArchived = false,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
        private ?Category $category = null,
        private ?Priority $priority = null,
        private ?Status $status = null
    ) {
    }

    public static function fromJoinedRow(array $row): self
    {
        $category = isset($row['category_name'])
            ? new Category(
                (int) $row['category_id'],
                (string) $row['category_name'],
                (string) ($row['category_color'] ?? '#2563eb')
            )
            : null;

        $priority = isset($row['priority_name'])
            ? new Priority(
                (int) $row['priority_id'],
                (string) $row['priority_name'],
                (int) ($row['priority_level'] ?? 1),
                (string) ($row['priority_color'] ?? '#64748b')
            )
            : null;

        $status = isset($row['status_name'])
            ? new Status(
                (int) $row['status_id'],
                (string) $row['status_name'],
                (string) ($row['status_slug'] ?? ''),
                (int) ($row['status_sort_order'] ?? 0)
            )
            : null;

        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['title'] ?? ''),
            isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null,
            (int) ($row['category_id'] ?? 0),
            (int) ($row['priority_id'] ?? 0),
            (int) ($row['status_id'] ?? 0),
            isset($row['due_date']) && $row['due_date'] !== '' ? (string) $row['due_date'] : null,
            (int) ($row['completion_pct'] ?? 0),
            !empty($row['is_archived']),
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            $category,
            $priority,
            $status
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function getPriorityId(): int
    {
        return $this->priorityId;
    }

    public function getStatusId(): int
    {
        return $this->statusId;
    }

    public function getDueDate(): ?string
    {
        return $this->dueDate;
    }

    public function getCompletionPct(): int
    {
        return $this->completionPct;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function getPriority(): ?Priority
    {
        return $this->priority;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    /** @return Tag[] */
    public function getTags(): array
    {
        return $this->tags;
    }

    /** @param Tag[] $tags */
    public function setTags(array $tags): void
    {
        $this->tags = $tags;
    }

    /** @return int[] */
    public function getTagIds(): array
    {
        $ids = [];
        foreach ($this->tags as $tag) {
            if ($tag->getId() !== null) {
                $ids[] = $tag->getId();
            }
        }
        return $ids;
    }

    public function isCompleted(): bool
    {
        return $this->status !== null && $this->status->isCompleted();
    }

    public function isCancelled(): bool
    {
        return $this->status !== null && $this->status->isCancelled();
    }

    public function isClosed(): bool
    {
        return $this->status !== null && $this->status->isClosed();
    }

    public function isOverdue(): bool
    {
        if ($this->dueDate === null || $this->isClosed() || $this->isArchived) {
            return false;
        }
        return $this->dueDate < date('Y-m-d');
    }

    public function isDueSoon(int $days = 3): bool
    {
        if ($this->dueDate === null || $this->isClosed() || $this->isArchived) {
            return false;
        }
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime("+{$days} days"));
        return $this->dueDate >= $today && $this->dueDate <= $limit;
    }

    /** @return string[] */
    public function validate(): array
    {
        $errors = [];
        $trimmedTitle = trim($this->title);
        if ($trimmedTitle === '') {
            $errors[] = 'Task title is required.';
        } elseif (mb_strlen($trimmedTitle) > 150) {
            $errors[] = 'Task title cannot exceed 150 characters.';
        }

        if ($this->description !== null && mb_strlen($this->description) > 5000) {
            $errors[] = 'Description cannot exceed 5000 characters.';
        }

        if ($this->categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }
        if ($this->priorityId <= 0) {
            $errors[] = 'Please select a valid priority.';
        }
        if ($this->statusId <= 0) {
            $errors[] = 'Please select a valid status.';
        }

        if ($this->dueDate !== null && $this->dueDate !== '') {
            $dt = \DateTime::createFromFormat('Y-m-d', $this->dueDate);
            if ($dt === false || $dt->format('Y-m-d') !== $this->dueDate) {
                $errors[] = 'Due date must be a valid YYYY-MM-DD date.';
            }
        }

        if ($this->completionPct < 0 || $this->completionPct > 100) {
            $errors[] = 'Completion percentage must be between 0 and 100.';
        }

        return $errors;
    }
}
