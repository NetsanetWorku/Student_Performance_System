<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$userId = filter_input(
    INPUT_POST,
    'user_id',
    FILTER_VALIDATE_INT
);

if (!$userId || $userId < 1) {
    header('Location: index.php');
    exit;
}

// Prevent administrator from deactivating their own account.
if ($userId === (int)$_SESSION['user_id']) {
    exit('You cannot deactivate your own account.');
}

$pdo = getPDO();

$stmt = $pdo->prepare("
    SELECT is_active
    FROM users
    WHERE user_id = ?
");

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit('User not found.');
}

$newStatus = ((int)$user['is_active'] === 1) ? 0 : 1;

$update = $pdo->prepare("
    UPDATE users
    SET is_active = ?
    WHERE user_id = ?
");

$update->execute([$newStatus, $userId]);

header('Location: index.php');
exit;
