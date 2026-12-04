<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT s.student_id, s.student_number, s.full_name,
               s.gender, s.year_level, s.email,
               d.department_name
        FROM students s
        LEFT JOIN departments d
          ON s.department_id = d.department_id';

if ($search !== '') {
    $sql .= ' WHERE s.full_name LIKE :search
              OR s.student_number LIKE :search';
}

$sql .= ' ORDER BY s.student_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

$students = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
        Student deleted successfully.
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Student Management</h2>
        <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        Student information updated successfully.
    </div>
    <?php endif; ?>
        <a href="add.php" class="btn btn-primary">+ Add Student</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">
            Student registered successfully!
        </div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search by name or student ID"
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
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Year</th>
                        <th>Department</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$students): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No students found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= e($student['student_number']) ?></td>
                        <td><?= e($student['full_name']) ?></td>
                        <td><?= e($student['gender']) ?></td>
                        <td><?= (int)$student['year_level'] ?></td>
                        <td><?= e($student['department_name'] ?? 'Not assigned') ?></td>
                        <td><?= e($student['email']) ?></td>
                        <td>
                            <a href="view.php?id=<?= (int)$student['student_id'] ?>"
                                class="btn btn-info btn-sm">View</a>

                            <a href="edit.php?id=<?= (int)$student['student_id'] ?>"
                                class="btn btn-warning btn-sm">Edit</a>

                            <a href="delete.php?id=<?= (int)$student['student_id'] ?>"
                                class="btn btn-danger btn-sm">Delete</a>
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
