# PHP Todo List App — Setup Guide

## Requirements
- PHP 7.4+ (with mysqli extension enabled)
- MySQL / MariaDB
- A local server stack: XAMPP, WAMP, Laragon, or `php -S` + MySQL

## Setup Steps

1. **Create the database**
   Open phpMyAdmin (or the MySQL CLI) and run the contents of `schema.sql`.
   This creates the `todo_db` database and `tasks` table.

2. **Set your DB credentials**
   Open `db.php` and update if needed:
   ```php
   $DB_HOST = "localhost";
   $DB_USER = "root";
   $DB_PASS = "";
   $DB_NAME = "todo_db";
   ```

3. **Place the files**
   Copy all 4 files (`index.php`, `db.php`, `style.css`, `schema.sql`) into your server's
   web root, e.g. `htdocs/todo-app/` (XAMPP) or `www/todo-app/` (WAMP).

4. **Run it**
   Visit `http://localhost/todo-app/index.php` in your browser.

   Or, for quick local testing without XAMPP/WAMP, run:
   ```
   php -S localhost:8000
   ```
   then open `http://localhost:8000/index.php`.

## Features
- Sidebar dashboard layout: All / Pending / Completed views with live counts
- Circular completion-progress ring
- Stat cards (total, pending, completed, completion rate)
- Add a task via modal (title, description, priority: low/medium/high)
- Mark a task complete / undo with a single click
- Edit a task
- Delete a task (with confirmation)
- Priority and status pills, task table view
- Fully responsive down to mobile
- Uses prepared statements (safe from SQL injection)

## Note if upgrading from the earlier version
If you already ran the old `schema.sql`, your `tasks` table is missing the
`priority` column. Run this once in phpMyAdmin / MySQL CLI:
```sql
ALTER TABLE tasks ADD COLUMN priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium';
```

## Notes
- This is a beginner-friendly, single-user version — no login/auth included.
- Want it upgraded to Laravel, or with user accounts / due dates / categories?
  Just ask and I'll extend it.
