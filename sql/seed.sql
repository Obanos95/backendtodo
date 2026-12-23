-- Initial Reference Data & Sample Tasks for Back-End Task Manager
SET NAMES utf8mb4;

INSERT INTO categories (id, name, color) VALUES
    (1, 'Studies', '#18181b'),
    (2, 'Work', '#3f3f46'),
    (3, 'Shopping', '#71717a'),
    (4, 'Home', '#52525b'),
    (5, 'Personal', '#27272a');

INSERT INTO priorities (id, name, level, color) VALUES
    (1, 'Low', 1, '#71717a'),
    (2, 'Medium', 2, '#d97706'),
    (3, 'High', 3, '#b91c1c');

INSERT INTO statuses (id, name, slug, sort_order) VALUES
    (1, 'Pending', 'pending', 1),
    (2, 'In Progress', 'in_progress', 2),
    (3, 'Completed', 'completed', 3),
    (4, 'Cancelled', 'cancelled', 4);

INSERT INTO tags (id, name, color) VALUES
    (1, 'Urgent', '#b91c1c'),
    (2, 'Exam', '#18181b'),
    (3, 'Recurring', '#52525b'),
    (4, 'Quick Win', '#15803d'),
    (5, 'Deep Work', '#27272a'),
    (6, 'Errand', '#71717a');

INSERT INTO tasks (id, title, description, category_id, priority_id, status_id, due_date, completion_pct, is_archived, created_at) VALUES
    (1, 'Finalize PHP PDO Task Repository', 'Implement prepared statements for CRUD, filters, and SQL aggregation queries.', 1, 3, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 75, 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
    (2, 'Prepare Systems Programming Exam', 'Review process scheduling, signals, pipes, and POSIX file descriptors.', 1, 3, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 25, 0, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (3, 'Deploy App to Alwaysdata', 'Upload files via SFTP, import SQL schema/seed, and test remote PDO connection.', 1, 3, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 10, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (4, 'Audit Monthly Utility Bills', 'Verify electricity, water, and internet receipts for the current billing cycle.', 4, 2, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 0, 0, DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (5, 'Buy Weekly Groceries', 'Eggs, chicken breast, oats, vegetables, olive oil, and coffee beans.', 3, 2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 0, 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (6, 'Update Client Automation Proposal', 'Outline deliverables, timeline, and monthly support terms.', 2, 3, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 60, 0, DATE_SUB(NOW(), INTERVAL 18 DAY)),
    (7, 'Clean & Organize Desk Setup', 'Cable management and monitor stand adjustment.', 4, 1, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 100, 0, DATE_SUB(NOW(), INTERVAL 22 DAY)),
    (8, 'Design Relational ER Diagram', 'Document tables, foreign keys, and many-to-many junction for tags.', 1, 2, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 100, 0, DATE_SUB(NOW(), INTERVAL 35 DAY)),
    (9, 'Renew Gym Membership', 'Extend quarterly pass and log updated training split.', 5, 1, 3, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 100, 0, DATE_SUB(NOW(), INTERVAL 42 DAY)),
    (10, 'Compare Local Hardware Suppliers', 'Collect quotes for ventilation equipment and delivery lead times.', 2, 2, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 40, 0, DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (11, 'Backup Arch Linux Dotfiles', 'Push Hyprland and shell configs to private backup repository.', 5, 1, 3, DATE_SUB(CURDATE(), INTERVAL 45 DAY), 100, 0, DATE_SUB(NOW(), INTERVAL 55 DAY)),
    (12, 'Archive Previous Semester Notes', 'Move completed course files into long-term archive folder.', 1, 1, 3, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 100, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (13, 'Test Legacy LocalStorage Sync', 'Deprecated after migrating task persistence to PHP & MySQL.', 1, 1, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 0, 0, DATE_SUB(NOW(), INTERVAL 25 DAY));

INSERT INTO task_tags (task_id, tag_id) VALUES
    (1, 1), (1, 5),
    (2, 2), (2, 5),
    (3, 1),
    (4, 3), (4, 4),
    (5, 3), (5, 6),
    (6, 5),
    (7, 4),
    (8, 2), (8, 5),
    (9, 3), (9, 6),
    (10, 5),
    (11, 4),
    (12, 4);
