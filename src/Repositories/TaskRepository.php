<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Tag;
use App\Models\Task;
use PDO;
use Throwable;

final class TaskRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Fetch tasks with multi-table JOINs, server-side SQL filters, and safe allow-listed sorting.
     *
     * @param array<string, mixed> $filters
     * @return Task[]
     */
    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT DISTINCT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived, t.created_at, t.updated_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses s ON s.id = t.status_id';

        $joins = [];
        $where = [];
        $params = [];

        if (!empty($filters['tag_id'])) {
            $joins[] = 'INNER JOIN task_tags tt_filter ON tt_filter.task_id = t.id';
            $where[] = 'tt_filter.tag_id = :tag_id';
            $params[':tag_id'] = (int) $filters['tag_id'];
        }

        $archivedMode = (string) ($filters['archived'] ?? 'active');
        if ($archivedMode === 'active') {
            $where[] = 't.is_archived = 0';
        } elseif ($archivedMode === 'archived') {
            $where[] = 't.is_archived = 1';
        }

        if (!empty($filters['category_id'])) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['priority_id'])) {
            $where[] = 't.priority_id = :priority_id';
            $params[':priority_id'] = (int) $filters['priority_id'];
        }

        if (!empty($filters['status_id'])) {
            $where[] = 't.status_id = :status_id';
            $params[':status_id'] = (int) $filters['status_id'];
        }

        if (!empty($filters['search'])) {
            $like = '%' . trim((string) $filters['search']) . '%';
            $where[] = '(t.title LIKE :search_title OR t.description LIKE :search_desc)';
            $params[':search_title'] = $like;
            $params[':search_desc'] = $like;
        }

        if (!empty($filters['date_from'])) {
            $where[] = 't.due_date >= :date_from';
            $params[':date_from'] = (string) $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 't.due_date <= :date_to';
            $params[':date_to'] = (string) $filters['date_to'];
        }

        if (!empty($filters['overdue_only'])) {
            $where[] = "t.due_date IS NOT NULL AND t.due_date < CURDATE() AND s.slug NOT IN ('completed', 'cancelled') AND t.is_archived = 0";
        }

        if ($joins !== []) {
            $sql .= ' ' . implode(' ', $joins);
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $orderBy = match ((string) ($filters['sort'] ?? 'due_date_asc')) {
            'due_date_desc' => 't.due_date IS NULL ASC, t.due_date DESC, p.level DESC',
            'priority_desc' => 'p.level DESC, t.due_date IS NULL ASC, t.due_date ASC',
            'priority_asc' => 'p.level ASC, t.due_date IS NULL ASC, t.due_date ASC',
            'created_desc' => 't.created_at DESC, t.id DESC',
            'title_asc' => 't.title ASC',
            'completion_desc' => 't.completion_pct DESC, t.updated_at DESC',
            default => 't.due_date IS NULL ASC, t.due_date ASC, p.level DESC',
        };

        $sql .= ' ORDER BY ' . $orderBy;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $tasks = array_map(static fn(array $r): Task => Task::fromJoinedRow($r), $rows);
        $this->hydrateTags($tasks);

        return $tasks;
    }

    public function findById(int $id): ?Task
    {
        $sql = 'SELECT
                    t.id, t.title, t.description, t.category_id, t.priority_id, t.status_id,
                    t.due_date, t.completion_pct, t.is_archived, t.created_at, t.updated_at,
                    c.name AS category_name, c.color AS category_color,
                    p.name AS priority_name, p.level AS priority_level, p.color AS priority_color,
                    s.name AS status_name, s.slug AS status_slug, s.sort_order AS status_sort_order
                FROM tasks t
                INNER JOIN categories c ON c.id = t.category_id
                INNER JOIN priorities p ON p.id = t.priority_id
                INNER JOIN statuses s ON s.id = t.status_id
                WHERE t.id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $task = Task::fromJoinedRow($row);
        $this->hydrateTags([$task]);
        return $task;
    }

    /** @param int[] $tagIds */
    public function create(Task $task, array $tagIds): int
    {
        $this->pdo->beginTransaction();
        try {
            $completionPct = $this->normalizeCompletionForStatus($task->getStatusId(), $task->getCompletionPct());

            $stmt = $this->pdo->prepare(
                'INSERT INTO tasks (title, description, category_id, priority_id, status_id, due_date, completion_pct, is_archived)
                 VALUES (:title, :description, :category_id, :priority_id, :status_id, :due_date, :completion_pct, :is_archived)'
            );
            $stmt->execute([
                ':title' => trim($task->getTitle()),
                ':description' => $task->getDescription() !== null ? trim($task->getDescription()) : null,
                ':category_id' => $task->getCategoryId(),
                ':priority_id' => $task->getPriorityId(),
                ':status_id' => $task->getStatusId(),
                ':due_date' => $task->getDueDate(),
                ':completion_pct' => $completionPct,
                ':is_archived' => $task->isArchived() ? 1 : 0,
            ]);

            $taskId = (int) $this->pdo->lastInsertId();
            $this->syncTags($taskId, $tagIds);

            $this->pdo->commit();
            return $taskId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @param int[] $tagIds */
    public function update(Task $task, array $tagIds): bool
    {
        $taskId = $task->getId();
        if ($taskId === null) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $completionPct = $this->normalizeCompletionForStatus($task->getStatusId(), $task->getCompletionPct());

            $stmt = $this->pdo->prepare(
                'UPDATE tasks
                 SET title = :title,
                     description = :description,
                     category_id = :category_id,
                     priority_id = :priority_id,
                     status_id = :status_id,
                     due_date = :due_date,
                     completion_pct = :completion_pct,
                     is_archived = :is_archived
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title' => trim($task->getTitle()),
                ':description' => $task->getDescription() !== null ? trim($task->getDescription()) : null,
                ':category_id' => $task->getCategoryId(),
                ':priority_id' => $task->getPriorityId(),
                ':status_id' => $task->getStatusId(),
                ':due_date' => $task->getDueDate(),
                ':completion_pct' => $completionPct,
                ':is_archived' => $task->isArchived() ? 1 : 0,
                ':id' => $taskId,
            ]);

            $this->syncTags($taskId, $tagIds);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(int $taskId, int $statusId): bool
    {
        $slugStmt = $this->pdo->prepare('SELECT slug FROM statuses WHERE id = :id');
        $slugStmt->execute([':id' => $statusId]);
        $slug = $slugStmt->fetchColumn();
        if ($slug === false) {
            return false;
        }

        if ($slug === 'completed') {
            $sql = 'UPDATE tasks SET status_id = :status_id, completion_pct = 100 WHERE id = :id';
        } elseif ($slug === 'pending') {
            $sql = 'UPDATE tasks SET status_id = :status_id, completion_pct = CASE WHEN completion_pct = 100 THEN 0 ELSE completion_pct END WHERE id = :id';
        } elseif ($slug === 'cancelled') {
            $sql = 'UPDATE tasks SET status_id = :status_id WHERE id = :id';
        } else {
            $sql = 'UPDATE tasks SET status_id = :status_id, completion_pct = CASE WHEN completion_pct = 100 OR completion_pct = 0 THEN 50 ELSE completion_pct END WHERE id = :id';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':status_id' => $statusId,
            ':id' => $taskId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function setArchived(int $taskId, bool $archived): bool
    {
        $stmt = $this->pdo->prepare('UPDATE tasks SET is_archived = :archived WHERE id = :id');
        $stmt->execute([
            ':archived' => $archived ? 1 : 0,
            ':id' => $taskId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $taskId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $taskId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Dashboard summary counts calculated strictly in SQL.
     *
     * @return array<string, mixed>
     */
    public function getDashboardSummary(): array
    {
        $statusSql = 'SELECT s.id, s.name, s.slug, COUNT(t.id) AS total
                      FROM statuses s
                      LEFT JOIN tasks t ON t.status_id = s.id AND t.is_archived = 0
                      GROUP BY s.id, s.name, s.slug, s.sort_order
                      ORDER BY s.sort_order ASC, s.id ASC';
        $byStatus = $this->pdo->query($statusSql)->fetchAll();

        $kpiSql = "SELECT
                       COUNT(*) AS total_active,
                       SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                       SUM(CASE WHEN t.due_date IS NOT NULL AND t.due_date < CURDATE() AND s.slug NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) AS overdue_count,
                       SUM(CASE WHEN t.due_date IS NOT NULL AND t.due_date >= CURDATE() AND t.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND s.slug NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) AS upcoming_count,
                       COALESCE(ROUND(AVG(t.completion_pct), 1), 0) AS avg_completion
                   FROM tasks t
                   INNER JOIN statuses s ON s.id = t.status_id
                   WHERE t.is_archived = 0";
        $kpi = $this->pdo->query($kpiSql)->fetch() ?: [];

        $archivedCount = (int) $this->pdo->query('SELECT COUNT(*) FROM tasks WHERE is_archived = 1')->fetchColumn();

        $totalActive = (int) ($kpi['total_active'] ?? 0);
        $completedCount = (int) ($kpi['completed_count'] ?? 0);
        $completionRate = $totalActive > 0 ? round(($completedCount / $totalActive) * 100, 1) : 0.0;

        return [
            'by_status' => $byStatus,
            'total_active' => $totalActive,
            'completed_count' => $completedCount,
            'overdue_count' => (int) ($kpi['overdue_count'] ?? 0),
            'upcoming_count' => (int) ($kpi['upcoming_count'] ?? 0),
            'archived_count' => $archivedCount,
            'avg_completion' => (float) ($kpi['avg_completion'] ?? 0),
            'completion_rate' => $completionRate,
        ];
    }

    /**
     * Filtered SQL aggregations for reports and Chart.js visualizations.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getStatistics(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (empty($filters['include_archived'])) {
            $where[] = 't.is_archived = 0';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['priority_id'])) {
            $where[] = 't.priority_id = :priority_id';
            $params[':priority_id'] = (int) $filters['priority_id'];
        }
        if (!empty($filters['status_id'])) {
            $where[] = 't.status_id = :status_id';
            $params[':status_id'] = (int) $filters['status_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(t.created_at) >= :date_from';
            $params[':date_from'] = (string) $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(t.created_at) <= :date_to';
            $params[':date_to'] = (string) $filters['date_to'];
        }

        $whereClause = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $totalsSql = "SELECT
                          COUNT(*) AS total,
                          SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed,
                          SUM(CASE WHEN t.due_date IS NOT NULL AND t.due_date < CURDATE() AND s.slug NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) AS overdue,
                          COALESCE(ROUND(AVG(t.completion_pct), 1), 0) AS avg_completion
                      FROM tasks t
                      INNER JOIN statuses s ON s.id = t.status_id" . $whereClause;
        $stmt = $this->pdo->prepare($totalsSql);
        $stmt->execute($params);
        $totals = $stmt->fetch() ?: ['total' => 0, 'completed' => 0, 'overdue' => 0, 'avg_completion' => 0];
        $totalCount = (int) $totals['total'];
        $completedCount = (int) $totals['completed'];
        $totals['completion_rate'] = $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 1) : 0.0;

        $statusSql = "SELECT s.name AS label, s.slug, COUNT(t.id) AS total
                      FROM tasks t
                      INNER JOIN statuses s ON s.id = t.status_id" . $whereClause . "
                      GROUP BY s.id, s.name, s.slug, s.sort_order
                      ORDER BY s.sort_order ASC";
        $stmt = $this->pdo->prepare($statusSql);
        $stmt->execute($params);
        $byStatus = $stmt->fetchAll();

        $prioritySql = "SELECT p.name AS label, p.color, COUNT(t.id) AS total
                        FROM tasks t
                        INNER JOIN priorities p ON p.id = t.priority_id" . $whereClause . "
                        GROUP BY p.id, p.name, p.level, p.color
                        ORDER BY p.level ASC";
        $stmt = $this->pdo->prepare($prioritySql);
        $stmt->execute($params);
        $byPriority = $stmt->fetchAll();

        $categorySql = "SELECT c.name AS label, c.color, COUNT(t.id) AS total,
                               COALESCE(ROUND(AVG(t.completion_pct), 1), 0) AS avg_completion
                        FROM tasks t
                        INNER JOIN categories c ON c.id = t.category_id" . $whereClause . "
                        GROUP BY c.id, c.name, c.color
                        ORDER BY total DESC, c.name ASC";
        $stmt = $this->pdo->prepare($categorySql);
        $stmt->execute($params);
        $byCategory = $stmt->fetchAll();

        $tagSql = "SELECT tg.name AS label, tg.color, COUNT(DISTINCT t.id) AS total,
                          SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed
                   FROM tasks t
                   INNER JOIN statuses s ON s.id = t.status_id
                   INNER JOIN task_tags tt ON tt.task_id = t.id
                   INNER JOIN tags tg ON tg.id = tt.tag_id" . $whereClause . "
                   GROUP BY tg.id, tg.name, tg.color
                   ORDER BY total DESC, tg.name ASC";
        $stmt = $this->pdo->prepare($tagSql);
        $stmt->execute($params);
        $byTag = $stmt->fetchAll();

        $monthlySql = "SELECT DATE_FORMAT(t.created_at, '%Y-%m') AS month_key,
                              COUNT(*) AS created_count,
                              SUM(CASE WHEN s.slug = 'completed' THEN 1 ELSE 0 END) AS completed_count
                       FROM tasks t
                       INNER JOIN statuses s ON s.id = t.status_id" . $whereClause . "
                       GROUP BY DATE_FORMAT(t.created_at, '%Y-%m')
                       ORDER BY month_key ASC";
        $stmt = $this->pdo->prepare($monthlySql);
        $stmt->execute($params);
        $monthly = $stmt->fetchAll();

        return [
            'totals' => $totals,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'by_category' => $byCategory,
            'by_tag' => $byTag,
            'monthly' => $monthly,
        ];
    }

    /** @param Task[] $tasks */
    private function hydrateTags(array $tasks): void
    {
        if ($tasks === []) {
            return;
        }

        $ids = [];
        foreach ($tasks as $task) {
            if ($task->getId() !== null) {
                $ids[] = $task->getId();
            }
        }
        if ($ids === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = "SELECT tt.task_id, tg.id, tg.name, tg.color
                FROM task_tags tt
                INNER JOIN tags tg ON tg.id = tt.tag_id
                WHERE tt.task_id IN ({$placeholders})
                ORDER BY tg.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($ids);

        /** @var array<int, Tag[]> $grouped */
        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $taskId = (int) $row['task_id'];
            $grouped[$taskId][] = Tag::fromArray($row);
        }

        foreach ($tasks as $task) {
            $tid = $task->getId();
            if ($tid !== null && isset($grouped[$tid])) {
                $task->setTags($grouped[$tid]);
            }
        }
    }

    /** @param int[] $tagIds */
    private function syncTags(int $taskId, array $tagIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM task_tags WHERE task_id = :task_id');
        $del->execute([':task_id' => $taskId]);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn(int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return;
        }

        $ins = $this->pdo->prepare('INSERT IGNORE INTO task_tags (task_id, tag_id) VALUES (:task_id, :tag_id)');
        foreach ($cleanIds as $tagId) {
            $ins->execute([
                ':task_id' => $taskId,
                ':tag_id' => $tagId,
            ]);
        }
    }

    private function normalizeCompletionForStatus(int $statusId, int $completionPct): int
    {
        $stmt = $this->pdo->prepare('SELECT slug FROM statuses WHERE id = :id');
        $stmt->execute([':id' => $statusId]);
        $slug = $stmt->fetchColumn();
        if ($slug === 'completed') {
            return 100;
        }
        return max(0, min(100, $completionPct));
    }
}
