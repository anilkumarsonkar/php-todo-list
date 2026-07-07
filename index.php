<?php

require 'db.php';

/* ADD TASK */

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task']))
{

$title = trim($_POST['title']);

$description = trim($_POST['description']);

$due_date = $_POST['due_date'];

if($title!='')
{

$stmt = $conn->prepare(

"INSERT INTO tasks
(title,description,due_date)

VALUES(?,?,?)"

);

$stmt->bind_param(

"sss",

$title,

$description,

$due_date

);

$stmt->execute();

$stmt->close();

}

header("Location:index.php");

exit;

}


/* EDIT TASK */

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_task']))
{

$id = (int)$_POST['id'];

$title = trim($_POST['title']);

$description = trim($_POST['description']);

$due_date = $_POST['due_date'];

$stmt = $conn->prepare(

"UPDATE tasks

SET

title=?,

description=?,

due_date=?

WHERE id=?"

);

$stmt->bind_param(

"sssi",

$title,

$description,

$due_date,

$id

);

$stmt->execute();

$stmt->close();

header("Location:index.php");

exit;

}


/* TOGGLE */

if(isset($_GET['toggle']))
{

$id=(int)$_GET['toggle'];

$conn->query(

"UPDATE tasks

SET is_completed = 1-is_completed

WHERE id=$id"

);

header("Location:index.php");

exit;

}


/* DELETE */

if(isset($_GET['delete']))
{

$id=(int)$_GET['delete'];

$conn->query(

"DELETE FROM tasks

WHERE id=$id"

);

header("Location:index.php");

exit;

}



/* SEARCH */

$search = $_GET['search'] ?? '';

$status = $_GET['status'] ?? 'all';

$page = $_GET['page'] ?? 1;

$limit = 5;

$offset = ($page-1)*$limit;

$search = $conn->real_escape_string($search);

$sql = "SELECT * FROM tasks WHERE 1";

if($search!='')
{

$sql .= " AND title LIKE '%$search%'";

}

if($status=='completed')
{

$sql .= " AND is_completed=1";

}

if($status=='pending')
{

$sql .= " AND is_completed=0";

}

$sql .= " ORDER BY created_at DESC";


$totalQuery = $conn->query($sql);

$total_rows = $totalQuery->num_rows;

$pages = ceil($total_rows/$limit);

$sql .= " LIMIT $offset,$limit";

$result = $conn->query($sql);



/* STATS */

$total = $conn->query(

"SELECT COUNT(*) c

FROM tasks"

)->fetch_assoc()['c'];



$completed = $conn->query(

"SELECT COUNT(*) c

FROM tasks

WHERE is_completed=1"

)->fetch_assoc()['c'];


$pending = $conn->query(

"SELECT COUNT(*) c

FROM tasks

WHERE is_completed=0"

)->fetch_assoc()['c'];



/* EDIT MODE */

$editTask = null;

if(isset($_GET['edit']))
{

$id=(int)$_GET['edit'];

$editResult=$conn->query(

"SELECT *

FROM tasks

WHERE id=$id"

);

$editTask=$editResult->fetch_assoc();

}

?>


<!DOCTYPE html>

<html>

<head>

<meta charset="UTF-8">

<title>Todo List</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

<button id="theme"

class="theme-btn">

🌙

</button>

<div class="container">

<h1>

📝 My Todo List

</h1>



<form method="POST"

class="task-form">

<?php if($editTask): ?>

<input

type="hidden"

name="id"

value="<?= $editTask['id']; ?>">

<?php endif; ?>


<input

type="text"

name="title"

placeholder="Task Title"

required

value="<?= $editTask ? htmlspecialchars($editTask['title']) : '' ?>">



<textarea

name="description"

placeholder="Description">

<?= $editTask ? htmlspecialchars($editTask['description']) : '' ?>

</textarea>



<input

type="date"

name="due_date"

value="<?= $editTask ? $editTask['due_date'] : '' ?>">


<?php if($editTask): ?>

<button

name="edit_task">

Update Task

</button>

<a

href="index.php"

class="cancel-link">

Cancel

</a>

<?php else: ?>

<button

name="add_task">

Add Task

</button>

<?php endif; ?>

</form>



<div class="stats">

<div class="card">

<h3>

<?= $total ?>

</h3>

<p>Total</p>

</div>

<div class="card">

<h3>

<?= $completed ?>

</h3>

<p>Completed</p>

</div>

<div class="card">

<h3>

<?= $pending ?>

</h3>

<p>Pending</p>

</div>

</div>



<form method="GET">

<div class="search-box">

<input

type="text"

name="search"

placeholder="Search Task"

value="<?= $search ?>">


<button>

Search

</button>

</div>

</form>



<div class="filters">

<a href="?status=all">

All

</a>

<a href="?status=pending">

Pending

</a>

<a href="?status=completed">

Completed

</a>

</div>



<ul class="task-list">

<?php if($result->num_rows==0): ?>

<p class="empty">

No Tasks Found

</p>

<?php endif; ?>


<?php while($task=$result->fetch_assoc()): ?>


<li class="task-item

<?= $task['is_completed'] ? 'completed' : '' ?>">


<div class="task-info">


<strong>

<?= htmlspecialchars($task['title']) ?>

</strong>



<?php if($task['description']): ?>

<p>

<?= htmlspecialchars($task['description']) ?>

</p>

<?php endif; ?>



<?php if($task['due_date']): ?>

<p>

📅

<?= $task['due_date']; ?>

</p>

<?php endif; ?>



<?php

if(

$task['due_date']

&&

$task['due_date'] < date('Y-m-d')

&&

!$task['is_completed']

)

{

echo '

<span class="badge overdue">

Overdue

</span>

';

}

?>

</div>



<div class="task-actions">


<a

href="?toggle=<?=$task['id']?>"

class="btn-toggle">


<?=

$task['is_completed']

?

'Undo'

:

'Complete'

?>

</a>



<a

href="?edit=<?=$task['id']?>"

class="btn-edit">

Edit

</a>


<a

href="?delete=<?=$task['id']?>"

class="btn-delete"

onclick="return confirm('Delete task?')">

Delete

</a>

</div>

</li>

<?php endwhile; ?>

</ul>



<div class="pagination">

<?php

for($i=1;$i<=$pages;$i++)

{

?>

<a href="?page=<?=$i?>

&search=<?=$search?>

&status=<?=$status?>">

<?=$i?>

</a>

<?php

}

?>

</div>

</div>


<script>

document

.getElementById(

'theme'

)

.onclick=function()

{

document.body

.classList

.toggle(

'dark'

);

}

</script>


</body>

</html>
