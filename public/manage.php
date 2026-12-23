<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Repositories\LookupRepository;

try {
    $pdo = Database::getConnection();
    $lookupRepo = new LookupRepository($pdo);
    $categories = $lookupRepo->getAllCategories();
    $tags = $lookupRepo->getAllTags();
    $dbError = null;
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $categories = $tags = [];
}

$pageTitle = 'Categories & Tags';
$activeNav = 'manage';
require dirname(__DIR__) . '/src/Views/header.php';
?>

<section class="page-head">
    <div>
        <h1>Categories &amp; Tags</h1>
        <p class="subtitle">Manage normalized relational lookup tables (one-to-many categories and many-to-many tags).</p>
    </div>
</section>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($dbError) ?></div>
<?php else: ?>

    <div class="two-col-grid">
        <section class="panel" aria-label="Manage Categories">
            <h2>Categories (One-to-Many)</h2>
            <form method="post" action="task_action.php" class="mini-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="create_category">
                <div class="field">
                    <label for="cat-name">Category Name</label>
                    <input id="cat-name" type="text" name="name" maxlength="60" required placeholder="e.g., Fitness">
                </div>
                <div class="field field-color">
                    <label for="cat-color">Color</label>
                    <input id="cat-color" type="color" name="color" value="#2563eb">
                </div>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>

            <ul class="entity-list">
                <?php foreach ($categories as $cat): ?>
                    <li class="entity-item">
                        <div class="entity-info">
                            <span class="badge" style="--badge-color: <?= e($cat->getColor()) ?>;">
                                <?= e($cat->getName()) ?>
                            </span>
                            <span class="muted"><?= $cat->getTaskCount() ?> task<?= $cat->getTaskCount() === 1 ? '' : 's' ?></span>
                        </div>
                        <?php if ($cat->getTaskCount() === 0): ?>
                            <form method="post" action="task_action.php" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?= (int) $cat->getId() ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="muted small-note">In use</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel" aria-label="Manage Tags">
            <h2>Tags (Many-to-Many)</h2>
            <form method="post" action="task_action.php" class="mini-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="create_tag">
                <div class="field">
                    <label for="tag-name">Tag Name</label>
                    <input id="tag-name" type="text" name="name" maxlength="40" required placeholder="e.g., High ROI">
                </div>
                <div class="field field-color">
                    <label for="tag-color">Color</label>
                    <input id="tag-color" type="color" name="color" value="#6366f1">
                </div>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>

            <ul class="entity-list">
                <?php foreach ($tags as $tag): ?>
                    <li class="entity-item">
                        <div class="entity-info">
                            <span class="tag-pill" style="--pill-color: <?= e($tag->getColor()) ?>;">
                                #<?= e($tag->getName()) ?>
                            </span>
                            <span class="muted"><?= $tag->getTaskCount() ?> linked task<?= $tag->getTaskCount() === 1 ? '' : 's' ?></span>
                        </div>
                        <form method="post" action="task_action.php" onsubmit="return confirm('Delete this tag and unlink it from all tasks?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_tag">
                            <input type="hidden" name="tag_id" value="<?= (int) $tag->getId() ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

<?php endif; ?>

<?php require dirname(__DIR__) . '/src/Views/footer.php'; ?>
