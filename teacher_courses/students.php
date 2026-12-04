<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['teacher']);

$pdo = getPDO();

$userId = (int) $_SESSION['user_id'];

$sql = "
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        e.enrollment_id,
        e.academic_year,
        e.semester,
        s.student_id,
        s.full_name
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
    WHERE t.user_id = ?
    ORDER BY c.course_name, s.full_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Course Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">

    <h2 class="mb-3">My Course Students</h2>

    <a href="../dashboard.php" class="btn btn-secondary mb-3">
        Back to Dashboard
    </a>

    <?php if (empty($students)): ?>

        <div class="alert alert-info">
            No students are currently enrolled in your assigned courses.
        </div>

    <?php else: ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">

                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($students as $index => $student): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars((string)$student['student_id']) ?></td>
                                    <td><?= htmlspecialchars($student['full_name']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($student['course_code'] . ' - ' . $student['course_name']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($student['academic_year']) ?></td>
                                    <td><?= htmlspecialchars((string)$student['semester']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <p class="text-muted">
                    Total enrolled students: <?= count($students) ?>
                </p>

            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
