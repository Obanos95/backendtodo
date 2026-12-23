<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Repositories\LookupRepository;
use App\Repositories\TaskRepository;

$filterKeys = ['category_id', 'priority_id', 'status_id', 'tag_id', 'search', 'archived', 'sort', 'overdue_only'];

if (isset($_GET['reset'])) {
    unset($_SESSION['dashboard_filters']);
    redirect('index.php');
}

$hasQueryFilters = false;
foreach ($filterKeys as $key) {
    if (isset($_GET[$key])) {
        $hasQueryFilters = true;
        break;
    }
}

if ($hasQueryFilters) {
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
    $_SESSION['dashboard_filters'] = $filters;
} elseif (isset($_SESSION['dashboard_filters']) && is_array($_SESSION['dashboard_filters'])) {
    $filters = $_SESSION['dashboard_filters'];
} else {
    $filters = [
        'category_id' => 0,
        'priority_id' => 0,
        'status_id' => 0,
        'tag_id' => 0,
        'search' => '',
        'archived' => 'active',
        'sort' => 'due_date_asc',
        'overdue_only' => 0,
    ];
}

try {
    $pdo = Database::getConnection();
    $lookupRepo = new LookupRepository($pdo);
    $taskRepo = new TaskRepository($pdo);

    $categories = $lookupRepo->getAllCategories();
    $priorities = $lookupRepo->getAllPriorities();
    $statuses = $lookupRepo->getAllStatuses();
    $tags = $lookupRepo->getAllTags();

    $summary = $taskRepo->getDashboardSummary();
    $tasks = $taskRepo->findAll($filters);
    $dbError = null;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $categories = $priorities = $statuses = $tags = $tasks = [];
    $summary = [
        'by_status' => [],
        'total_active' => 0,
        'completed_count' => 0,
        'overdue_count' => 0,
        'upcoming_count' => 0,
        'archived_count' => 0,
        'avg_completion' => 0,
        'completion_rate' => 0,
    ];
}

$exportQuery = http_build_query(array_filter($filters, static fn($v): bool => $v !== '' && $v !== 0));
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/src/Views/header.php';
?>

<section class="page-head">
    <div>
        <h1>Task Dashboard</h1>
        <p class="subtitle">Track tasks, update statuses directly, and filter dynamically via PHP &amp; MySQL.</p>
    </div>
    <div class="page-actions no-print">
        <a href="task_form.php" class="btn btn-primary">+ New Task</a>
        <a href="export_csv.php<?= $exportQuery !== '' ? '?' . e($exportQuery) : '' ?>" class="btn btn-secondary">Export CSV</a>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
    </div>
</section>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <?= e($dbError) ?>
    </div>
<?php else: ?>

    <?php if ($summary['overdue_count'] > 0): ?>
        <div class="alert alert-warning" role="alert">
            You have <strong><?= (int) $summary['overdue_count'] ?></strong> overdue task<?= $summary['overdue_count'] === 1 ? '' : 's' ?>.
            <a href="index.php?overdue_only=1" class="inline-link">Show overdue only</a>
        </div>
    <?php endif; ?>

    <section class="summary-grid" aria-label="Task Status Summary">
        <article class="stat-card">
            <span class="stat-label">Active Tasks</span>
            <strong class="stat-value"><?= (int) $summary['total_active'] ?></strong>
            <span class="stat-meta"><?= (int) $summary['archived_count'] ?> archived</span>
        </article>

        <?php foreach ($summary['by_status'] as $st): ?>
            <article class="stat-card stat-status-<?= e((string) $st['slug']) ?>">
                <span class="stat-label"><?= e((string) $st['name']) ?></span>
                <strong class="stat-value"><?= (int) $st['total'] ?></strong>
                <a class="stat-meta inline-link no-print" href="index.php?status_id=<?= (int) $st['id'] ?>">Filter</a>
            </article>
        <?php endforeach; ?>

        <article class="stat-card stat-overdue">
            <span class="stat-label">Overdue</span>
            <strong class="stat-value"><?= (int) $summary['overdue_count'] ?></strong>
            <span class="stat-meta"><?= (int) $summary['upcoming_count'] ?> due in 7 days</span>
        </article>

        <article class="stat-card">
            <span class="stat-label">Completion Rate</span>
            <strong class="stat-value"><?= e(number_format((float) $summary['completion_rate'], 1)) ?>%</strong>
            <span class="stat-meta">Avg progress: <?= e(number_format((float) $summary['avg_completion'], 1)) ?>%</span>
        </article>
    </section>

    <section class="panel no-print" aria-label="Filter and Sort Tasks">
        <form method="get" action="index.php" class="filter-form">
            <div class="field">
                <label for="f-search">Search</label>
                <input id="f-search" type="search" name="search" value="<?= e((string) $filters['search']) ?>" placeholder="Title or description...">
            </div>

            <div class="field">
                <label for="f-category">Category</label>
                <select id="f-category" name="category_id">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->getId() ?>" <?= (int) $filters['category_id'] === $cat->getId() ? 'selected' : '' ?>>
                            <?= e($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="f-priority">Priority</label>
                <select id="f-priority" name="priority_id">
                    <option value="0">All priorities</option>
                    <?php foreach ($priorities as $pri): ?>
                        <option value="<?= (int) $pri->getId() ?>" <?= (int) $filters['priority_id'] === $pri->getId() ? 'selected' : '' ?>>
                            <?= e($pri->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="f-status">Status</label>
                <select id="f-status" name="status_id">
                    <option value="0">All statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int) $st->getId() ?>" <?= (int) $filters['status_id'] === $st->getId() ? 'selected' : '' ?>>
                            <?= e($st->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="f-tag">Tag</label>
                <select id="f-tag" name="tag_id">
                    <option value="0">All tags</option>
                    <?php foreach ($tags as $tg): ?>
                        <option value="<?= (int) $tg->getId() ?>" <?= (int) $filters['tag_id'] === $tg->getId() ? 'selected' : '' ?>>
                            <?= e($tg->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="f-archived">View</label>
                <select id="f-archived" name="archived">
                    <option value="active" <?= $filters['archived'] === 'active' ? 'selected' : '' ?>>Active only</option>
                    <option value="archived" <?= $filters['archived'] === 'archived' ? 'selected' : '' ?>>Archived only</option>
                    <option value="all" <?= $filters['archived'] === 'all' ? 'selected' : '' ?>>All tasks</option>
                </select>
            </div>

            <div class="field">
                <label for="f-sort">Sort by</label>
                <select id="f-sort" name="sort">
                    <option value="due_date_asc" <?= $filters['sort'] === 'due_date_asc' ? 'selected' : '' ?>>Due date (earliest)</option>
                    <option value="due_date_desc" <?= $filters['sort'] === 'due_date_desc' ? 'selected' : '' ?>>Due date (latest)</option>
                    <option value="priority_desc" <?= $filters['sort'] === 'priority_desc' ? 'selected' : '' ?>>Priority (high to low)</option>
                    <option value="priority_asc" <?= $filters['sort'] === 'priority_asc' ? 'selected' : '' ?>>Priority (low to high)</option>
                    <option value="created_desc" <?= $filters['sort'] === 'created_desc' ? 'selected' : '' ?>>Newest created</option>
                    <option value="completion_desc" <?= $filters['sort'] === 'completion_desc' ? 'selected' : '' ?>>Progress (highest)</option>
                    <option value="title_asc" <?= $filters['sort'] === 'title_asc' ? 'selected' : '' ?>>Title (A–Z)</option>
                </select>
            </div>

            <div class="filter-actions">
                <label class="checkbox-inline">
                    <input type="checkbox" name="overdue_only" value="1" <?= !empty($filters['overdue_only']) ? 'checked' : '' ?>>
                    <span>Overdue only</span>
                </label>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="index.php?reset=1" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </section>

    <section class="panel" aria-label="Task List">
        <div class="panel-header">
            <h2>Tasks (<?= count($tasks) ?>)</h2>
            <span class="muted">Sorted &amp; filtered by SQL</span>
        </div>

        <?php if ($tasks === []): ?>
            <p class="empty-state">No tasks match the current filters. <a href="task_form.php" class="inline-link">Create a new task</a> or <a href="index.php?reset=1" class="inline-link">reset filters</a>.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Due Date</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tasks as $task): ?>
                            <?php
                            $cat = $task->getCategory();
                            $pri = $task->getPriority();
                            $st = $task->getStatus();
                            $rowClass = '';
                            if ($task->isArchived()) {
                                $rowClass = 'row-archived';
                            } elseif ($task->isCancelled()) {
                                $rowClass = 'row-cancelled';
                            } elseif ($task->isOverdue()) {
                                $rowClass = 'row-overdue';
                            } elseif ($task->isCompleted()) {
                                $rowClass = 'row-completed';
                            }
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td data-label="Task">
                                    <div class="task-title">
                                        <?= e($task->getTitle()) ?>
                                        <?php if ($task->isArchived()): ?>
                                            <span class="badge badge-neutral">Archived</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($task->getDescription() !== null): ?>
                                        <p class="task-desc"><?= e($task->getDescription()) ?></p>
                                    <?php endif; ?>
                                    <?php if ($task->getTags() !== []): ?>
                                        <div class="tag-list">
                                            <?php foreach ($task->getTags() as $tag): ?>
                                                <span class="tag-pill" style="--pill-color: <?= e($tag->getColor()) ?>;">
                                                    #<?= e($tag->getName()) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Category">
                                    <span class="badge" style="--badge-color: <?= e($cat ? $cat->getColor() : '#2563eb') ?>;">
                                        <?= e($cat ? $cat->getName() : '—') ?>
                                    </span>
                                </td>
                                <td data-label="Priority">
                                    <span class="badge badge-outline" style="--badge-color: <?= e($pri ? $pri->getColor() : '#64748b') ?>;">
                                        <?= e($pri ? $pri->getName() : '—') ?>
                                    </span>
                                </td>
                                <td data-label="Due Date" class="nowrap">
                                    <span><?= e(format_date_display($task->getDueDate())) ?></span>
                                    <?php if ($task->isOverdue()): ?>
                                        <span class="due-flag due-overdue">Overdue</span>
                                    <?php elseif ($task->isDueSoon()): ?>
                                        <span class="due-flag due-soon">Due soon</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Progress">
                                    <div class="progress-wrap" aria-label="<?= $task->getCompletionPct() ?>% complete">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?= $task->getCompletionPct() ?>%;"></div>
                                        </div>
                                        <span class="progress-text"><?= $task->getCompletionPct() ?>%</span>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <form method="post" action="task_action.php" class="inline-status-form no-print">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="task_id" value="<?= (int) $task->getId() ?>">
                                        <select name="status_id" aria-label="Change status for <?= e($task->getTitle()) ?>" onchange="this.form.submit()">
                                            <?php foreach ($statuses as $statusOption): ?>
                                                <option value="<?= (int) $statusOption->getId() ?>" <?= $task->getStatusId() === $statusOption->getId() ? 'selected' : '' ?>>
                                                    <?= e($statusOption->getName()) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <noscript>
                                            <button type="submit" class="btn btn-sm btn-secondary">Save</button>
                                        </noscript>
                                    </form>
                                    <span class="print-only"><?= e($st ? $st->getName() : '—') ?></span>
                                </td>
                                <td data-label="Actions" class="actions-cell no-print">
                                    <a href="task_form.php?id=<?= (int) $task->getId() ?>" class="btn btn-sm btn-secondary">Edit</a>

                                    <form method="post" action="task_action.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="<?= $task->isArchived() ? 'unarchive' : 'archive' ?>">
                                        <input type="hidden" name="task_id" value="<?= (int) $task->getId() ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary">
                                            <?= $task->isArchived() ? 'Restore' : 'Archive' ?>
                                        </button>
                                    </form>

                                    <form method="post" action="task_action.php" class="inline-form" onsubmit="return confirm('Delete this task permanently?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="task_id" value="<?= (int) $task->getId() ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?php require dirname(__DIR__) . '/src/Views/footer.php'; ?>
