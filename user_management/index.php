<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$stmt = $pdo->query("
    SELECT user_id, username, role, is_active, created_at
    FROM users
    ORDER BY user_id DESC
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>User Management</h2>
            <p class="text-muted">Manage system administrator, teacher and student accounts.</p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add New User
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="6" class="text-center">
                                No users found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $user): ?>

                            <tr>
                                <td><?= (int)$user['user_id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($user['username']) ?>
                                </td>

                                <td>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ((int)$user['is_active'] === 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string)$user['created_at']) ?>
                                </td>

                                <td>
                                    <a href="edit.php?id=<?= (int)$user['user_id'] ?>"
                                       class="btn btn-sm btn-primary">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="toggle_status.php"
                                          class="d-inline">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?= (int)$user['user_id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-warning"
                                                onclick="return confirm('Change this account status?')">
                                            <?= (int)$user['is_active'] === 1
                                                ? 'Deactivate'
                                                : 'Activate' ?>
                                        </button>
                                    </form>

                                    <?php if ((int)$user['user_id'] !== (int)$_SESSION['user_id']): ?>

                                        <form method="POST"
                                              action="delete.php"
                                              class="d-inline">

                                            <input type="hidden"
                                                   name="user_id"
                                                   value="<?= (int)$user['user_id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this user?')">
                                                Delete
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="../dashboard.php" class="btn btn-secondary mt-3">
                Back to Dashboard
            </a>

        </div>
    </div>

</div>

</body>
</html>
