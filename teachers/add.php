<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$fullName = '';
$email = '';
$username = '';
$departmentId = '';

$departments = $pdo->query(
    'SELECT department_id, department_name
     FROM departments ORDER BY department_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $departmentId = trim($_POST['department_id'] ?? '');

        $deptId = $departmentId === ''
            ? null
            : filter_var($departmentId, FILTER_VALIDATE_INT);

        if (
            $fullName === '' || strlen($fullName) > 100 ||
            $username === '' || strlen($username) > 50 ||
            strlen($password) < 10 ||
            ($email !== '' &&
                (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                 strlen($email) > 100)) ||
            ($departmentId !== '' &&
                ($deptId === false || $deptId < 1))
        ) {
            $error = 'Enter valid information. Password must contain at least 10 characters.';
        } else {
            try {
                $pdo->beginTransaction();

                if ($deptId !== null) {
                    $check = $pdo->prepare(
                        'SELECT COUNT(*) FROM departments WHERE department_id = ?'
                    );
                    $check->execute([$deptId]);

                    if ((int)$check->fetchColumn() === 0) {
                        throw new RuntimeException('Please select a valid department.');
                    }
                }

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $userStmt = $pdo->prepare(
                    "INSERT INTO users (username, password, role, is_active)
                     VALUES (?, ?, 'teacher', 1)"
                );

                $userStmt->execute([
                    $username,
                    $hashedPassword
                ]);

                $userId = (int)$pdo->lastInsertId();

                $teacherStmt = $pdo->prepare(
                    'INSERT INTO teachers
                     (user_id, department_id, full_name, email)
                     VALUES (?, ?, ?, ?)'
                );

                $teacherStmt->execute([
                    $userId,
                    $deptId,
                    $fullName,
                    $email !== '' ? $email : null
                ]);

                $pdo->commit();

                header('Location: index.php?added=1');
                exit;

            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($exception->getMessage());

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Could not create teacher. The username may already exist.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:650px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Register New Teacher</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name"
                           class="form-control" maxlength="100"
                           value="<?= e($fullName) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control" maxlength="100"
                           value="<?= e($email) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username"
                           class="form-control" maxlength="50"
                           value="<?= e($username) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password"
                           class="form-control" minlength="10"
                           autocomplete="new-password" required>
                    <small class="text-muted">
                        Use at least 10 characters.
                    </small>
                </div>

                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">Not assigned</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int)$department['department_id'] ?>"
                                <?= (string)$departmentId === (string)$department['department_id'] ? 'selected' : '' ?>>
                                <?= e($department['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Create Teacher Account
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

        </div>
    </div>
</div>

</body>
</html>
