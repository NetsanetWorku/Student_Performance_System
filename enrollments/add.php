<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$error = '';
$studentId = '';
$courseId = '';
$academicYear = '';
$semester = '1';

$students = $pdo->query(
    'SELECT student_id, student_number, full_name
     FROM students ORDER BY full_name'
)->fetchAll();

$courses = $pdo->query(
    'SELECT course_id, course_code, course_name
     FROM courses ORDER BY course_name'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } else {
        $studentId = trim($_POST['student_id'] ?? '');
        $courseId = trim($_POST['course_id'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '');
        $semester = trim($_POST['semester'] ?? '');

        $sid = filter_var($studentId, FILTER_VALIDATE_INT);
        $cid = filter_var($courseId, FILTER_VALIDATE_INT);
        $sem = filter_var($semester, FILTER_VALIDATE_INT);

        if (
            $sid === false || $sid < 1 ||
            $cid === false || $cid < 1 ||
            $academicYear === '' || strlen($academicYear) > 20 ||
            !preg_match('/^\d{4}\/\d{4}$/', $academicYear) ||
            $sem === false || !in_array($sem, [1, 2], true)
        ) {
            $error = 'Enter valid student, course, academic year (example: 2026/2027), and semester.';
        } else {
            try {
                $pdo->beginTransaction();

                $checkStudent = $pdo->prepare(
                    'SELECT COUNT(*) FROM students WHERE student_id = ?'
                );
                $checkStudent->execute([$sid]);

                $checkCourse = $pdo->prepare(
                    'SELECT COUNT(*) FROM courses WHERE course_id = ?'
                );
                $checkCourse->execute([$cid]);

                if ((int)$checkStudent->fetchColumn() === 0 ||
                    (int)$checkCourse->fetchColumn() === 0) {
                    throw new RuntimeException('Please select an existing student and course.');
                }

                $duplicate = $pdo->prepare(
                    'SELECT COUNT(*) FROM enrollments
                     WHERE student_id = ?
                       AND course_id = ?
                       AND academic_year = ?
                       AND semester = ?'
                );
                $duplicate->execute([$sid, $cid, $academicYear, $sem]);

                if ((int)$duplicate->fetchColumn() > 0) {
                    throw new RuntimeException(
                        'This student is already enrolled in this course for that academic year and semester.'
                    );
                }

                $insert = $pdo->prepare(
                    'INSERT INTO enrollments
                     (student_id, course_id, academic_year, semester)
                     VALUES (?, ?, ?, ?)'
                );

                $insert->execute([$sid, $cid, $academicYear, $sem]);

                $pdo->commit();

                header('Location: index.php?added=1');
                exit;

            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($exception->getMessage());

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Could not create enrollment. Please check the selected records.';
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
    <title>Enroll Student</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width:700px;">
        <div class="card-body p-4">

            <h2 class="mb-4">Enroll Student in Course</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!$students || !$courses): ?>
                <div class="alert alert-warning">
                    You need at least one registered student and one course before creating an enrollment.
                </div>
            <?php else: ?>

            <form method="post">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">Choose Student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= (int)$student['student_id'] ?>"
                                <?= (string)$studentId === (string)$student['student_id'] ? 'selected' : '' ?>>
                                <?= e($student['student_number']) ?> -
                                <?= e($student['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Course</label>
                    <select name="course_id" class="form-select" required>
                        <option value="">Choose Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int)$course['course_id'] ?>"
                                <?= (string)$courseId === (string)$course['course_id'] ? 'selected' : '' ?>>
                                <?= e($course['course_code']) ?> -
                                <?= e($course['course_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year"
                           class="form-control"
                           placeholder="Example: 2026/2027"
                           maxlength="20"
                           value="<?= e($academicYear) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Semester</label>
                    <select name="semester" class="form-select" required>
                        <option value="1" <?= $semester === '1' ? 'selected' : '' ?>>
                            Semester 1
                        </option>
                        <option value="2" <?= $semester === '2' ? 'selected' : '' ?>>
                            Semester 2
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Enrollment
                </button>

                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
