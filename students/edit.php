<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid student ID.');
}

$stmt = $pdo->prepare(
    'SELECT * FROM students WHERE student_id = ?'
);
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

$departments = $pdo->query(
    'SELECT department_id, department_name
     FROM departments ORDER BY department_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $studentNumber = trim($_POST['student_number'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $yearLevel = filter_var(
            $_POST['year_level'] ?? '',
            FILTER_VALIDATE_INT
        );
        $departmentId = ($_POST['department_id'] ?? '') !== ''
            ? filter_var($_POST['department_id'], FILTER_VALIDATE_INT)
            : null;

        if (
            $studentNumber === '' ||
            $fullName === '' ||
            strlen($studentNumber) > 30 ||
            strlen($fullName) > 100 ||
            ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) ||
            !in_array($gender, ['', 'Male', 'Female'], true) ||
            $yearLevel === false || $yearLevel < 1 ||
            $yearLevel > 255 ||
            ($departmentId !== null &&
                ($departmentId === false || $departmentId < 1))
        ) {
            $error = 'Please enter valid student information.';
        } else {
            try {
                $update = $pdo->prepare(
                    'UPDATE students
                     SET student_number = ?,
                         full_name = ?,
                         email = ?,
                         gender = ?,
                         year_level = ?,
                         department_id = ?
                     WHERE student_id = ?'
                );

                $update->execute([
                    $studentNumber,
                    $fullName,
                    $email ?: null,
                    $gender ?: null,
                    $yearLevel,
                    $departmentId,
                    $id
                ]);

                header('Location: view.php?id=' . $id . '&updated=1');
                exit;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not update student. Check whether the student ID is already in use.';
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
    <title>Edit Student</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
        <div class="card-body p-4">
            <h2 class="mb-4">Edit Student</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Student ID</label>
                    <input name="student_number" class="form-control"
                           maxlength="30" required
                           value="<?= e($student['student_number']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input name="full_name" class="form-control"
                           maxlength="100" required
                           value="<?= e($student['full_name']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($student['email']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">Select gender</option>
                        <option value="Male" <?= $student['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $student['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Year Level</label>
                    <input type="number" name="year_level"
                           class="form-control" min="1" max="255" required
                           value="<?= (int)$student['year_level'] ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">Not assigned</option>
                        <?php foreach ($departments as $department): ?>
                            <option
                                value="<?= (int)$department['department_id'] ?>"
                                <?= (int)$student['department_id'] === (int)$department['department_id'] ? 'selected' : '' ?>>
                                <?= e($department['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
