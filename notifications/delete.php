<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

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

$pdo = getPDO();

$stmt = $pdo->prepare("
    DELETE FROM notifications
    WHERE notification_id = ?
");

$stmt->execute([$notificationId]);

header('Location: index.php');
exit;
