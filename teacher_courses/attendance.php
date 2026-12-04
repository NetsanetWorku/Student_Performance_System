<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['teacher']);

$pdo = getPDO();
$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid security token. Please refresh the page.';

    } else {

        $enrollmentId = filter_var(
            $_POST['enrollment_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $totalClasses = filter_var(
            $_POST['total_classes'] ?? null,
            FILTER_VALIDATE_INT
        );

        $attendedClasses = filter_var(
            $_POST['attended_classes'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $enrollmentId === false ||
            $enrollmentId === null ||
            $totalClasses === false ||
            $totalClasses === null ||
            $attendedClasses === false ||
            $attendedClasses === null ||
            $totalClasses < 1 ||
            $attendedClasses < 0 ||
            $attendedClasses > $totalClasses ||
            $totalClasses > 65535 ||
            $attendedClasses > 65535
        ) {

            $error = 'Please enter valid attendance values.';

        } else {

            // Verify teacher ownership and get student information
            $checkSql = "
                SELECT
                    e.enrollment_id,
                    s.user_id,
                    s.full_name,
                    c.course_name
                FROM teachers t
                INNER JOIN teacher_course_assignments tca
                    ON t.teacher_id = tca.teacher_id
                INNER JOIN enrollments e
                    ON e.course_id = tca.course_id
                    AND e.academic_year = tca.academic_year
                    AND e.semester = tca.semester
                INNER JOIN students s
                    ON s.student_id = e.student_id
                INNER JOIN courses c
                    ON c.course_id = e.course_id
                WHERE t.user_id = ?
                  AND e.enrollment_id = ?
                LIMIT 1
            ";

            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$userId, $enrollmentId]);
            $studentInfo = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if (!$studentInfo) {

                $error = 'You are not authorized to update this student attendance.';

            } else {

                $percentage = ($attendedClasses / $totalClasses) * 100;
                $studentUserId = (int)$studentInfo['user_id'];
                $studentName = $studentInfo['full_name'];
                $courseName = $studentInfo['course_name'];

                try {

                    $pdo->beginTransaction();

                    // Save attendance
                    $saveSql = "
                        INSERT INTO attendance (
                            enrollment_id,
                            total_classes,
                            attended_classes,
                            attendance_percentage
                        )
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            total_classes = VALUES(total_classes),
                            attended_classes = VALUES(attended_classes),
                            attendance_percentage = VALUES(attendance_percentage)
                    ";

                    $saveStmt = $pdo->prepare($saveSql);

                    $saveStmt->execute([
                        $enrollmentId,
                        $totalClasses,
                        $attendedClasses,
                        $percentage
                    ]);

                    // Determine attendance alert
                    $alertTitle = '';
                    $alertMessage = '';

                    if ($percentage < 60) {

                        $alertTitle = 'Critical Attendance Alert';

                        $alertMessage =
                            "Dear {$studentName}, your attendance in {$courseName} " .
                            "is critically low at " . number_format($percentage, 2) .
                            "%. Please contact your instructor and improve your attendance. " .
                            "Attendance reference: #{$enrollmentId}";

                    } elseif ($percentage < 75) {

                        $alertTitle = 'Attendance Warning';

                        $alertMessage =
                            "Dear {$studentName}, your attendance in {$courseName} " .
                            "is " . number_format($percentage, 2) .
                            "%. Your attendance is below 75%. Please attend classes " .
                            "regularly to improve your attendance. " .
                            "Attendance reference: #{$enrollmentId}";
                    }

                    // Find an existing alert for this enrollment and student
                    $findAlertSql = "
                        SELECT notification_id, title, message
                        FROM notifications
                        WHERE source_enrollment_id = ?
                          AND recipient_user_id = ?
                          AND notification_type = 'Attendance'
                        LIMIT 1
                    ";

                    $findAlertStmt = $pdo->prepare($findAlertSql);
                    $findAlertStmt->execute([
                        $enrollmentId,
                        $studentUserId
                    ]);

                    $existingAlert = $findAlertStmt->fetch(PDO::FETCH_ASSOC);

                    if ($percentage >= 75) {

                        // Attendance recovered: remove existing alert
                        if ($existingAlert) {

                            $deleteAlertStmt = $pdo->prepare("
                                DELETE FROM notifications
                                WHERE notification_id = ?
                            ");

                            $deleteAlertStmt->execute([
                                $existingAlert['notification_id']
                            ]);
                        }

                    } else {

                        if ($existingAlert) {

                            // Update alert instead of creating duplicates
                            $alertChanged =
                                $existingAlert['title'] !== $alertTitle ||
                                $existingAlert['message'] !== $alertMessage;

                            $updateAlertStmt = $pdo->prepare("
                                UPDATE notifications
                                SET title = ?,
                                    message = ?,
                                    created_at = CURRENT_TIMESTAMP
                                WHERE notification_id = ?
                            ");

                            $updateAlertStmt->execute([
                                $alertTitle,
                                $alertMessage,
                                $existingAlert['notification_id']
                            ]);

                            // Reset read status only if alert content changed
                            if ($alertChanged) {

                                $resetReadStmt = $pdo->prepare("
                                    DELETE FROM student_notification_reads
                                    WHERE notification_id = ?
                                      AND user_id = ?
                                ");

                                $resetReadStmt->execute([
                                    $existingAlert['notification_id'],
                                    $studentUserId
                                ]);
                            }

                        } else {

                            // Create new private student attendance alert
                            $insertAlertStmt = $pdo->prepare("
                                INSERT INTO notifications (
                                    title,
                                    message,
                                    notification_type,
                                    target_role,
                                    recipient_user_id,
                                    source_enrollment_id,
                                    is_read
                                )
                                VALUES (
                                    ?,
                                    ?,
                                    'Attendance',
                                    'student',
                                    ?,
                                    ?,
                                    0
                                )
                            ");

                            $insertAlertStmt->execute([
                                $alertTitle,
                                $alertMessage,
                                $studentUserId,
                                $enrollmentId
                            ]);
                        }
                    }

                    $pdo->commit();

                    $message = 'Attendance saved successfully.';

                    if ($percentage < 60) {
                        $message .= ' Critical attendance alert sent to the student.';
                    } elseif ($percentage < 75) {
                        $message .= ' Attendance warning sent to the student.';
                    } else {
                        $message .= ' Attendance is satisfactory; no warning is active.';
                    }

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $error = 'Failed to save attendance. Please try again.';
                }
            }
        }
    }
}

// Get assigned course attendance records
$sql = "
    SELECT
        e.enrollment_id,
        s.student_id,
        s.full_name,
        c.course_code,
        c.course_name,
        e.academic_year,
        e.semester,
        a.total_classes,
        a.attended_classes,
        a.attendance_percentage
    FROM teachers t
    INNER JOIN teacher_course_assignments tca
        ON t.teacher_id = tca.teacher_id
    INNER JOIN courses c
        ON c.course_id = tca.course_id
    INNER JOIN enrollments e
        ON e.course_id = c.course_id
        AND e.academic_year = tca.academic_year
        AND e.semester = tca.semester
    INNER JOIN students s
        ON s.student_id = e.student_id
    LEFT JOIN attendance a
        ON a.enrollment_id = e.enrollment_id
    WHERE t.user_id = ?
    ORDER BY c.course_name, s.full_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Attendance Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

    <h2 class="mb-3">Student Attendance Management</h2>

    <a href="../dashboard.php" class="btn btn-secondary mb-3">
        Back to Dashboard
    </a>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($records)): ?>

        <div class="alert alert-info">
            No enrolled students found in your assigned courses.
        </div>

    <?php else: ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered table-striped align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Total Classes</th>
                                <th>Attended Classes</th>
                                <th>Attendance (%)</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($records as $index => $record): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($record['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $record['course_code'] . ' - ' .
                                        $record['course_name']
                                    ) ?>
                                </td>

                                <td>
                                    <form method="POST" class="d-flex flex-wrap gap-2">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                               name="enrollment_id"
                                               value="<?= (int)$record['enrollment_id'] ?>">

                                        <input type="number"
                                               name="total_classes"
                                               class="form-control"
                                               min="1"
                                               max="65535"
                                               required
                                               value="<?= (int)($record['total_classes'] ?? 0) ?>"
                                               style="width:100px">

                                </td>

                                <td>
                                        <input type="number"
                                               name="attended_classes"
                                               class="form-control"
                                               min="0"
                                               max="65535"
                                               required
                                               value="<?= (int)($record['attended_classes'] ?? 0) ?>"
                                               style="width:100px">
                                </td>

                                <td>
                                    <?= number_format(
                                        (float)($record['attendance_percentage'] ?? 0),
                                        2
                                    ) ?>%
                                </td>

                                <td>
                                        <button type="submit"
                                                class="btn btn-primary btn-sm">
                                            Save Attendance
                                        </button>

                                    </form>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <p class="text-muted">
                    Total students: <?= count($records) ?>
                </p>

            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
