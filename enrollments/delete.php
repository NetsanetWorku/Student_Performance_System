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
    $_POST['enrollment_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid enrollment ID.');
}

try {
    $stmt = $pdo->prepare(
        'DELETE FROM enrollments WHERE enrollment_id = ?'
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        header(
            'Location: index.php?error=' .
            urlencode('Enrollment not found.')
        );
        exit;
    }

    header('Location: index.php?deleted=1');
    exit;

} catch (PDOException $exception) {
    error_log($exception->getMessage());

    header(
        'Location: index.php?error=' .
        urlencode('This enrollment cannot be deleted because related academic records may exist.')
    );
    exit;
}
