<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token. Please return and try again.');
}

$id = filter_var(
    $_POST['teacher_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid teacher ID.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT user_id FROM teachers
         WHERE teacher_id = ? FOR UPDATE'
    );
    $stmt->execute([$id]);
    $teacher = $stmt->fetch();

    if (!$teacher) {
        $pdo->rollBack();
        header('Location: index.php?error=' . urlencode('Teacher not found.'));
        exit;
    }

    $deleteTeacher = $pdo->prepare(
        'DELETE FROM teachers WHERE teacher_id = ?'
    );
    $deleteTeacher->execute([$id]);

    $deleteUser = $pdo->prepare(
        'DELETE FROM users WHERE user_id = ?'
    );
    $deleteUser->execute([$teacher['user_id']]);

    $pdo->commit();

    header('Location: index.php?deleted=1');
    exit;

} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    header(
        'Location: index.php?error=' .
        urlencode('Teacher cannot be deleted because related academic records may exist. Keep the account and review its records.')
    );
    exit;
}
