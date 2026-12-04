<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['teacher']);

$pdo = getPDO();
$userId = (int)$_SESSION['user_id'];

// Find the teacher linked to the logged-in account.
$stmt = $pdo->prepare("
    SELECT teacher_id, full_name
    FROM teachers
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

$courses = [];

if ($teacher) {
    $stmt = $pdo->prepare("
        SELECT
            a.assignment_id,
            a.academic_year,
            a.semester,
            c.course_id,
            c.course_code,
            c.course_name,
            c.credit_hours
        FROM teacher_course_assignments a
        INNER JOIN courses c
            ON a.course_id = c.course_id
        WHERE a.teacher_id = ?
        ORDER BY a.academic_year DESC, a.semester, c.course_name
    ");

    $stmt->execute([(int)$teacher['teacher_id']]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Assigned Courses | Student Performance System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand" href="../dashboard.php">
            Student Performance System
        </a>

        <a href="../dashboard.php" class="btn btn-outline-light btn-sm">
            Dashboard
        </a>
    </div>
</nav>

<main class="container py-4">

    <h1 class="h3 mb-2">My Assigned Courses</h1>

    <?php if (!$teacher): ?>

        <div class="alert alert-warning">
            No teacher profile is linked to your user account.
            Please contact the administrator.
        </div>

    <?php else: ?>

        <p class="text-secondary">
            Teacher: <?= e($teacher['full_name']) ?>
        </p>

        <?php if (!$courses): ?>

            <div class="alert alert-info">
                No courses have been assigned to you yet.
            </div>

        <?php else: ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">

                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credit Hours</th>
                                    <th>Academic Year</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td>
                                            <?= (int)$course['assignment_id'] ?>
                                        </td>

                                        <td>
                                            <?= e($course['course_code']) ?>
                                        </td>

                                        <td>
                                            <?= e($course['course_name']) ?>
                                        </td>

                                        <td>
                                            <?= (int)$course['credit_hours'] ?>
                                        </td>

                                        <td>
                                            <?= e($course['academic_year']) ?>
                                        </td>

                                        <td>
                                            <?= (int)$course['semester'] ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                </div>
            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>
</body>
</html>
