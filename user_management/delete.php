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

// Prevent deleting the currently logged-in administrator.
if ($userId === (int)$_SESSION['user_id']) {
    exit('You cannot delete your own account.');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare("
        SELECT user_id, role, is_active
        FROM users
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit('User not found.');
    }

    // Prevent deleting the last active administrator.
    if (
        $user['role'] === 'admin' &&
        (int)$user['is_active'] === 1
    ) {
        $check = $pdo->query("
            SELECT COUNT(*)
            FROM users
            WHERE role = 'admin'
            AND is_active = 1
        ");

        if ((int)$check->fetchColumn() <= 1) {
            exit('You cannot delete the last active administrator.');
        }
    }

    $delete = $pdo->prepare("
        DELETE FROM users
        WHERE user_id = ?
    ");

    $delete->execute([$userId]);

    header('Location: index.php');
    exit;

} catch (PDOException $e) {
    exit(
        'Unable to delete this account. It may be linked to other records. ' .
        'Please check its database relationships.'
    );
}
