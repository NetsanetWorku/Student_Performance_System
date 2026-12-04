<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'teacher']);

$pdo = getPDO();

$role = (string)($_SESSION['role'] ?? '');

// Get notifications for the logged-in user's role
$stmt = $pdo->prepare("
    SELECT *
    FROM notifications
    WHERE target_role = ? OR target_role = 'all'
    ORDER BY created_at DESC
");

$stmt->execute([$role]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread notifications
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE (target_role = ? OR target_role = 'all')
    AND is_read = 0
");

$stmt->execute([$role]);
$unreadCount = (int)$stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications and Alerts</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>Notifications and Alerts</h2>

    <p class="text-muted">
        Monitor academic alerts and important system notifications.
    </p>

    <div class="alert alert-info">
        Unread Notifications:
        <strong><?= $unreadCount ?></strong>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <?php if (empty($notifications)): ?>

                <div class="alert alert-warning">
                    No notifications available yet.
                </div>

            <?php else: ?>

                <?php foreach ($notifications as $notification): ?>

                    <?php
                    $type = $notification['notification_type'];

                    $badgeClass = match ($type) {
                        'High Risk' => 'bg-danger',
                        'Medium Risk' => 'bg-warning text-dark',
                        'Attendance' => 'bg-info text-dark',
                        'Academic Performance' => 'bg-primary',
                        default => 'bg-secondary'
                    };
                    ?>

                    <div class="border rounded p-3 mb-3
                        <?= (int)$notification['is_read'] === 0 ? 'bg-white' : 'bg-light' ?>">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>
                                <h5>
                                    <?= htmlspecialchars($notification['title']) ?>
                                </h5>

                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($type) ?>
                                </span>
                            </div>

                            <?php if ((int)$notification['is_read'] === 0): ?>
                                <span class="badge bg-danger">Unread</span>
                            <?php else: ?>
                                <span class="badge bg-success">Read</span>
                            <?php endif; ?>

                        </div>

                        <p class="mt-3">
                            <?= nl2br(htmlspecialchars($notification['message'])) ?>
                        </p>

                        <small class="text-muted">
                            <?= htmlspecialchars((string)$notification['created_at']) ?>
                        </small>

                        <div class="mt-3">

                            <?php if ((int)$notification['is_read'] === 0): ?>
                                <form method="POST" action="mark_read.php">
                                    <input type="hidden"
                                           name="notification_id"
                                           value="<?= (int)$notification['notification_id'] ?>">

                                    <button type="submit"
                                            class="btn btn-sm btn-success">
                                        Mark as Read
                                        <?php if ($role === 'admin'): ?>
                                            <form method="POST" action="delete.php"
                                                onsubmit="return confirm('Are you sure you want to delete this notification?');"
                                                class="mt-2">

                                                <input type="hidden"
                                                    name="notification_id"
                                                    value="<?= (int)$notification['notification_id'] ?>">

                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Delete Notification
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

            <a href="../dashboard.php" class="btn btn-secondary mt-3">
                Back to Dashboard
            </a>

        </div>
    </div>

</div>

</body>
</html>
