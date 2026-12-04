<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid course ID.');
}

$stmt = $pdo->prepare(
    'SELECT * FROM courses WHERE course_id = ?'
);
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}

$departments = $pdo->query(
    'SELECT department_id, department_name
     FROM departments ORDER BY department_name'
)->fetchAll();

$courseCode = $course['course_code'];
$courseName = $course['course_name'];
$creditHours = (string)$course['credit_hours'];
$departmentId = (string)$course['department_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $courseCode = trim($_POST['course_code'] ?? '');
        $courseName = trim($_POST['course_name'] ?? '');
        $creditHours = trim($_POST['credit_hours'] ?? '');
        $departmentId = trim($_POST['department_id'] ?? '');

        $hours = filter_var($creditHours, FILTER_VALIDATE_INT);
        $deptId = filter_var($departmentId, FILTER_VALIDATE_INT);

        if (
            $courseCode === '' || strlen($courseCode) > 20 ||
            $courseName === '' || strlen($courseName) > 100 ||
            $hours === false || $hours < 1 || $hours > 255 ||
            $deptId === false || $deptId < 1
        ) {
            $error = 'Please enter valid course information.';
        } else {
            try {
                $check = $pdo->prepare(
                    'SELECT COUNT(*) FROM departments WHERE department_id = ?'
                );
                $check->execute([$deptId]);

                if ((int)$check->fetchColumn() === 0) {
                    $error = 'Please select a valid department.';
                } else {
                    $update = $pdo->prepare(
                        'UPDATE courses
                         SET department_id = ?,
                             course_code = ?,
                             course_name = ?,
                             credit_hours = ?
                         WHERE course_id = ?'
                    );

                    $update->execute([
                        $deptId,
                        $courseCode,
                        $courseName,
                        $hours,
                        $id
                    ]);

                    header('Location: index.php?updated=1');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not update course. The course code may already exist.';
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
    <title>Edit Course</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:650px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Edit Course</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Course Code</label>
                    <input type="text" name="course_code"
                           class="form-control" maxlength="20"
                           value="<?= e($courseCode) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Course Name</label>
                    <input type="text" name="course_name"
                           class="form-control" maxlength="100"
                           value="<?= e($courseName) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Credit Hours</label>
                    <input type="number" name="credit_hours"
                           class="form-control" min="1" max="255"
                           value="<?= e($creditHours) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select" required>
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
