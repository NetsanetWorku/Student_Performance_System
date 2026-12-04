<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$enrollmentId = '';
$totalClasses = '0';
$attendedClasses = '0';

$enrollments = $pdo->query(
    'SELECT e.enrollment_id, e.academic_year, e.semester,
            s.student_number, s.full_name,
            c.course_code, c.course_name
     FROM enrollments e
     INNER JOIN students s ON e.student_id = s.student_id
     INNER JOIN courses c ON e.course_id = c.course_id
     LEFT JOIN attendance a ON e.enrollment_id = a.enrollment_id
     WHERE a.attendance_id IS NULL
     ORDER BY s.full_name, c.course_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $enrollmentId = trim($_POST['enrollment_id'] ?? '');
        $totalClasses = trim($_POST['total_classes'] ?? '');
        $attendedClasses = trim($_POST['attended_classes'] ?? '');

        $eid = filter_var($enrollmentId, FILTER_VALIDATE_INT);
        $total = filter_var($totalClasses, FILTER_VALIDATE_INT);
        $attended = filter_var($attendedClasses, FILTER_VALIDATE_INT);

        if (
            $eid === false || $eid < 1 ||
            $total === false || $total < 0 || $total > 65535 ||
            $attended === false || $attended < 0 ||
            $attended > 65535 ||
            $attended > $total
        ) {
            $error = 'Enter valid class numbers. Attended classes cannot exceed total classes.';
        } else {
            try {
                $check = $pdo->prepare(
                    'SELECT COUNT(*) FROM enrollments WHERE enrollment_id = ?'
                );
                $check->execute([$eid]);

                if ((int)$check->fetchColumn() === 0) {
                    throw new RuntimeException('Selected enrollment does not exist.');
                }

                $percentage = $total > 0
                    ? ($attended / $total) * 100
                    : 0;

                $insert = $pdo->prepare(
                    'INSERT INTO attendance
                     (enrollment_id, total_classes,
                      attended_classes, attendance_percentage)
                     VALUES (?, ?, ?, ?)'
                );

                $insert->execute([
                    $eid,
                    $total,
                    $attended,
                    number_format($percentage, 2, '.', '')
                ]);

                header('Location: index.php?added=1');
                exit;

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not save attendance. This enrollment may already have an attendance record.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    }
}

$preview = null;
if (is_numeric($totalClasses) &&
    is_numeric($attendedClasses) &&
    (int)$totalClasses > 0 &&
    (int)$attendedClasses <= (int)$totalClasses) {
    $preview = ((int)$attendedClasses / (int)$totalClasses) * 100;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Record Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:750px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Record Student Attendance</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!$enrollments): ?>
                <div class="alert alert-warning">
                    No available enrollments found. Create an enrollment first, or check whether attendance has already been recorded for all enrollments.
                </div>
            <?php else: ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Student and Course</label>
                    <select name="enrollment_id" class="form-select" required>
                        <option value="">Select Enrollment</option>

                        <?php foreach ($enrollments as $item): ?>
                            <option value="<?= (int)$item['enrollment_id'] ?>"
                                <?= $enrollmentId === (string)$item['enrollment_id'] ? 'selected' : '' ?>>
                                <?= e($item['student_number']) ?> -
                                <?= e($item['full_name']) ?> |
                                <?= e($item['course_code']) ?> -
                                <?= e($item['course_name']) ?> |
                                <?= e($item['academic_year']) ?> |
                                Semester <?= (int)$item['semester'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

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
                    <strong>Attendance percentage:</strong>
                    <?php if ($preview === null): ?>
                        Not available until at least one class is held.
                    <?php else: ?>
                        <?= number_format($preview, 2) ?>%
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Attendance
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
