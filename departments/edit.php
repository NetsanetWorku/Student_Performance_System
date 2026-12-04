<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid department ID.');
}

$stmt = $pdo->prepare(
    'SELECT * FROM departments WHERE department_id = ?'
);
$stmt->execute([$id]);
$department = $stmt->fetch();

if (!$department) {
    http_response_code(404);
    exit('Department not found.');
}

$name = $department['department_name'];
$description = $department['description'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $name = trim($_POST['department_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || strlen($name) > 100) {
            $error = 'Department name is required and must not exceed 100 characters.';
        } else {
            try {
                $update = $pdo->prepare(
                    'UPDATE departments
                     SET department_name = ?, description = ?
                     WHERE department_id = ?'
                );

                $update->execute([
                    $name,
                    $description !== '' ? $description : null,
                    $id
                ]);

                header('Location: index.php?updated=1');
                exit;

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not update department. The name may already exist.';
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
    <title>Edit Department</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:650px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Edit Department</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Department Name</label>
                    <input type="text" name="department_name"
                           class="form-control" maxlength="100"
                           value="<?= e($name) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description"
                              class="form-control" rows="4"><?= e($description) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

        </div>
    </div>
</div>

</body>
</html>
