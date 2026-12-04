<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = getPDO();
$userId = (int)$_SESSION['user_id'];

$success = '';
$error = '';

$stmt = $pdo->prepare("
    SELECT username
    FROM users
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit('User account not found.');
}

$currentUsername = $user['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $newUsername = trim($_POST['username'] ?? '');

    if ($newUsername === '') {
        $error = 'Username is required.';
    } elseif (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
        $error = 'Username must contain between 3 and 50 characters.';
    } else {

        $check = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE username = ?
              AND user_id != ?
            LIMIT 1
        ");

        $check->execute([$newUsername, $userId]);

        if ($check->fetch()) {
            $error = 'This username is already taken.';
        } else {

            $update = $pdo->prepare("
                UPDATE users
                SET username = ?
                WHERE user_id = ?
            ");

            $update->execute([$newUsername, $userId]);

            $_SESSION['username'] = $newUsername;

            $currentUsername = $newUsername;
            $success = 'Your username was updated successfully!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>Edit Profile</h2>
    <p class="text-muted">Update your account username.</p>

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
                           maxlength="50"
                           minlength="3"
                           value="<?= htmlspecialchars($currentUsername) ?>"
                           required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Update Profile
                </button>

                <a href="profile.php" class="btn btn-secondary">
                    Back to Profile
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
