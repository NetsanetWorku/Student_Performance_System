<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT a.attendance_id, a.enrollment_id,
               a.total_classes, a.attended_classes,
               a.attendance_percentage,
               s.student_number, s.full_name,
               c.course_code, c.course_name,
               e.academic_year, e.semester
        FROM attendance a
        INNER JOIN enrollments e ON a.enrollment_id = e.enrollment_id
        INNER JOIN students s ON e.student_id = s.student_id
        INNER JOIN courses c ON e.course_id = c.course_id';

if ($search !== '') {
    $sql .= ' WHERE s.full_name LIKE :name
              OR s.student_number LIKE :number
              OR c.course_name LIKE :course
              OR c.course_code LIKE :code
              OR e.academic_year LIKE :year';
}

$sql .= ' ORDER BY a.attendance_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $term = '%' . $search . '%';
    $stmt->execute([
        'name' => $term,
        'number' => $term,
        'course' => $term,
        'code' => $term,
        'year' => $term
    ]);
} else {
    $stmt->execute();
}

$records = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Attendance Management</h2>
        <a href="add.php" class="btn btn-primary">+ Record Attendance</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">
            Attendance recorded successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">
            Attendance updated successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">
            Attendance record deleted successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= e($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search student, course or academic year"
                   value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-dark w-100">
                Search
            </button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Academic Year</th>
                        <th>Total Classes</th>
                        <th>Attended</th>
                        <th>Absent</th>
                        <th>Attendance %</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (!$records): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            No attendance records found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($records as $record): ?>
                    <?php
                    $total = (int)$record['total_classes'];
                    $attended = (int)$record['attended_classes'];
                    $absent = $total - $attended;
                    $percentage = (float)$record['attendance_percentage'];
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($record['full_name']) ?></strong><br>
                            <small><?= e($record['student_number']) ?></small>
                        </td>

                        <td>
                            <?= e($record['course_code']) ?><br>
                            <small><?= e($record['course_name']) ?></small>
                        </td>

                        <td>
                            <?= e($record['academic_year']) ?><br>
                            Semester <?= (int)$record['semester'] ?>
                        </td>

                        <td><?= $total ?></td>
                        <td><?= $attended ?></td>
                        <td><?= $absent ?></td>

                        <td>
                            <?php if ($total === 0): ?>
                                <span class="badge bg-secondary">Not started</span>
                            <?php else: ?>
                                <strong><?= number_format($percentage, 2) ?>%</strong>
                                <?php if ($percentage < 75): ?>
                                    <br><span class="badge bg-danger">Low attendance</span>
                                <?php else: ?>
                                    <br><span class="badge bg-success">Good attendance</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a href="edit.php?id=<?= (int)$record['attendance_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this attendance record?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="attendance_id"
                                       value="<?= (int)$record['attendance_id'] ?>">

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
