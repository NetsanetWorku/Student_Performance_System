<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'teacher']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$notificationId = filter_input(
    INPUT_POST,
    'notification_id',
    FILTER_VALIDATE_INT
);

if (!$notificationId || $notificationId < 1) {
    header('Location: index.php');
    exit;
}

$role = (string)($_SESSION['role'] ?? '');

$pdo = getPDO();

$stmt = $pdo->prepare("
    UPDATE notifications
    SET is_read = 1
    WHERE notification_id = ?
      AND (target_role = ? OR target_role = 'all')
");

$stmt->execute([$notificationId, $role]);

header('Location: index.php');
exit;
