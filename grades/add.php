<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$enrollmentId = '';
$assignment = '0';
$quiz = '0';
$midterm = '0';
$final = '';

$enrollments = $pdo->query(
    'SELECT e.enrollment_id, e.academic_year, e.semester,
            s.student_number, s.full_name,
            c.course_code, c.course_name
     FROM enrollments e
     INNER JOIN students s ON e.student_id = s.student_id
     INNER JOIN courses c ON e.course_id = c.course_id
     LEFT JOIN grades g ON e.enrollment_id = g.enrollment_id
     WHERE g.grade_id IS NULL
     ORDER BY s.full_name, c.course_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $enrollmentId = trim($_POST['enrollment_id'] ?? '');
        $assignment = trim($_POST['assignment_score'] ?? '');
        $quiz = trim($_POST['quiz_score'] ?? '');
        $midterm = trim($_POST['midterm_score'] ?? '');
        $final = trim($_POST['final_score'] ?? '');

        $eid = filter_var($enrollmentId, FILTER_VALIDATE_INT);

        $scores = [
            'Assignment' => $assignment,
            'Quiz' => $quiz,
            'Midterm' => $midterm
        ];

        if ($final !== '') {
            $scores['Final examination'] = $final;
        }

        $valid = $eid !== false && $eid > 0;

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
            $error = 'Select a valid enrollment. All entered marks must be between 0 and 100.';
        } else {
            try {
                $check = $pdo->prepare(
                    'SELECT COUNT(*) FROM enrollments WHERE enrollment_id = ?'
                );
                $check->execute([$eid]);

                if ((int)$check->fetchColumn() === 0) {
                    throw new RuntimeException('Selected enrollment does not exist.');
                }

                $insert = $pdo->prepare(
                    'INSERT INTO grades
                     (enrollment_id, assignment_score, quiz_score,
                      midterm_score, final_score)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $insert->execute([
                    $eid,
                    $assignment,
                    $quiz,
                    $midterm,
                    $final === '' ? null : $final
                ]);

                header('Location: index.php?added=1');
                exit;

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'Could not save grades. This enrollment may already have a grade record.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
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
    <title>Add Grades</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:750px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Record Student Grades</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!$enrollments): ?>
                <div class="alert alert-warning">
                    No available enrollments found. Create a student-course enrollment first, or check whether grades have already been recorded for all enrollments.
                </div>
            <?php else: ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Student and Course Enrollment</label>
                    <select name="enrollment_id" class="form-select" required>
                        <option value="">Select Enrollment</option>

                        <?php foreach ($enrollments as $item): ?>
                            <option value="<?= (int)$item['enrollment_id'] ?>"
                                <?= $enrollmentId === (string)$item['enrollment_id'] ? 'selected' : '' ?>>
                                <?= e($item['student_number']) ?> -
                                <?= e($item['full_name']) ?> |
                                <?= e($item['course_code']) ?> -
                                <?= e($item['course_name']) ?> |
                                <?= e($item['academic_year']) ?> |
                                Semester <?= (int)$item['semester'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="alert alert-info">
                    Enter each component as a mark out of 100.
                    Leave the final examination blank if it has not yet been taken.
                </div>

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
                        Optional until the final examination is completed.
                    </small>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Grades
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
