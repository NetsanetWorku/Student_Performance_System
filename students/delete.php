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
    exit('Invalid form token. Please go back and try again.');
}

$id = filter_var($_POST['student_id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid student ID.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT user_id FROM students WHERE student_id = ? FOR UPDATE'
    );
    $stmt->execute([$id]);
    $student = $stmt->fetch();

    if (!$student) {
        $pdo->rollBack();
        exit('Student not found.');
    }

    $deleteStudent = $pdo->prepare(
        'DELETE FROM students WHERE student_id = ?'
    );
    $deleteStudent->execute([$id]);

    $deleteUser = $pdo->prepare(
        'DELETE FROM users WHERE user_id = ?'
    );
    $deleteUser->execute([$student['user_id']]);

    $pdo->commit();

    header('Location: index.php?deleted=1');
    exit;

} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());
    http_response_code(409);
    exit(
        'The student could not be deleted. They may have related academic records. ' .
        'Keep the record and check its related database records before trying again.'
    );
}
