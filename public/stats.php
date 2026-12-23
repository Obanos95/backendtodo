<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Repositories\LookupRepository;
use App\Repositories\TaskRepository;

$filters = [
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to' => trim((string) ($_GET['date_to'] ?? '')),
    'category_id' => isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0,
    'priority_id' => isset($_GET['priority_id']) ? (int) $_GET['priority_id'] : 0,
    'status_id' => isset($_GET['status_id']) ? (int) $_GET['status_id'] : 0,
    'include_archived' => !empty($_GET['include_archived']) ? 1 : 0,
];

try {
    $pdo = Database::getConnection();
    $lookupRepo = new LookupRepository($pdo);
    $taskRepo = new TaskRepository($pdo);

    $categories = $lookupRepo->getAllCategories();
    $priorities = $lookupRepo->getAllPriorities();
    $statuses = $lookupRepo->getAllStatuses();
    $stats = $taskRepo->getStatistics($filters);
    $dbError = null;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $categories = $priorities = $statuses = [];
    $stats = [
        'totals' => ['total' => 0, 'completed' => 0, 'overdue' => 0, 'avg_completion' => 0, 'completion_rate' => 0],
        'by_status' => [],
        'by_priority' => [],
        'by_category' => [],
        'by_tag' => [],
        'monthly' => [],
    ];
}

$chartPayload = [
    'by_status' => $stats['by_status'],
    'by_priority' => $stats['by_priority'],
    'by_category' => $stats['by_category'],
    'monthly' => $stats['monthly'],
];

$pageTitle = 'Statistics & Reports';
$activeNav = 'stats';
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
    'assets/charts.js',
];

require dirname(__DIR__) . '/src/Views/header.php';
?>

<section class="page-head">
    <div>
        <h1>Statistics &amp; Analytics</h1>
        <p class="subtitle">All counts, averages, and monthly productivity series are aggregated in MySQL and passed to Chart.js.</p>
    </div>
    <div class="page-actions no-print">
        <button type="button" class="btn btn-secondary" onclick="window.print()">Print Report</button>
    </div>
</section>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($dbError) ?></div>
<?php else: ?>

    <section class="panel no-print" aria-label="Filter Statistics">
        <form method="get" action="stats.php" class="filter-form">
            <div class="field">
                <label for="s-from">Created From</label>
                <input id="s-from" type="date" name="date_from" value="<?= e((string) $filters['date_from']) ?>">
            </div>

            <div class="field">
                <label for="s-to">Created To</label>
                <input id="s-to" type="date" name="date_to" value="<?= e((string) $filters['date_to']) ?>">
            </div>

            <div class="field">
                <label for="s-category">Category</label>
                <select id="s-category" name="category_id">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->getId() ?>" <?= $filters['category_id'] === $cat->getId() ? 'selected' : '' ?>>
                            <?= e($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="s-priority">Priority</label>
                <select id="s-priority" name="priority_id">
                    <option value="0">All priorities</option>
                    <?php foreach ($priorities as $pri): ?>
                        <option value="<?= (int) $pri->getId() ?>" <?= $filters['priority_id'] === $pri->getId() ? 'selected' : '' ?>>
                            <?= e($pri->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="s-status">Status</label>
                <select id="s-status" name="status_id">
                    <option value="0">All statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int) $st->getId() ?>" <?= $filters['status_id'] === $st->getId() ? 'selected' : '' ?>>
                            <?= e($st->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-actions">
                <label class="checkbox-inline">
                    <input type="checkbox" name="include_archived" value="1" <?= !empty($filters['include_archived']) ? 'checked' : '' ?>>
                    <span>Include archived</span>
                </label>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="stats.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </section>

    <section class="summary-grid" aria-label="Filtered Metrics">
        <article class="stat-card">
            <span class="stat-label">Matching Tasks</span>
            <strong class="stat-value"><?= (int) $stats['totals']['total'] ?></strong>
        </article>
        <article class="stat-card stat-status-completed">
            <span class="stat-label">Completed</span>
            <strong class="stat-value"><?= (int) $stats['totals']['completed'] ?></strong>
        </article>
        <article class="stat-card">
            <span class="stat-label">Completion Rate</span>
            <strong class="stat-value"><?= e(number_format((float) $stats['totals']['completion_rate'], 1)) ?>%</strong>
        </article>
        <article class="stat-card">
            <span class="stat-label">Average Progress</span>
            <strong class="stat-value"><?= e(number_format((float) $stats['totals']['avg_completion'], 1)) ?>%</strong>
        </article>
        <article class="stat-card stat-overdue">
            <span class="stat-label">Overdue</span>
            <strong class="stat-value"><?= (int) $stats['totals']['overdue'] ?></strong>
        </article>
    </section>

    <section class="charts-grid" aria-label="Graphical Reports">
        <article class="panel chart-card">
            <h2>Tasks by Status</h2>
            <div class="chart-box">
                <canvas id="statusChart" aria-label="Tasks by Status Chart"></canvas>
            </div>
        </article>

        <article class="panel chart-card">
            <h2>Tasks by Priority</h2>
            <div class="chart-box">
                <canvas id="priorityChart" aria-label="Tasks by Priority Chart"></canvas>
            </div>
        </article>

        <article class="panel chart-card">
            <h2>Tasks by Category</h2>
            <div class="chart-box">
                <canvas id="categoryChart" aria-label="Tasks by Category Chart"></canvas>
            </div>
        </article>

        <article class="panel chart-card">
            <h2>Monthly Productivity (Created vs Completed)</h2>
            <div class="chart-box">
                <canvas id="monthlyChart" aria-label="Monthly Productivity Chart"></canvas>
            </div>
        </article>
    </section>

    <section class="panel" aria-label="Tag Breakdown">
        <div class="panel-header">
            <h2>Tag Distribution (Many-to-Many SQL Summary)</h2>
        </div>
        <?php if ($stats['by_tag'] === []): ?>
            <p class="empty-state">No tagged tasks match the current filter.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tag</th>
                            <th>Total Linked Tasks</th>
                            <th>Completed</th>
                            <th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['by_tag'] as $row): ?>
                            <?php
                            $tTotal = (int) $row['total'];
                            $tComp = (int) $row['completed'];
                            $tRate = $tTotal > 0 ? round(($tComp / $tTotal) * 100, 1) : 0.0;
                            ?>
                            <tr>
                                <td data-label="Tag">
                                    <span class="tag-pill" style="--pill-color: <?= e((string) $row['color']) ?>;">
                                        #<?= e((string) $row['label']) ?>
                                    </span>
                                </td>
                                <td data-label="Total Linked Tasks"><?= $tTotal ?></td>
                                <td data-label="Completed"><?= $tComp ?></td>
                                <td data-label="Completion Rate"><?= e(number_format($tRate, 1)) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <script id="stats-data" type="application/json"><?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>

<?php endif; ?>

<?php require dirname(__DIR__) . '/src/Views/footer.php'; ?>
