<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$departments = $pdo->query(
    'SELECT department_id, department_name
     FROM departments ORDER BY department_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Please refresh and try again.';
    } else {
        $studentNumber = trim($_POST['student_number'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $email = trim($_POST['email'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $yearLevel = filter_var(
            $_POST['year_level'] ?? '',
            FILTER_VALIDATE_INT
        );
        $departmentId = ($_POST['department_id'] ?? '') !== ''
            ? (int) $_POST['department_id']
            : null;

        if (
            $studentNumber === '' || $fullName === '' ||
            $username === '' || strlen($password) < 10 ||
            $yearLevel === false || $yearLevel < 1 ||
            $yearLevel > 255 ||
            !in_array($gender, ['', 'Male', 'Female'], true) ||
            ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
        ) {
            $error = 'Please enter valid student information. Password must be at least 10 characters.';
        } else {
            try {
                $pdo->beginTransaction();

                $userStmt = $pdo->prepare(
                    'INSERT INTO users (username, password, role)
                     VALUES (?, ?, ?)'
                );
                $userStmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    'student'
                ]);

                $userId = (int) $pdo->lastInsertId();

                $studentStmt = $pdo->prepare(
                    'INSERT INTO students
                    (user_id, department_id, student_number,
                     full_name, gender, year_level, email)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                $studentStmt->execute([
                    $userId,
                    $departmentId,
                    $studentNumber,
                    $fullName,
                    $gender ?: null,
                    $yearLevel,
                    $email ?: null
                ]);

                $pdo->commit();
                header('Location: index.php?added=1');
                exit;

            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($exception->getMessage());
                $error = 'Could not register student. Check whether the student number or username already exists.';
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
    <title>Add Student | Student Performance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 750px;">
        <div class="card-body p-4">
            <h2 class="mb-4">Register New Student</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Student ID</label>
                    <input name="student_number" class="form-control"
                           maxlength="30" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input name="full_name" class="form-control"
                           maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input name="username" class="form-control"
                           maxlength="50" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Initial Password</label>
                    <input type="password" name="password"
                           class="form-control" minlength="10" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control" maxlength="100">
                </div>

                <div class="mb-3">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Year Level</label>
                    <input type="number" name="year_level"
                           class="form-control" min="1" max="255" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">Select department (optional)</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int)$department['department_id'] ?>">
                                <?= e($department['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Register Student
                </button>
                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
