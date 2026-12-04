<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT department_id, department_name, description, created_at
        FROM departments';

if ($search !== '') {
    $sql .= ' WHERE department_name LIKE :search';
}

$sql .= ' ORDER BY department_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}

$departments = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Department Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Department Management</h2>
        <a href="add.php" class="btn btn-primary">+ Add Department</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Department added successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Department updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Department deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= e($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search department name"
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
                        <th>Department Name</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$departments): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4">
                            No departments found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($departments as $department): ?>
                    <tr>
                        <td><?= (int)$department['department_id'] ?></td>
                        <td><?= e($department['department_name']) ?></td>
                        <td><?= e($department['description']) ?></td>
                        <td><?= e($department['created_at']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int)$department['department_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this department?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="department_id"
                                       value="<?= (int)$department['department_id'] ?>">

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
