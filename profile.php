<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = getPDO();

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT user_id, username, role, is_active, created_at
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit('User account not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My User Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2>My User Profile</h2>
    <p class="text-muted">View your account information.</p>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <div class="text-center mb-4">
                <div class="rounded-circle bg-primary text-white
                            d-inline-flex align-items-center justify-content-center"
                     style="width:90px;height:90px;font-size:35px;">
                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                </div>

                <h4 class="mt-3">
                    <?= htmlspecialchars($user['username']) ?>
                </h4>

                <span class="badge bg-primary">
                    <?= htmlspecialchars(ucfirst($user['role'])) ?>
                </span>
            </div>

            <table class="table table-bordered">

                <tr>
                    <th>User ID</th>
                    <td><?= (int)$user['user_id'] ?></td>
                </tr>

                <tr>
                    <th>Username</th>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                </tr>

                <tr>
                    <th>Account Role</th>
                    <td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
                </tr>

                <tr>
                    <th>Account Status</th>
                    <td>
                        <?php if ((int)$user['is_active'] === 1): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <th>Account Created</th>
                    <td><?= htmlspecialchars($user['created_at']) ?></td>
                </tr>

            </table>

            <a href="edit_profile.php" class="btn btn-primary">
                Edit Profile
            </a>

            <a href="change_password.php" class="btn btn-warning">
                Change Password
            </a>

            <a href="dashboard.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </div>
    </div>

</div>

</body>
</html>
