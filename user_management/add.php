<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $allowedRoles = ['admin', 'teacher', 'student'];

    if ($username === '' || $password === '' || $role === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Username must contain 3 to 50 characters.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = 'Invalid account role.';
    } else {

        $check = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $check->execute([$username]);

        if ($check->fetch()) {
            $error = 'This username already exists.';
        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO users
                (username, password, role, is_active)
                VALUES (?, ?, ?, 1)
            ");

            $stmt->execute([
                $username,
                $hashedPassword,
                $role
            ]);

            $success = 'New user account created successfully!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New User</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>Add New User</h2>
    <p class="text-muted">Create a new system account.</p>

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
                    <label class="form-label">Username</label>
                    <input type="text"
                           name="username"
                           class="form-control"
                           minlength="3"
                           maxlength="50"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password"
                           name="password"
                           class="form-control"
                           minlength="8"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Account Role</label>

                    <select name="role" class="form-select" required>
                        <option value="">Select Role</option>
                        <option value="admin">Administrator</option>
                        <option value="teacher">Teacher</option>
                        <option value="student">Student</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Create User
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Back to User Management
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
