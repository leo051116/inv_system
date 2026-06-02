# inv_system — Map Project Module (EM)

Web module for uploading map projects and managing **Map Categories**
(add new categories and delete existing ones).

## Requirements
- PHP 7.4+ (tested on PHP 8.1)
- MySQL / MariaDB

## Setup
1. Create the database and tables:
   ```sql
   CREATE DATABASE IF NOT EXISTS cffqi_map CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```
   Then import `EM/schema.sql` into the `cffqi_map` database (phpMyAdmin → Import, or `mysql cffqi_map < EM/schema.sql`).

2. Configure the DB connection in `EM/db.php` if your credentials differ
   (defaults are XAMPP-style: host `localhost`, user `root`, empty password,
   database `cffqi_map`). You can also override via env vars `DB_HOST`,
   `DB_NAME`, `DB_USER`, `DB_PASS`.

3. Open `EM/upload_project.php` in your browser (e.g. `http://localhost/EM/upload_project.php`).

## Map Category: Add & Delete
- **+ Add New** opens a modal to create a category (saved to the `categories` table).
- The category control is a **custom dropdown**: each item has an **×** button
  to delete that category (with a confirmation prompt). A native `<select>`
  cannot show a per-item delete button, which is why a custom dropdown is used.
- Add/list/delete are handled by `EM/categories.php` (JSON API).
