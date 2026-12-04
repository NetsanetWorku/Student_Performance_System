<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT g.grade_id, g.enrollment_id,
               g.assignment_score, g.quiz_score,
               g.midterm_score, g.final_score,
               s.student_number, s.full_name,
               c.course_code, c.course_name,
               e.academic_year, e.semester
        FROM grades g
        INNER JOIN enrollments e ON g.enrollment_id = e.enrollment_id
        INNER JOIN students s ON e.student_id = s.student_id
        INNER JOIN courses c ON e.course_id = c.course_id';

if ($search !== '') {
    $sql .= ' WHERE s.full_name LIKE :name
              OR s.student_number LIKE :number
              OR c.course_name LIKE :course
              OR c.course_code LIKE :code
              OR e.academic_year LIKE :year';
}

$sql .= ' ORDER BY g.grade_id DESC';

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $term = "%$search%";
    $stmt->execute([
        'name' => $term,
        'number' => $term,
        'course' => $term,
        'code' => $term,
        'year' => $term
    ]);
} else {
    $stmt->execute();
}

$grades = $stmt->fetchAll();

// Recommended weights. Each component is marked out of 100.
$assignmentWeight = 0.10;
$quizWeight = 0.10;
$midtermWeight = 0.30;
$finalWeight = 0.50;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Grades Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Grades Management</h2>
        <a href="add.php" class="btn btn-primary">+ Add Grades</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Grades recorded successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Grades updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Grade record deleted successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= e($_GET['error']) ?></div>
    <?php endif; ?>

    <div class="alert alert-info">
        <strong>Grading weights:</strong>
        Assignment 10% | Quiz 10% | Midterm 30% | Final 50%
    </div>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="search" name="search"
                   class="form-control"
                   placeholder="Search student, course or academic year"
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
                        <th>Student</th>
                        <th>Course</th>
                        <th>Assignment</th>
                        <th>Quiz</th>
                        <th>Midterm</th>
                        <th>Final</th>
                        <th>Total / 100</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (!$grades): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            No grade records found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($grades as $grade): ?>
                    <?php
                    $coursework =
                        ((float)$grade['assignment_score'] * $assignmentWeight) +
                        ((float)$grade['quiz_score'] * $quizWeight) +
                        ((float)$grade['midterm_score'] * $midtermWeight);

                    $hasFinal = $grade['final_score'] !== null;

                    $total = $hasFinal
                        ? $coursework + ((float)$grade['final_score'] * $finalWeight)
                        : null;
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($grade['full_name']) ?></strong><br>
                            <small><?= e($grade['student_number']) ?></small>
                        </td>

                        <td>
                            <?= e($grade['course_code']) ?><br>
                            <small><?= e($grade['course_name']) ?></small>
                        </td>

                        <td><?= number_format((float)$grade['assignment_score'], 2) ?></td>
                        <td><?= number_format((float)$grade['quiz_score'], 2) ?></td>
                        <td><?= number_format((float)$grade['midterm_score'], 2) ?></td>

                        <td>
                            <?= $hasFinal
                                ? number_format((float)$grade['final_score'], 2)
                                : '<span class="badge bg-warning text-dark">Pending</span>' ?>
                        </td>

                        <td>
                            <?php if ($hasFinal): ?>
                                <strong><?= number_format($total, 2) ?></strong>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">
                                    Pending
                                </span>
                                <br>
                                <small>
                                    Coursework:
                                    <?= number_format($coursework, 2) ?>/50
                                </small>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a href="edit.php?id=<?= (int)$grade['grade_id'] ?>"
                               class="btn btn-warning btn-sm">Edit</a>

                            <form method="post" action="delete.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this grade record?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="grade_id"
                                       value="<?= (int)$grade['grade_id'] ?>">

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
