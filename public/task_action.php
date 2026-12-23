<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Config\Database;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Task;
use App\Repositories\LookupRepository;
use App\Repositories\TaskRepository;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Invalid security token. Please try again.');
    redirect('index.php');
}

$action = (string) ($_POST['action'] ?? '');

try {
    $pdo = Database::getConnection();
    $taskRepo = new TaskRepository($pdo);
    $lookupRepo = new LookupRepository($pdo);

    switch ($action) {
        case 'create':
        case 'update':
            $taskId = $action === 'update' ? (int) ($_POST['task_id'] ?? 0) : null;
            $dueDateRaw = trim((string) ($_POST['due_date'] ?? ''));
            $dueDate = $dueDateRaw !== '' ? $dueDateRaw : null;

            $task = new Task(
                $taskId,
                (string) ($_POST['title'] ?? ''),
                trim((string) ($_POST['description'] ?? '')) !== '' ? (string) $_POST['description'] : null,
                (int) ($_POST['category_id'] ?? 0),
                (int) ($_POST['priority_id'] ?? 0),
                (int) ($_POST['status_id'] ?? 0),
                $dueDate,
                (int) ($_POST['completion_pct'] ?? 0),
                !empty($_POST['is_archived'])
            );

            $tagIds = isset($_POST['tag_ids']) && is_array($_POST['tag_ids'])
                ? array_map('intval', $_POST['tag_ids'])
                : [];

            $errors = $task->validate();
            if ($errors !== []) {
                $_SESSION['form_errors'] = $errors;
                $_SESSION['form_old'] = [
                    'title' => (string) ($_POST['title'] ?? ''),
                    'description' => (string) ($_POST['description'] ?? ''),
                    'category_id' => (int) ($_POST['category_id'] ?? 0),
                    'priority_id' => (int) ($_POST['priority_id'] ?? 0),
                    'status_id' => (int) ($_POST['status_id'] ?? 0),
                    'due_date' => $dueDateRaw,
                    'completion_pct' => (int) ($_POST['completion_pct'] ?? 0),
                    'is_archived' => !empty($_POST['is_archived']),
                    'tag_ids' => $tagIds,
                ];
                redirect($action === 'update' ? 'task_form.php?id=' . (int) $taskId : 'task_form.php');
            }

            if ($action === 'create') {
                $taskRepo->create($task, $tagIds);
                set_flash('success', 'Task created successfully.');
            } else {
                $taskRepo->update($task, $tagIds);
                set_flash('success', 'Task updated successfully.');
            }
            redirect('index.php');

        case 'update_status':
            $taskId = (int) ($_POST['task_id'] ?? 0);
            $statusId = (int) ($_POST['status_id'] ?? 0);
            if ($taskId > 0 && $statusId > 0 && $taskRepo->updateStatus($taskId, $statusId)) {
                set_flash('success', 'Task status updated.');
            } else {
                set_flash('error', 'Could not update task status.');
            }
            redirect('index.php');

        case 'archive':
        case 'unarchive':
            $taskId = (int) ($_POST['task_id'] ?? 0);
            $archiveFlag = $action === 'archive';
            if ($taskId > 0 && $taskRepo->setArchived($taskId, $archiveFlag)) {
                set_flash('success', $archiveFlag ? 'Task archived.' : 'Task restored to active list.');
            } else {
                set_flash('error', 'Could not change archive state.');
            }
            redirect('index.php');

        case 'delete':
            $taskId = (int) ($_POST['task_id'] ?? 0);
            if ($taskId > 0 && $taskRepo->delete($taskId)) {
                set_flash('success', 'Task deleted permanently.');
            } else {
                set_flash('error', 'Could not delete task.');
            }
            redirect('index.php');

        case 'create_category':
            $category = new Category(null, (string) ($_POST['name'] ?? ''), (string) ($_POST['color'] ?? '#2563eb'));
            $errors = $category->validate();
            if ($errors !== []) {
                set_flash('error', implode(' ', $errors));
            } else {
                $lookupRepo->createCategory($category);
                set_flash('success', 'Category added.');
            }
            redirect('manage.php');

        case 'delete_category':
            $catId = (int) ($_POST['category_id'] ?? 0);
            if ($catId > 0 && $lookupRepo->deleteCategory($catId)) {
                set_flash('success', 'Category deleted.');
            } else {
                set_flash('error', 'Cannot delete a category that still has tasks assigned.');
            }
            redirect('manage.php');

        case 'create_tag':
            $tag = new Tag(null, (string) ($_POST['name'] ?? ''), (string) ($_POST['color'] ?? '#6366f1'));
            $errors = $tag->validate();
            if ($errors !== []) {
                set_flash('error', implode(' ', $errors));
            } else {
                $lookupRepo->createTag($tag);
                set_flash('success', 'Tag added.');
            }
            redirect('manage.php');

        case 'delete_tag':
            $tagId = (int) ($_POST['tag_id'] ?? 0);
            if ($tagId > 0 && $lookupRepo->deleteTag($tagId)) {
                set_flash('success', 'Tag deleted.');
            } else {
                set_flash('error', 'Could not delete tag.');
            }
            redirect('manage.php');

        default:
            set_flash('error', 'Unknown action.');
            redirect('index.php');
    }
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        set_flash('error', 'Duplicate name or relational constraint violation.');
    } else {
        error_log('Action DB error: ' . $e->getMessage());
        set_flash('error', 'Database error occurred while saving.');
    }
    $returnTo = str_contains($action, 'category') || str_contains($action, 'tag') ? 'manage.php' : 'index.php';
    redirect($returnTo);
} catch (Throwable $e) {
    error_log('Action error: ' . $e->getMessage());
    set_flash('error', 'Unexpected error occurred.');
    redirect('index.php');
}
