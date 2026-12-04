<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$role = (string)($_SESSION['role'] ?? '');
$username = (string)($_SESSION['username'] ?? 'User');

$counts = [
    'students' => 0,
    'teachers' => 0,
    'courses' => 0,
    'departments' => 0,
    'enrollments' => 0,
    'predictions' => 0,
    'recommendations' => 0,
    'attendance' => 0.0
];

// Load statistics only for administrators.
if ($role === 'admin') {
    $pdo = getPDO();

    $counts['students'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM students'
    )->fetchColumn();

    $counts['teachers'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM teachers'
    )->fetchColumn();

    $counts['courses'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM courses'
    )->fetchColumn();

    $counts['departments'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM departments'
    )->fetchColumn();

    $counts['enrollments'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM enrollments'
    )->fetchColumn();

    $counts['predictions'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM predictions'
    )->fetchColumn();

    $counts['recommendations'] = (int)$pdo->query(
        'SELECT COUNT(*) FROM recommendations'
    )->fetchColumn();

    $counts['attendance'] = (float)$pdo->query(
        'SELECT COALESCE(AVG(attendance_percentage), 0)
         FROM attendance'
    )->fetchColumn();
}

// Role-specific welcome messages.
$welcomeMessages = [
    'admin' => 'Manage the academic system, users, records, and reports.',
    'teacher' => 'Welcome to your teaching dashboard.',
    'student' => 'Welcome to your student dashboard.'
];

$welcomeMessage = $welcomeMessages[$role]
    ?? 'Welcome to the Student Performance System.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b83">

    <link rel="manifest" href="manifest.json">

    <title><?= e(ucfirst($role)) ?> Dashboard | Student Performance System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link href="assets/css/style.css" rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">

        <a class="navbar-brand fw-semibold" href="dashboard.php">
            Student Performance System
        </a>

        <div class="d-flex align-items-center gap-3 text-white">

            <span class="small d-none d-sm-inline">
                <?= e($username) ?> · <?= e(ucfirst($role)) ?>
            </span>

            <form method="post" action="logout.php" class="m-0">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrf_token()) ?>"
                >

                <button class="btn btn-outline-light btn-sm" type="submit">
                    Log out
                </button>
            </form>

        </div>
    </div>
</nav>

<main class="container py-4 py-md-5">

    <!-- Dashboard heading -->
    <div class="mb-4">

        <p class="text-primary fw-semibold text-uppercase small mb-1">
            Overview
        </p>

        <h1 class="h2 mb-1">
            <?= e(ucfirst($role)) ?> Dashboard
        </h1>

        <p class="text-secondary mb-0">
            Welcome, <?= e($username) ?>.
        </p>

        <p class="text-secondary mt-2">
            <?= e($welcomeMessage) ?>
        </p>

    </div>

    <!-- ADMIN DASHBOARD -->
    <?php if ($role === 'admin'): ?>

        <h2 class="h5 mb-3">System Management</h2>

        <div class="d-flex flex-wrap gap-2 mb-4">

            <a href="students/index.php" class="btn btn-primary">
                Manage Students
            </a>

            <a href="departments/index.php" class="btn btn-success">
                Manage Departments
            </a>

            <a href="courses/index.php" class="btn btn-info">
                Manage Courses
            </a>

            <a href="teachers/index.php" class="btn btn-dark">
                Manage Teachers
            </a>

            <a href="enrollments/index.php" class="btn btn-primary">
                Manage Enrollments
            </a>

            <a href="grades/index.php" class="btn btn-primary">
                Manage Grades
            </a>

            <a href="attendance/index.php" class="btn btn-primary">
                Manage Attendance
            </a>

            <a href="predictions/index.php" class="btn btn-primary">
                Manage Predictions
            </a>

            <a href="reports/index.php" class="btn btn-primary">
                Reports Management
            </a>

            <a href="analytics/index.php" class="btn btn-dark">
                Performance Analytics
            </a>

            <a href="risk_monitoring/index.php" class="btn btn-warning">
                Student Risk Monitoring
            </a>

            <a href="notifications/index.php" class="btn btn-info">
                Notifications
            </a>

            <a href="user_management/index.php" class="btn btn-danger">
                User Management
            </a>

            <a href="grading_settings/index.php" class="btn btn-secondary">
                Department Grading Settings
            </a>

            <a href="teacher_dashboard/index.php" class="btn btn-primary">
                Academic Performance Dashboard
            </a>

        </div>

        <!-- ADMIN STATISTICS -->
        <h2 class="h5 mb-3">System Statistics</h2>

        <div class="row g-3">

            <?php
            $statistics = [
                'Students' => $counts['students'],
                'Teachers' => $counts['teachers'],
                'Courses' => $counts['courses'],
                'Departments' => $counts['departments'],
                'Enrollments' => $counts['enrollments'],
                'Predictions' => $counts['predictions'],
                'Recommendations' => $counts['recommendations']
            ];
            ?>

            <?php foreach ($statistics as $label => $value): ?>

                <div class="col-6 col-lg-3">
                    <div class="card metric-card h-100 border-0 shadow-sm">
                        <div class="card-body">

                            <div class="text-secondary small">
                                <?= e($label) ?>
                            </div>

                            <div class="display-6 fw-semibold">
                                <?= (int)$value ?>
                            </div>

                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

            <div class="col-6 col-lg-3">
                <div class="card metric-card h-100 border-0 shadow-sm">
                    <div class="card-body">

                        <div class="text-secondary small">
                            Average Attendance
                        </div>

                        <div class="display-6 fw-semibold">
                            <?= number_format($counts['attendance'], 1) ?>%
                        </div>

                    </div>
                </div>
            </div>

        </div>

    <!-- TEACHER DASHBOARD -->
    <?php elseif ($role === 'teacher'): ?>

        <h2 class="h5 mb-3">Teacher Services</h2>

        <div class="d-flex flex-wrap gap-2 mb-4">

            <a href="teacher_courses/index.php" class="btn btn-primary">
                My Assigned Courses
            </a>

            <a href="notifications/index.php" class="btn btn-info">
                Notifications
            </a>

            <a href="teacher_dashboard/index.php" class="btn btn-success">
                Academic Performance Dashboard
            </a>

        </div>

        <div class="alert alert-info">
            Your teacher account is active. You can manage your
            assigned courses, student grades, attendance, and
            academic performance.
        </div>

    
    <!-- STUDENT DASHBOARD -->
    <?php elseif ($role === 'student'): ?>

        <h2 class="h5 mb-3">Student Services</h2>

        <div class="d-flex flex-wrap gap-2 mb-4">

            <a href="student_notifications/index.php"
               class="btn btn-info">
                Student Notifications
            </a>

        </div>

    <?php else: ?>

        <div class="alert alert-warning">
            Your account role is not recognized.
            Please contact the system administrator.
        </div>

    <?php endif; ?>


    <!-- SYSTEM DEVELOPMENT INFORMATION -->
    <section class="card border-0 shadow-sm mt-4">

        <div class="card-body p-4">

            <h2 class="h5">System Development Progress</h2>

            <p class="text-secondary mb-0">
                The Student Performance System includes student,
                department, course, teacher, enrollment, grade,
                attendance, academic prediction, reports,
                analytics, risk monitoring, notifications,
                and user management modules.
            </p>

        </div>

    </section>

</main>

<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('sw.js')
            .catch(() => {});
    });
}
</script>

</body>
</html>
