<?php
declare(strict_types=1);

/** @var string $pageTitle */
/** @var string $activeNav */
$pageTitle = $pageTitle ?? 'Tasks';
$activeNav = $activeNav ?? 'dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — todo</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php" class="brand">
                <span class="brand-dot" aria-hidden="true"></span>
                <span>todo</span>
            </a>
            <nav class="main-nav" aria-label="Primary Navigation">
                <a href="index.php" class="<?= $activeNav === 'dashboard' ? 'is-active' : '' ?>">Overview</a>
                <a href="task_form.php" class="<?= $activeNav === 'form' ? 'is-active' : '' ?>">New Task</a>
                <a href="stats.php" class="<?= $activeNav === 'stats' ? 'is-active' : '' ?>">Analytics</a>
                <a href="manage.php" class="<?= $activeNav === 'manage' ? 'is-active' : '' ?>">Tags &amp; Categories</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?>" role="status">
                <?= e((string) ($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>
