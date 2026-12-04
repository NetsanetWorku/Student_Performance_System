<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$courses = $pdo->query("
    SELECT course_id, course_name, course_code
    FROM courses
    ORDER BY course_name
")->fetchAll(PDO::FETCH_ASSOC);

$courseId = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
$report = null;

if ($courseId) {
    $stmt = $pdo->prepare("
        SELECT
            c.course_name,
            c.course_code,
            s.student_id,
            s.full_name,
            e.academic_year,
            e.semester,
            g.assignment_score,
            g.quiz_score,
            g.midterm_score,
            g.final_score,
            a.attendance_percentage
        FROM courses c
        INNER JOIN enrollments e
            ON c.course_id = e.course_id
        INNER JOIN students s
            ON e.student_id = s.student_id
        LEFT JOIN grades g
            ON e.enrollment_id = g.enrollment_id
        LEFT JOIN attendance a
            ON e.enrollment_id = a.enrollment_id
        WHERE c.course_id = ?
        ORDER BY s.full_name
    ");

    $stmt->execute([$courseId]);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Course Academic Report</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-5">

    <h2>Course Academic Report</h2>
    <p>Select a course to view enrolled students and their academic results.</p>

    <form method="GET" class="mb-4">
        <div class="row">
            <div class="col-md-6">
                <select name="course_id" class="form-select" required>
                    <option value="">Select Course</option>

                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['course_id'] ?>"
                            <?= ($courseId == $course['course_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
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

            <h4>
                Course: <?= htmlspecialchars($report[0]['course_name']) ?>
            </h4>

            <div class="table-responsive">
                <table class="table table-bordered table-striped mt-3">
                    <thead class="table-dark">
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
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
                                <td><?= (int)$row['student_id'] ?></td>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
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
                No students are enrolled in this course yet.
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-3">
        Back to Reports
    </a>

</div>

</body>
</html>
