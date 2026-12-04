<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid student ID.');
}

$stmt = $pdo->prepare(
    'SELECT s.*, d.department_name, u.username
     FROM students s
     LEFT JOIN departments d ON s.department_id = d.department_id
     LEFT JOIN users u ON s.user_id = u.user_id
     WHERE s.student_id = ?'
);
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
        <div class="card-body p-4">
            <h2 class="mb-4">Student Details</h2>

            <table class="table table-bordered">
                <tr><th>Student ID</th><td><?= e($student['student_number']) ?></td></tr>
                <tr><th>Full Name</th><td><?= e($student['full_name']) ?></td></tr>
                <tr><th>Username</th><td><?= e($student['username']) ?></td></tr>
                <tr><th>Email</th><td><?= e($student['email']) ?></td></tr>
                <tr><th>Gender</th><td><?= e($student['gender']) ?></td></tr>
                <tr><th>Year Level</th><td><?= (int)$student['year_level'] ?></td></tr>
                <tr><th>Department</th><td><?= e($student['department_name'] ?? 'Not assigned') ?></td></tr>
            </table>

            <a href="edit.php?id=<?= (int)$student['student_id'] ?>"
               class="btn btn-warning">Edit Student</a>
            <a href="index.php" class="btn btn-secondary">Back to List</a>
            <form method="post" action="delete.php"
            onsubmit="return confirm('Are you sure you want to delete this student?');"
                class="d-inline">

            <input type="hidden" name="csrf_token"
                value="<?= e(csrf_token()) ?>">

            <input type="hidden" name="student_id"
                value="<?= (int)$student['student_id'] ?>">

            <button type="submit" class="btn btn-danger">
                Delete Student
            </button>
        </form>
        </div>
    </div>
</div>
</body>
</html>
