# todo — Back-End Task Manager (PHP & MySQL)

Website: https://sabuhi.alwaysdata.net/todo

Minimalist single-user personal task manager built with **vanilla PHP 8.5 (OOP + PDO)**, **MySQL**, **semantic HTML5**, **responsive CSS Grid/Flexbox**, and **Chart.js** (zero PHP/JS frameworks).

## Features
- **Relational MySQL Database (6 tables):** `tasks`, `categories`, `priorities`, `statuses` (`Pending`, `In Progress`, `Completed`, `Cancelled`), `tags`, and `task_tags` (many-to-many junction).
- **OOP PHP Layer:** `Task`, `Category`, `Priority`, `Status`, `Tag` models + `TaskRepository` and `LookupRepository` with a custom PSR-4 autoloader.
- **Overview Dashboard (`public/index.php`):** Live SQL status summary strip, overdue/upcoming alerts, session-persisted SQL filters/search/sorting, and inline status updates.
- **Task Forms (`public/task_form.php`, `public/task_action.php`):** Server-side validated CRUD, multi-select tags, completion progress, due dates, and archiving.
- **Tags & Categories (`public/manage.php`):** Add/delete categories and tags with live SQL usage counts.
- **Analytics (`public/stats.php`):** Filtered MySQL aggregations rendered via Chart.js (status, priority, category, monthly productivity) + tag breakdown table.
- **Exports & Print:** Formula-safe UTF-8 CSV export (`public/export_csv.php`) and clean `@media print` layouts.
- **Security:** PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), allow-listed `ORDER BY`, `htmlspecialchars` XSS protection, and session CSRF tokens.

## Entity-Relationship Diagram

```mermaid
erDiagram
    CATEGORIES ||--o{ TASKS : categorizes
    PRIORITIES ||--o{ TASKS : ranks
    STATUSES ||--o{ TASKS : tracks
    TASKS ||--o{ TASK_TAGS : has
    TAGS ||--o{ TASK_TAGS : labels
```

## For submission
- [report.txt](report.txt) — 10-line technical report
- `../todo.zip` — submission archive (excludes live `config/local.php` credentials)
