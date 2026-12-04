<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$students = $pdo->query("
    SELECT student_id, full_name
    FROM students
    ORDER BY full_name
")->fetchAll(PDO::FETCH_ASSOC);

$studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
$report = null;

if ($studentId) {
    $stmt = $pdo->prepare("
        SELECT
            s.student_id,
            s.full_name,
            e.enrollment_id,
            e.academic_year,
            e.semester,
            c.course_name,
            g.assignment_score,
            g.quiz_score,
            g.midterm_score,
            g.final_score,
            a.attendance_percentage
        FROM students s
        INNER JOIN enrollments e
            ON s.student_id = e.student_id
        INNER JOIN courses c
            ON e.course_id = c.course_id
        LEFT JOIN grades g
            ON e.enrollment_id = g.enrollment_id
        LEFT JOIN attendance a
            ON e.enrollment_id = a.enrollment_id
        WHERE s.student_id = ?
        ORDER BY e.academic_year DESC
    ");

    $stmt->execute([$studentId]);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Academic Report</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-5">

    <h2>Student Academic Report</h2>
    <p>Select a student to view academic information.</p>

    <form method="GET" class="mb-4">
        <div class="row">
            <div class="col-md-6">
                <select name="student_id" class="form-select" required>
                    <option value="">Select Student</option>

                    <?php foreach ($students as $student): ?>
                        <option value="<?= (int)$student['student_id'] ?>"
                            <?= ($studentId == $student['student_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($student['full_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary">
                    Generate Report
                </button>
            </div>
        </div>
    </form>

    <?php if ($report !== null): ?>

        <?php if (count($report) > 0): ?>

            <h4>Student: <?= htmlspecialchars($report[0]['full_name']) ?></h4>

            <div class="table-responsive">
                <table class="table table-bordered table-striped mt-3">
                    <thead class="table-dark">
                        <tr>
                            <th>Course</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Assignment</th>
                            <th>Quiz</th>
                            <th>Midterm</th>
                            <th>Final</th>
                            <th>Attendance %</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['course_name']) ?></td>
                                <td><?= htmlspecialchars($row['academic_year']) ?></td>
                                <td><?= htmlspecialchars($row['semester']) ?></td>
                                <td><?= htmlspecialchars($row['assignment_score'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($row['quiz_score'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($row['midterm_score'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($row['final_score'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($row['attendance_percentage'] ?? 'N/A') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <button onclick="window.print()" class="btn btn-success">
                Print Report
            </button>

        <?php else: ?>
            <div class="alert alert-info">
                No enrollment records found for this student.
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-3">
        Back to Reports
    </a>

</div>

</body>
</html>
