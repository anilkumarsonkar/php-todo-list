-- Run this once to create the database and table
CREATE DATABASE IF NOT EXISTS todo_db;
USE todo_db;

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    is_completed TINYINT(1) NOT NULL DEFAULT 0,
    priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- If you already created the table from an earlier version, run this instead:
-- ALTER TABLE tasks ADD COLUMN priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium';
