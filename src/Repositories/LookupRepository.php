<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Tag;
use PDO;

final class LookupRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return Category[] */
    public function getAllCategories(): array
    {
        $sql = 'SELECT c.id, c.name, c.color, c.created_at, COUNT(t.id) AS task_count
                FROM categories c
                LEFT JOIN tasks t ON t.category_id = c.id
                GROUP BY c.id, c.name, c.color, c.created_at
                ORDER BY c.name ASC';
        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn(array $r): Category => Category::fromArray($r), $rows);
    }

    /** @return Priority[] */
    public function getAllPriorities(): array
    {
        $sql = 'SELECT id, name, level, color FROM priorities ORDER BY level ASC';
        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn(array $r): Priority => Priority::fromArray($r), $rows);
    }

    /** @return Status[] */
    public function getAllStatuses(): array
    {
        $sql = 'SELECT id, name, slug, sort_order FROM statuses ORDER BY sort_order ASC, id ASC';
        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn(array $r): Status => Status::fromArray($r), $rows);
    }

    public function getStatusById(int $id): ?Status
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug, sort_order FROM statuses WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Status::fromArray($row) : null;
    }

    /** @return Tag[] */
    public function getAllTags(): array
    {
        $sql = 'SELECT tg.id, tg.name, tg.color, COUNT(tt.task_id) AS task_count
                FROM tags tg
                LEFT JOIN task_tags tt ON tt.tag_id = tg.id
                GROUP BY tg.id, tg.name, tg.color
                ORDER BY tg.name ASC';
        $rows = $this->pdo->query($sql)->fetchAll();
        return array_map(static fn(array $r): Tag => Tag::fromArray($r), $rows);
    }

    public function createCategory(Category $category): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO categories (name, color) VALUES (:name, :color)');
        $stmt->execute([
            ':name' => trim($category->getName()),
            ':color' => $category->getColor(),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteCategory(int $id): bool
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE category_id = :id');
        $check->execute([':id' => $id]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function createTag(Tag $tag): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO tags (name, color) VALUES (:name, :color)');
        $stmt->execute([
            ':name' => trim($tag->getName()),
            ':color' => $tag->getColor(),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteTag(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
