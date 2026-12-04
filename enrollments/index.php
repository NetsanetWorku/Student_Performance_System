<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT e.enrollment_id, e.student_id, e.course_id,
               e.academic_year, e.semester, e.created_at,
               s.student_number, s.full_name,
               c.course_code, c.course_name
        FROM enrollments e
        INNER JOIN students s ON e.student_id = s.student_id
        INNER JOIN courses c ON e.course_id = c.course_id';

if ($search !== '') {
    $sql .= ' WHERE s.full_name LIKE :student_name
              OR s.student_number LIKE :student_number
              OR c.course_name LIKE :course_name
              OR c.course_code LIKE :course_code
              OR e.academic_year LIKE :academic_year';
}

$sql .= ' ORDER BY e.enrollment_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $term = "%$search%";
    $stmt->execute([
        'student_name' => $term,
        'student_number' => $term,
        'course_name' => $term,
        'course_code' => $term,
        'academic_year' => $term
    ]);
} else {
    $stmt->execute();
}

$enrollments = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Course Enrollment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Student Course Enrollment</h2>
        <a href="add.php" class="btn btn-primary">+ Enroll Student</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Student enrolled successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Enrollment updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Enrollment deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search student, course or academic year"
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
                        <th>Student Number</th>
                        <th>Student Name</th>
                        <th>Course</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$enrollments): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No enrollments found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($enrollments as $enrollment): ?>
                    <tr>
                        <td><?= (int)$enrollment['enrollment_id'] ?></td>
                        <td><?= e($enrollment['student_number']) ?></td>
                        <td><?= e($enrollment['full_name']) ?></td>
                        <td>
                            <?= e($enrollment['course_code']) ?> -
                            <?= e($enrollment['course_name']) ?>
                        </td>
                        <td><?= e($enrollment['academic_year']) ?></td>
                        <td><?= (int)$enrollment['semester'] ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$enrollment['enrollment_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this enrollment? Related academic records may depend on it.');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="enrollment_id"
                                       value="<?= (int)$enrollment['enrollment_id'] ?>">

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
