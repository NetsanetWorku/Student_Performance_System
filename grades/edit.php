<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid grade ID.');
}

$stmt = $pdo->prepare(
    'SELECT g.*, s.student_number, s.full_name,
            c.course_code, c.course_name,
            e.academic_year, e.semester
     FROM grades g
     INNER JOIN enrollments e ON g.enrollment_id = e.enrollment_id
     INNER JOIN students s ON e.student_id = s.student_id
     INNER JOIN courses c ON e.course_id = c.course_id
     WHERE g.grade_id = ?'
);
$stmt->execute([$id]);
$grade = $stmt->fetch();

if (!$grade) {
    http_response_code(404);
    exit('Grade record not found.');
}

$assignment = (string)$grade['assignment_score'];
$quiz = (string)$grade['quiz_score'];
$midterm = (string)$grade['midterm_score'];
$final = $grade['final_score'] === null
    ? ''
    : (string)$grade['final_score'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $assignment = trim($_POST['assignment_score'] ?? '');
        $quiz = trim($_POST['quiz_score'] ?? '');
        $midterm = trim($_POST['midterm_score'] ?? '');
        $final = trim($_POST['final_score'] ?? '');

        $scores = [
            'Assignment' => $assignment,
            'Quiz' => $quiz,
            'Midterm' => $midterm
        ];

        if ($final !== '') {
            $scores['Final examination'] = $final;
        }

        $valid = true;

        foreach ($scores as $label => $score) {
            if (!is_numeric($score) ||
                !is_finite((float)$score) ||
                (float)$score < 0 ||
                (float)$score > 100) {
                $valid = false;
                break;
            }
        }

        if (!$valid) {
            $error = 'All entered marks must be between 0 and 100.';
        } else {
            try {
                $update = $pdo->prepare(
                    'UPDATE grades
                     SET assignment_score = ?,
                         quiz_score = ?,
                         midterm_score = ?,
                         final_score = ?
                     WHERE grade_id = ?'
                );

                $update->execute([
                    $assignment,
                    $quiz,
                    $midterm,
                    $final === '' ? null : $final,
                    $id
                ]);

                header('Location: index.php?updated=1');
                exit;

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not update the grade record.';
            }
        }
    }
}

$coursework =
    ((float)$assignment * 0.10) +
    ((float)$quiz * 0.10) +
    ((float)$midterm * 0.30);

$preview = $final === ''
    ? null
    : $coursework + ((float)$final * 0.50);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Grades</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:750px;">
        <div class="card-body p-4">

            <h2 class="mb-3">Edit Student Grades</h2>

            <div class="alert alert-secondary">
                <strong>Student:</strong>
                <?= e($grade['full_name']) ?>
                (<?= e($grade['student_number']) ?>)
                <br>

                <strong>Course:</strong>
                <?= e($grade['course_code']) ?> -
                <?= e($grade['course_name']) ?>
                <br>

                <strong>Academic year:</strong>
                <?= e($grade['academic_year']) ?>
                |
                <strong>Semester:</strong>
                <?= (int)$grade['semester'] ?>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Assignment Score (10%)</label>
                    <input type="number" name="assignment_score"
                           class="form-control" min="0" max="100"
                           step="0.01" value="<?= e($assignment) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Quiz Score (10%)</label>
                    <input type="number" name="quiz_score"
                           class="form-control" min="0" max="100"
                           step="0.01" value="<?= e($quiz) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Midterm Score (30%)</label>
                    <input type="number" name="midterm_score"
                           class="form-control" min="0" max="100"
                           step="0.01" value="<?= e($midterm) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Final Examination Score (50%)</label>
                    <input type="number" name="final_score"
                           class="form-control" min="0" max="100"
                           step="0.01" value="<?= e($final) ?>">
                    <small class="text-muted">
                        Leave blank if the final examination has not yet been completed.
                    </small>
                </div>

                <div class="alert alert-info">
                    <strong>Current coursework contribution:</strong>
                    <?= number_format($coursework, 2) ?> / 50
                    <br>

                    <strong>Calculated total:</strong>
                    <?php if ($preview === null): ?>
                        Final examination pending
                    <?php else: ?>
                        <?= number_format($preview, 2) ?> / 100
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    Update Grades
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

        </div>
    </div>
</div>

</body>
</html>
