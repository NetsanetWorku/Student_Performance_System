<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $type = $_POST['notification_type'] ?? 'General';
    $targetRole = $_POST['target_role'] ?? 'admin';

    $allowedTypes = [
        'High Risk',
        'Medium Risk',
        'Attendance',
        'Academic Performance',
        'General'
    ];

    $allowedRoles = ['admin', 'teacher', 'all'];

    if ($title === '' || $message === '') {
        $error = 'Please enter both title and message.';
    } elseif (!in_array($type, $allowedTypes, true)) {
        $error = 'Invalid notification type.';
    } elseif (!in_array($targetRole, $allowedRoles, true)) {
        $error = 'Invalid target role.';
    } else {

        $stmt = $pdo->prepare("
            INSERT INTO notifications
            (title, message, notification_type, target_role)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $title,
            $message,
            $type,
            $targetRole
        ]);

        $success = 'Notification created successfully!';

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Notification</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>Create Notification</h2>
    <p class="text-muted">Send an academic alert to administrators or teachers.</p>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <?php if ($success !== ''): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Notification Title</label>
                    <input type="text"
                           name="title"
                           class="form-control"
                           maxlength="255"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notification Message</label>
                    <textarea name="message"
                              class="form-control"
                              rows="4"
                              required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notification Type</label>

                    <select name="notification_type" class="form-select">
                        <option value="High Risk">High Risk</option>
                        <option value="Medium Risk">Medium Risk</option>
                        <option value="Attendance">Attendance</option>
                        <option value="Academic Performance">Academic Performance</option>
                        <option value="General" selected>General</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Send To</label>

                    <select name="target_role" class="form-select">
                        <option value="admin">Administrators</option>
                        <option value="teacher">Teachers</option>
                        <option value="all">Everyone</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Create Notification
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Back to Notifications
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
