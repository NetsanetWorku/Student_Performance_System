<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid attendance ID.');
}

$stmt = $pdo->prepare(
    'SELECT a.*, s.student_number, s.full_name,
            c.course_code, c.course_name,
            e.academic_year, e.semester
     FROM attendance a
     INNER JOIN enrollments e ON a.enrollment_id = e.enrollment_id
     INNER JOIN students s ON e.student_id = s.student_id
     INNER JOIN courses c ON e.course_id = c.course_id
     WHERE a.attendance_id = ?'
);

$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(404);
    exit('Attendance record not found.');
}

$totalClasses = (string)$record['total_classes'];
$attendedClasses = (string)$record['attended_classes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $totalClasses = trim($_POST['total_classes'] ?? '');
        $attendedClasses = trim($_POST['attended_classes'] ?? '');

        $total = filter_var($totalClasses, FILTER_VALIDATE_INT);
        $attended = filter_var($attendedClasses, FILTER_VALIDATE_INT);

        if (
            $total === false || $total < 0 || $total > 65535 ||
            $attended === false || $attended < 0 ||
            $attended > 65535 || $attended > $total
        ) {
            $error = 'Enter valid class numbers. Attended classes cannot exceed total classes.';
        } else {
            $percentage = $total > 0
                ? ($attended / $total) * 100
                : 0;

            try {
                $update = $pdo->prepare(
                    'UPDATE attendance
                     SET total_classes = ?,
                         attended_classes = ?,
                         attendance_percentage = ?
                     WHERE attendance_id = ?'
                );

                $update->execute([
                    $total,
                    $attended,
                    number_format($percentage, 2, '.', ''),
                    $id
                ]);

                header('Location: index.php?updated=1');
                exit;

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not update attendance.';
            }
        }
    }
}

$preview = null;

if ((int)$totalClasses > 0 &&
    (int)$attendedClasses <= (int)$totalClasses) {
    $preview = ((int)$attendedClasses / (int)$totalClasses) * 100;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:750px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Edit Attendance</h2>

            <div class="alert alert-secondary">
                <strong>Student:</strong>
                <?= e($record['full_name']) ?>
                (<?= e($record['student_number']) ?>)
                <br>

                <strong>Course:</strong>
                <?= e($record['course_code']) ?> -
                <?= e($record['course_name']) ?>
                <br>

                <strong>Academic Year:</strong>
                <?= e($record['academic_year']) ?>
                |
                <strong>Semester:</strong>
                <?= (int)$record['semester'] ?>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Total Classes Held</label>
                    <input type="number" name="total_classes"
                           class="form-control" min="0" max="65535"
                           step="1" value="<?= e($totalClasses) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Classes Attended</label>
                    <input type="number" name="attended_classes"
                           class="form-control" min="0" max="65535"
                           step="1" value="<?= e($attendedClasses) ?>" required>
                </div>

                <div class="alert alert-info">
                    <strong>Updated attendance percentage:</strong>
                    <?php if ($preview === null): ?>
                        Not available until at least one class is held.
                    <?php else: ?>
                        <?= number_format($preview, 2) ?>%
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    Update Attendance
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

        </div>
    </div>
</div>

</body>
</html>
