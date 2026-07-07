# PHP Todo List Application

A modern Todo List application built using PHP, MySQL and JavaScript.

## Features

✔ Add Task

✔ Edit Task

✔ Delete Task

✔ Complete / Undo Task

✔ Search Tasks

✔ Pending / Completed Filters

✔ Due Date Support

✔ Overdue Badge

✔ Statistics Dashboard

✔ Pagination

✔ Dark Mode

✔ Responsive Design

## Technologies Used

- PHP (MySQLi)
- MySQL
- HTML5
- CSS3
- JavaScript
- XAMPP

## Database

```sql
CREATE TABLE tasks (

id INT AUTO_INCREMENT PRIMARY KEY,

title VARCHAR(255),

description TEXT,

due_date DATE,

is_completed TINYINT(1) DEFAULT 0,

created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

);
