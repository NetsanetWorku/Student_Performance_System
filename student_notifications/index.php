<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$pdo = getPDO();
$userId = (int)($_SESSION['user_id'] ?? 0);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ========================================
// MARK NOTIFICATION AS READ
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string)($_POST['csrf_token'] ?? '');
    $notificationId = filter_input(
        INPUT_POST,
        'notification_id',
        FILTER_VALIDATE_INT
    );

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid request token. Please try again.';

    } elseif (!$notificationId || $notificationId < 1) {

        $error = 'Invalid notification ID.';

    } else {

        $stmt = $pdo->prepare("
            INSERT IGNORE INTO student_notification_reads
                (notification_id, user_id)
            SELECT
                n.notification_id,
                ?
            FROM notifications n
            WHERE n.notification_id = ?
              AND n.target_role IN ('student', 'all')
              AND (
                    n.recipient_user_id = ?
                    OR (
                        n.recipient_user_id IS NULL
                        AND n.target_role = 'all'
                    )
              )
              AND (
                    n.notification_type <> 'Attendance'
                    OR NOT EXISTS (
                        SELECT 1
                        FROM enrollments e
                        INNER JOIN attendance a
                            ON a.enrollment_id = e.enrollment_id
                        WHERE e.student_id = (
                            SELECT s.student_id
                            FROM students s
                            WHERE s.user_id = ?
                            LIMIT 1
                        )
                        AND e.enrollment_id = n.source_enrollment_id
                        AND a.attendance_percentage >= 75
                    )
              )
        ");

        $stmt->execute([
            $userId,
            $notificationId,
            $userId,
            $userId
        ]);

        if ($stmt->rowCount() > 0) {
            $message = 'Notification marked as read successfully.';
        } else {
            $message = 'Notification is already read or is no longer available.';
        }

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// ========================================
// GET STUDENT NOTIFICATIONS
// ========================================
$stmt = $pdo->prepare("
    SELECT
        n.notification_id,
        n.title,
        n.message,
        n.notification_type,
        n.created_at,

        CASE
            WHEN r.read_id IS NULL THEN 0
            ELSE 1
        END AS student_is_read

    FROM notifications n

    LEFT JOIN student_notification_reads r
        ON r.notification_id = n.notification_id
       AND r.user_id = ?

    WHERE n.target_role IN ('student', 'all')

      AND (
            n.recipient_user_id = ?
            OR (
                n.recipient_user_id IS NULL
                AND n.target_role = 'all'
            )
      )

      AND (
            n.notification_type <> 'Attendance'
            OR NOT EXISTS (
                SELECT 1
                FROM enrollments e
                INNER JOIN attendance a
                    ON a.enrollment_id = e.enrollment_id
                WHERE e.student_id = (
                    SELECT s.student_id
                    FROM students s
                    WHERE s.user_id = ?
                    LIMIT 1
                )
                AND e.enrollment_id = n.source_enrollment_id
                AND a.attendance_percentage >= 75
            )
      )

    ORDER BY n.created_at DESC, n.notification_id DESC
");

$stmt->execute([
    $userId,
    $userId,
    $userId
]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// COUNT UNREAD NOTIFICATIONS
// ========================================
$unreadCount = 0;

foreach ($notifications as $notification) {
    if ((int)$notification['student_is_read'] === 0) {
        $unreadCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Notifications</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h2>Student Notifications</h2>
            <p class="text-muted mb-0">
                View important academic announcements and alerts.
            </p>
        </div>

        <a href="../dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5>Total Notifications: <?= count($notifications) ?></h5>

            <h5 class="text-danger mb-0">
                Unread Notifications: <?= $unreadCount ?>
            </h5>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= h($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if (empty($notifications)): ?>

        <div class="alert alert-info">
            No notifications are available at the moment.
        </div>

    <?php else: ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="card shadow-sm mb-3">
                <div class="card-body">

                    <div class="d-flex justify-content-between flex-wrap gap-2">

                        <h5 class="card-title">
                            <?= h($notification['title']) ?>
                        </h5>

                        <?php if ((int)$notification['student_is_read'] === 1): ?>
                            <span class="badge bg-success">Read</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Unread</span>
                        <?php endif; ?>

                    </div>

                    <p class="text-muted mb-2">
                        <?= h($notification['notification_type']) ?>
                        |
                        <?= h($notification['created_at']) ?>
                    </p>

                    <p class="card-text">
                        <?= nl2br(h($notification['message'])) ?>
                    </p>

                    <?php if ((int)$notification['student_is_read'] === 0): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= h($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="notification_id"
                                value="<?= (int)$notification['notification_id'] ?>"
                            >

                            <button
                                type="submit"
                                class="btn btn-primary btn-sm"
                            >
                                Mark as Read
                            </button>

                        </form>

                    <?php endif; ?>

                </div>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
