<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT t.teacher_id, t.user_id, t.full_name,
               t.email, t.department_id,
               d.department_name, u.username, u.is_active
        FROM teachers t
        INNER JOIN users u ON t.user_id = u.user_id
        LEFT JOIN departments d ON t.department_id = d.department_id';

if ($search !== '') {
    $sql .= ' WHERE t.full_name LIKE :search
              OR t.email LIKE :search
              OR u.username LIKE :search
              OR d.department_name LIKE :search';
}

$sql .= ' ORDER BY t.teacher_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

$teachers = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teacher Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Teacher Management</h2>
        <a href="add.php" class="btn btn-primary">+ Add Teacher</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Teacher added successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Teacher updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Teacher account deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search teacher, username or department"
                   value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <button class="btn btn-dark w-100">Search</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Account Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$teachers): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No teachers found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?= (int)$teacher['teacher_id'] ?></td>
                        <td><?= e($teacher['full_name']) ?></td>
                        <td><?= e($teacher['username']) ?></td>
                        <td><?= e($teacher['email'] ?? '') ?></td>
                        <td><?= e($teacher['department_name'] ?? 'Not assigned') ?></td>
                        <td>
                            <?php if ((int)$teacher['is_active'] === 1): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="edit.php?id=<?= (int)$teacher['teacher_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this teacher and their login account?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="teacher_id"
                                       value="<?= (int)$teacher['teacher_id'] ?>">

                                <button type="submit"
                                        class="btn btn-danger btn-sm">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>
</body>
</html>
