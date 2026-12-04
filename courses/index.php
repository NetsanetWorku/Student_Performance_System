<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT c.course_id, c.department_id, c.course_code,
               c.course_name, c.credit_hours, c.created_at,
               d.department_name
        FROM courses c
        INNER JOIN departments d
            ON c.department_id = d.department_id';

if ($search !== '') {
    $sql .= ' WHERE c.course_code LIKE :search
              OR c.course_name LIKE :search
              OR d.department_name LIKE :search';
}

$sql .= ' ORDER BY c.course_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

$courses = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Course Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Course Management</h2>
        <a href="add.php" class="btn btn-primary">+ Add Course</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Course added successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Course updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Course deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search course code, name or department"
                   value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <button class="btn btn-dark w-100">Search</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Department</th>
                        <th>Credit Hours</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$courses): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            No courses found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><?= (int)$course['course_id'] ?></td>
                        <td><?= e($course['course_code']) ?></td>
                        <td><?= e($course['course_name']) ?></td>
                        <td><?= e($course['department_name']) ?></td>
                        <td><?= (int)$course['credit_hours'] ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$course['course_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this course?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="course_id"
                                       value="<?= (int)$course['course_id'] ?>">

                                <button type="submit"
                                        class="btn btn-danger btn-sm">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>
</body>
</html>
