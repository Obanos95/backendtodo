<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Repositories\TaskRepository;

$filters = [
    'category_id' => isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0,
    'priority_id' => isset($_GET['priority_id']) ? (int) $_GET['priority_id'] : 0,
    'status_id' => isset($_GET['status_id']) ? (int) $_GET['status_id'] : 0,
    'tag_id' => isset($_GET['tag_id']) ? (int) $_GET['tag_id'] : 0,
    'search' => trim((string) ($_GET['search'] ?? '')),
    'archived' => in_array($_GET['archived'] ?? 'active', ['active', 'archived', 'all'], true)
        ? (string) $_GET['archived']
        : 'active',
    'sort' => (string) ($_GET['sort'] ?? 'due_date_asc'),
    'overdue_only' => !empty($_GET['overdue_only']) ? 1 : 0,
];

$sanitizeCsvCell = static function (?string $value): string {
    $text = (string) $value;
    if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $text;
    }
    return $text;
};

try {
    $pdo = Database::getConnection();
    $taskRepo = new TaskRepository($pdo);
    $tasks = $taskRepo->findAll($filters);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Export failed: ' . $e->getMessage();
    exit;
}

$filename = 'tasks_export_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}

// UTF-8 BOM for clean Excel compatibility
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'ID',
    'Title',
    'Description',
    'Category',
    'Priority',
    'Status',
    'Tags',
    'Due Date',
    'Completion %',
    'Archived',
    'Created At',
    'Updated At',
]);

foreach ($tasks as $task) {
    $tagNames = array_map(static fn($tg): string => $tg->getName(), $task->getTags());
    fputcsv($out, [
        $task->getId(),
        $sanitizeCsvCell($task->getTitle()),
        $sanitizeCsvCell($task->getDescription()),
        $sanitizeCsvCell($task->getCategory()?->getName()),
        $sanitizeCsvCell($task->getPriority()?->getName()),
        $sanitizeCsvCell($task->getStatus()?->getName()),
        $sanitizeCsvCell(implode(', ', $tagNames)),
        $task->getDueDate() ?? '',
        $task->getCompletionPct(),
        $task->isArchived() ? 'Yes' : 'No',
        $task->getCreatedAt() ?? '',
        $task->getUpdatedAt() ?? '',
    ]);
}

fclose($out);
exit;
