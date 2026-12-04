<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();
$error = '';
$success = '';

// Process a new teacher-course assignment.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $error = 'Your session token expired. Refresh the page and try again.';
    } else {
        $teacherId = filter_var(
            $_POST['teacher_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $courseId = filter_var(
            $_POST['course_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $academicYear = trim((string)($_POST['academic_year'] ?? ''));

        $semester = filter_var(
            $_POST['semester'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$teacherId || !$courseId ||
            $academicYear === '' ||
            strlen($academicYear) > 20 ||
            !in_array($semester, [1, 2], true)
        ) {
            $error = 'Please enter valid assignment information.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO teacher_course_assignments
                    (teacher_id, course_id, academic_year, semester)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $teacherId,
                    $courseId,
                    $academicYear,
                    $semester
                ]);

                $success = 'Teacher assigned to course successfully.';

            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'This teacher is already assigned to this course for that academic year and semester, or the selected record does not exist.';
                } else {
                    $error = 'Unable to create the assignment. Please try again.';
                }
            }
        }
    }
}

// Get available teachers.
$teachers = $pdo->query("
    SELECT teacher_id, full_name
    FROM teachers
    ORDER BY full_name
")->fetchAll(PDO::FETCH_ASSOC);

// Get available courses.
$courses = $pdo->query("
    SELECT course_id, course_code, course_name
    FROM courses
    ORDER BY course_name
")->fetchAll(PDO::FETCH_ASSOC);

// Get existing assignments.
$assignments = $pdo->query("
    SELECT
        a.assignment_id,
        a.academic_year,
        a.semester,
        t.full_name,
        c.course_code,
        c.course_name
    FROM teacher_course_assignments a
    INNER JOIN teachers t
        ON a.teacher_id = t.teacher_id
    INNER JOIN courses c
        ON a.course_id = c.course_id
    ORDER BY a.assignment_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Teacher Assignments | Student Performance System</title>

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

    <h1 class="h3 mb-2">Teacher-Course Assignments</h1>

    <p class="text-secondary">
        Assign courses to teachers by academic year and semester.
    </p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <!-- Assignment Form -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body p-4">

            <h2 class="h5 mb-3">Assign a Course to a Teacher</h2>

            <?php if (!$teachers || !$courses): ?>

                <div class="alert alert-warning">
                    Please create at least one teacher and one course
                    before making an assignment.
                </div>

            <?php else: ?>

                <form method="post">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    >

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label" for="teacher_id">
                                Select Teacher
                            </label>

                            <select
                                class="form-select"
                                id="teacher_id"
                                name="teacher_id"
                                required
                            >
                                <option value="">Choose Teacher</option>

                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= (int)$teacher['teacher_id'] ?>">
                                        <?= e($teacher['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label" for="course_id">
                                Select Course
                            </label>

                            <select
                                class="form-select"
                                id="course_id"
                                name="course_id"
                                required
                            >
                                <option value="">Choose Course</option>

                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['course_id'] ?>">
                                        <?= e($course['course_code'] . ' - ' . $course['course_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label" for="academic_year">
                                Academic Year
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="academic_year"
                                name="academic_year"
                                maxlength="20"
                                placeholder="Example: 2026/2027"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label class="form-label" for="semester">
                                Semester
                            </label>

                            <select
                                class="form-select"
                                id="semester"
                                name="semester"
                                required
                            >
                                <option value="">Choose Semester</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                            </select>

                        </div>

                        <div class="col-12">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                Assign Course
                            </button>

                        </div>

                    </div>

                </form>

            <?php endif; ?>

        </div>
    </div>

    <!-- Assignment List -->
    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h2 class="h5 mb-3">Existing Assignments</h2>

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Teacher</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$assignments): ?>

                            <tr>
                                <td colspan="6" class="text-center text-secondary">
                                    No teacher-course assignments found.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($assignments as $assignment): ?>

                                <tr>
                                    <td>
                                        <?= (int)$assignment['assignment_id'] ?>
                                    </td>

                                    <td>
                                        <?= e($assignment['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment['course_code']) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment['course_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment['academic_year']) ?>
                                    </td>

                                    <td>
                                        <?= (int)$assignment['semester'] ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</main>

</body>
</html>
