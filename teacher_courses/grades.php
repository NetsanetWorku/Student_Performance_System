<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['teacher']);

$pdo = getPDO();

$userId = (int) $_SESSION['user_id'];

$sql = "
    SELECT
        s.student_id,
        s.full_name,
        c.course_code,
        c.course_name,
        e.academic_year,
        e.semester,
        g.assignment_score,
        g.quiz_score,
        g.midterm_score,
        g.final_score
    FROM teachers t
    INNER JOIN teacher_course_assignments tca
        ON t.teacher_id = tca.teacher_id
    INNER JOIN courses c
        ON c.course_id = tca.course_id
    INNER JOIN enrollments e
        ON e.course_id = c.course_id
        AND e.academic_year = tca.academic_year
        AND e.semester = tca.semester
    INNER JOIN students s
        ON s.student_id = e.student_id
    LEFT JOIN grades g
        ON g.enrollment_id = e.enrollment_id
    WHERE t.user_id = ?
    ORDER BY c.course_name, s.full_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Grades</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

    <h2 class="mb-3">Student Academic Grades</h2>

    <a href="../dashboard.php" class="btn btn-secondary mb-3">
        Back to Dashboard
    </a>

    <?php if (empty($records)): ?>

        <div class="alert alert-info">
            No student grade records found in your assigned courses.
        </div>

    <?php else: ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Assignment</th>
                                <th>Quiz</th>
                                <th>Midterm</th>
                                <th>Final</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($records as $index => $record): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($record['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $record['course_code'] . ' - ' .
                                        $record['course_name']
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($record['academic_year']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string)$record['semester']) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$record['assignment_score'], 2) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$record['quiz_score'], 2) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$record['midterm_score'], 2) ?>
                                </td>

                                <td>
                                    <?= $record['final_score'] !== null
                                        ? number_format((float)$record['final_score'], 2)
                                        : 'Not entered' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <p class="text-muted">
                    Total student records: <?= count($records) ?>
                </p>

            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
