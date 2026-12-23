<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Repositories\LookupRepository;
use App\Repositories\TaskRepository;

$taskId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $taskId > 0;

$formErrors = $_SESSION['form_errors'] ?? [];
$oldInput = $_SESSION['form_old'] ?? null;
unset($_SESSION['form_errors'], $_SESSION['form_old']);

try {
    $pdo = Database::getConnection();
    $lookupRepo = new LookupRepository($pdo);
    $taskRepo = new TaskRepository($pdo);

    $categories = $lookupRepo->getAllCategories();
    $priorities = $lookupRepo->getAllPriorities();
    $statuses = $lookupRepo->getAllStatuses();
    $tags = $lookupRepo->getAllTags();

    $task = $isEdit ? $taskRepo->findById($taskId) : null;
    if ($isEdit && $task === null) {
        set_flash('error', 'Task not found.');
        redirect('index.php');
    }
    $dbError = null;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $categories = $priorities = $statuses = $tags = [];
    $task = null;
}

$values = [
    'title' => $oldInput['title'] ?? ($task ? $task->getTitle() : ''),
    'description' => $oldInput['description'] ?? ($task ? ($task->getDescription() ?? '') : ''),
    'category_id' => (int) ($oldInput['category_id'] ?? ($task ? $task->getCategoryId() : ($categories[0]->getId() ?? 0))),
    'priority_id' => (int) ($oldInput['priority_id'] ?? ($task ? $task->getPriorityId() : ($priorities[1]->getId() ?? ($priorities[0]->getId() ?? 0)))),
    'status_id' => (int) ($oldInput['status_id'] ?? ($task ? $task->getStatusId() : ($statuses[0]->getId() ?? 0))),
    'due_date' => $oldInput['due_date'] ?? ($task ? ($task->getDueDate() ?? '') : ''),
    'completion_pct' => (int) ($oldInput['completion_pct'] ?? ($task ? $task->getCompletionPct() : 0)),
    'is_archived' => !empty($oldInput) ? !empty($oldInput['is_archived']) : ($task ? $task->isArchived() : false),
    'tag_ids' => isset($oldInput['tag_ids']) && is_array($oldInput['tag_ids'])
        ? array_map('intval', $oldInput['tag_ids'])
        : ($task ? $task->getTagIds() : []),
];

$pageTitle = $isEdit ? 'Edit Task' : 'New Task';
$activeNav = 'form';
require dirname(__DIR__) . '/src/Views/header.php';
?>

<section class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit Task' : 'Create New Task' ?></h1>
        <p class="subtitle">All validation and relational persistence are handled server-side with PDO prepared statements.</p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
    </div>
</section>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($dbError) ?></div>
<?php else: ?>

    <?php if (is_array($formErrors) && $formErrors !== []): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please fix the following issues:</strong>
            <ul class="error-list">
                <?php foreach ($formErrors as $err): ?>
                    <li><?= e((string) $err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="panel form-panel">
        <form method="post" action="task_action.php" class="task-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="task_id" value="<?= $taskId ?>">
            <?php endif; ?>

            <div class="field field-full">
                <label for="title">Task Title <span class="required">*</span></label>
                <input id="title" type="text" name="title" maxlength="150" required value="<?= e((string) $values['title']) ?>" placeholder="e.g., Complete Database ER Diagram">
            </div>

            <div class="field field-full">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="5000" placeholder="Optional details, links, or checklist notes..."><?= e((string) $values['description']) ?></textarea>
            </div>

            <div class="field">
                <label for="category_id">Category <span class="required">*</span></label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->getId() ?>" <?= $values['category_id'] === $cat->getId() ? 'selected' : '' ?>>
                            <?= e($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="priority_id">Priority <span class="required">*</span></label>
                <select id="priority_id" name="priority_id" required>
                    <?php foreach ($priorities as $pri): ?>
                        <option value="<?= (int) $pri->getId() ?>" <?= $values['priority_id'] === $pri->getId() ? 'selected' : '' ?>>
                            <?= e($pri->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="status_id">Status <span class="required">*</span></label>
                <select id="status_id" name="status_id" required>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int) $st->getId() ?>" <?= $values['status_id'] === $st->getId() ? 'selected' : '' ?>>
                            <?= e($st->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="due_date">Due Date (Optional)</label>
                <input id="due_date" type="date" name="due_date" value="<?= e((string) $values['due_date']) ?>">
            </div>

            <div class="field">
                <label for="completion_pct">Completion Percentage (0–100%)</label>
                <input id="completion_pct" type="number" name="completion_pct" min="0" max="100" step="5" value="<?= (int) $values['completion_pct'] ?>">
            </div>

            <div class="field field-checkbox-align">
                <label class="checkbox-inline">
                    <input type="checkbox" name="is_archived" value="1" <?= $values['is_archived'] ? 'checked' : '' ?>>
                    <span>Archive this task</span>
                </label>
            </div>

            <fieldset class="field field-full tag-fieldset">
                <legend>Tags (Many-to-Many)</legend>
                <?php if ($tags === []): ?>
                    <p class="muted">No tags available yet. <a href="manage.php" class="inline-link">Create tags</a>.</p>
                <?php else: ?>
                    <div class="tag-checkbox-grid">
                        <?php foreach ($tags as $tag): ?>
                            <?php $checked = in_array((int) $tag->getId(), $values['tag_ids'], true); ?>
                            <label class="tag-choice" style="--pill-color: <?= e($tag->getColor()) ?>;">
                                <input type="checkbox" name="tag_ids[]" value="<?= (int) $tag->getId() ?>" <?= $checked ? 'checked' : '' ?>>
                                <span>#<?= e($tag->getName()) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </fieldset>

            <?php if ($isEdit && $task !== null): ?>
                <div class="field field-full timestamps-meta">
                    <span>Created: <?= e((string) $task->getCreatedAt()) ?></span>
                    <span>Last modified: <?= e((string) $task->getUpdatedAt()) ?></span>
                </div>
            <?php endif; ?>

            <div class="form-footer field-full">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Task' ?></button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </section>

<?php endif; ?>

<?php require dirname(__DIR__) . '/src/Views/footer.php'; ?>
