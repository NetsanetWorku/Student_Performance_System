<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid teacher ID.');
}

$stmt = $pdo->prepare(
    'SELECT * FROM teachers WHERE teacher_id = ?'
);
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    http_response_code(404);
    exit('Teacher not found.');
}

$departments = $pdo->query(
    'SELECT department_id, department_name
     FROM departments ORDER BY department_name'
)->fetchAll();

$fullName = $teacher['full_name'];
$email = $teacher['email'] ?? '';
$departmentId = (string)($teacher['department_id'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $departmentId = trim($_POST['department_id'] ?? '');

        $deptId = $departmentId === ''
            ? null
            : filter_var($departmentId, FILTER_VALIDATE_INT);

        if (
            $fullName === '' || strlen($fullName) > 100 ||
            ($email !== '' &&
                (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                 strlen($email) > 100)) ||
            ($departmentId !== '' &&
                ($deptId === false || $deptId < 1))
        ) {
            $error = 'Please enter valid teacher information.';
        } else {
            try {
                if ($deptId !== null) {
                    $check = $pdo->prepare(
                        'SELECT COUNT(*) FROM departments WHERE department_id = ?'
                    );
                    $check->execute([$deptId]);

                    if ((int)$check->fetchColumn() === 0) {
                        throw new RuntimeException('Please select a valid department.');
                    }
                }

                $update = $pdo->prepare(
                    'UPDATE teachers
                     SET full_name = ?, email = ?, department_id = ?
                     WHERE teacher_id = ?'
                );

                $update->execute([
                    $fullName,
                    $email !== '' ? $email : null,
                    $deptId,
                    $id
                ]);

                header('Location: index.php?updated=1');
                exit;

            } catch (Throwable $exception) {
                error_log($exception->getMessage());

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Could not update teacher information.';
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
    <title>Edit Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:650px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Edit Teacher</h2>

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

                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">Not assigned</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int)$department['department_id'] ?>"
                                <?= $departmentId === (string)$department['department_id'] ? 'selected' : '' ?>>
                                <?= e($department['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
