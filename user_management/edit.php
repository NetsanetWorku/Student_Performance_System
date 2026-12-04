<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$success = '';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1) {
    exit('Invalid user ID.');
}

$stmt = $pdo->prepare("
    SELECT user_id, username, role, is_active
    FROM users
    WHERE user_id = ?
");

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit('User not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';

    $allowedRoles = ['admin', 'teacher', 'student'];

    if ($username === '') {
        $error = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Username must contain 3 to 50 characters.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = 'Invalid account role.';
    } elseif (
        $userId === (int)$_SESSION['user_id']
        && $role !== 'admin'
    ) {
        $error = 'You cannot change your own administrator role.';
    } else {

        $check = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE username = ?
            AND user_id != ?
            LIMIT 1
        ");

        $check->execute([$username, $userId]);

        if ($check->fetch()) {
            $error = 'This username is already in use.';
        } else {

            $update = $pdo->prepare("
                UPDATE users
                SET username = ?, role = ?
                WHERE user_id = ?
            ");

            $update->execute([$username, $role, $userId]);

            $user['username'] = $username;
            $user['role'] = $role;

            $success = 'User account updated successfully!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>Edit User Account</h2>
    <p class="text-muted">Update username and account role.</p>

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
                    <label class="form-label">User ID</label>
                    <input type="text"
                           class="form-control"
                           value="<?= (int)$user['user_id'] ?>"
                           disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text"
                           name="username"
                           class="form-control"
                           minlength="3"
                           maxlength="50"
                           value="<?= htmlspecialchars($user['username']) ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Account Role</label>

                    <select name="role" class="form-select" required>
                        <option value="admin"
                            <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                            Administrator
                        </option>

                        <option value="teacher"
                            <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>
                            Teacher
                        </option>

                        <option value="student"
                            <?= $user['role'] === 'student' ? 'selected' : '' ?>>
                            Student
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Update User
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
