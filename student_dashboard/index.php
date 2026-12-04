<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['student']);

$pdo = getPDO();

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$userId = (int)($_SESSION['user_id'] ?? 0);

// Get the logged-in student's profile.

$profileStmt = $pdo->prepare("
    SELECT
        s.student_id,
        s.student_number,
        s.full_name,
        s.gender,
        s.year_level,
        s.email,
        d.department_name,
        COALESCE(w.assignment_weight, 10.00) AS assignment_weight,
        COALESCE(w.quiz_weight, 10.00) AS quiz_weight,
        COALESCE(w.midterm_weight, 30.00) AS midterm_weight,
        COALESCE(w.final_weight, 50.00) AS final_weight
    FROM students s
    LEFT JOIN departments d
        ON s.department_id = d.department_id
    LEFT JOIN department_grading_weights w
        ON s.department_id = w.department_id
    WHERE s.user_id = ?
    LIMIT 1
");

$profileStmt->execute([$userId]);
$student = $profileStmt->fetch(PDO::FETCH_ASSOC);


$records = [];

if ($student) {
    $sql = "
        SELECT
            e.enrollment_id,
            e.academic_year,
            e.semester,
            c.course_code,
            c.course_name,
            c.credit_hours,

            g.assignment_score,
            g.quiz_score,
            g.midterm_score,
            g.final_score,

            a.total_classes,
            a.attended_classes,
            a.attendance_percentage,

            p.predicted_score,
            p.performance_level,
            p.risk_level,
            p.prediction_date,

            (
                SELECT r.recommendation_text
                FROM recommendations r
                WHERE r.prediction_id = p.prediction_id
                ORDER BY r.created_at DESC, r.recommendation_id DESC
                LIMIT 1
            ) AS recommendation_text

        FROM enrollments e

        INNER JOIN courses c
            ON e.course_id = c.course_id

        LEFT JOIN grades g
            ON e.enrollment_id = g.enrollment_id

        LEFT JOIN attendance a
            ON e.enrollment_id = a.enrollment_id

        LEFT JOIN (
            SELECT p1.*
            FROM predictions p1
            INNER JOIN (
                SELECT
                    enrollment_id,
                    MAX(prediction_id) AS latest_id
                FROM predictions
                GROUP BY enrollment_id
            ) latest
                ON p1.prediction_id = latest.latest_id
        ) p
            ON e.enrollment_id = p.enrollment_id

        WHERE e.student_id = ?

        ORDER BY e.academic_year DESC, e.semester DESC,
                 c.course_name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$student['student_id']]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function riskClass($risk): string
{
    $risk = strtolower(trim((string)$risk));

    if (in_array($risk, ['high', 'high risk'], true)) {
        return 'danger';
    }

    if (in_array($risk, ['medium', 'medium risk'], true)) {
        return 'warning';
    }

    if (in_array($risk, ['low', 'low risk'], true)) {
        return 'success';
    }

    return 'secondary';
}

function performanceLevel(?float $score): string
{
    if ($score === null) {
        return 'Pending';
    }

    if ($score >= 90) {
        return 'Excellent';
    }

    if ($score >= 80) {
        return 'Very Good';
    }

    if ($score >= 70) {
        return 'Good';
    }

    if ($score >= 60) {
        return 'Satisfactory';
    }

    return 'Poor';
}
function attendanceStatus(?float $percentage): string
{
    if ($percentage === null) {
        return 'Not recorded';
    }

    if ($percentage >= 85) {
        return 'Excellent';
    }

    if ($percentage >= 75) {
        return 'Good';
    }

    if ($percentage >= 60) {
        return 'Warning';
    }

    return 'Critical';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f6f9;
        }

        .dashboard-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }

        .profile-label {
            color: #6c757d;
            font-size: 14px;
        }

        .table th {
            white-space: nowrap;
        }
    </style>
</head>

<body>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Student Dashboard</h2>
            <p class="text-muted mb-0">
                Welcome to your academic performance portal.
            </p>
        </div>

        <a href="../logout.php" class="btn btn-outline-danger">
            Logout
        </a>
    </div>

    <?php if (!$student): ?>

        <div class="alert alert-warning">
            Your student profile has not been linked to your login account.
            Please contact the administrator.
        </div>

    <?php else: ?>

        <!-- Student Profile -->

        <div class="card dashboard-card mb-4">
            <div class="card-header bg-primary text-white">
                <strong>My Student Profile</strong>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-4">
                        <div class="profile-label">Full Name</div>
                        <strong><?= h($student['full_name']) ?></strong>
                    </div>

                    <div class="col-md-4">
                        <div class="profile-label">Student Number</div>
                        <strong><?= h($student['student_number']) ?></strong>
                    </div>

                    <div class="col-md-4">
                        <div class="profile-label">Department</div>
                        <strong><?= h($student['department_name'] ?? 'Not assigned') ?></strong>
                    </div>

                    <div class="col-md-4">
                        <div class="profile-label">Year Level</div>
                        <strong><?= h($student['year_level']) ?></strong>
                    </div>

                    <div class="col-md-4">
                        <div class="profile-label">Gender</div>
                        <strong><?= h($student['gender'] ?? 'Not provided') ?></strong>
                    </div>

                    <div class="col-md-4">
                        <div class="profile-label">Email</div>
                        <strong><?= h($student['email'] ?? 'Not provided') ?></strong>
                    </div>

                </div>
            </div>
        </div>

        <!-- Summary Cards -->

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <h6 class="text-muted">Enrolled Courses</h6>
                        <h2><?= count($records) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <h6 class="text-muted">Available Predictions</h6>
                        <h2>
                            <?php
                            $predictionCount = 0;
                            foreach ($records as $record) {
                                if ($record['predicted_score'] !== null) {
                                    $predictionCount++;
                                }
                            }
                            echo $predictionCount;
                            ?>
                        </h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <h6 class="text-muted">Recorded Attendance</h6>
                        <h2>
                            <?php
                            $attendanceCount = 0;
                            foreach ($records as $record) {
                                if ($record['attendance_id'] ?? false) {
                                    $attendanceCount++;
                                }
                            }
                            echo $attendanceCount;
                            ?>
                        </h2>
                    </div>
                </div>
            </div>

        </div>

        <!-- Academic Records -->

        <div class="card dashboard-card">
            <div class="card-header bg-primary text-white">
                <strong>My Academic Performance</strong>
            </div>

            <div class="card-body table-responsive">

                <?php if (empty($records)): ?>

                    <div class="alert alert-info">
                        You are not enrolled in any courses yet.
                    </div>

                <?php else: ?>

                    <table class="table table-bordered table-striped align-middle">

                        <thead>
                        <tr>
                            <th>Course</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Assignment</th>
                            <th>Quiz</th>
                            <th>Midterm</th>
                            <th>Final</th>
                            <th>Total Classes</th>
                            <th>Classes Attended</th>
                            <th>Classes Missed</th>
                            <th>Attendance Percentage</th>
                            <th>Attendance Status</th>
                            <th>Weighted Score</th>
                            <th>Performance Classification</th>
                            <th>Predicted Score</th>
                            <th>Performance</th>
                            <th>Risk</th>
                        </tr>
                        </thead>

                        <tbody>
                            

                        <?php
                        $assignmentWeight = (float)$student['assignment_weight'];
                        $quizWeight = (float)$student['quiz_weight'];
                        $midtermWeight = (float)$student['midterm_weight'];
                        $finalWeight = (float)$student['final_weight'];
                        ?>
                        <?php foreach ($records as $record): ?>
                            

                            <tr>
                                <td>
                                    <strong><?= h($record['course_code']) ?></strong><br>
                                    <?= h($record['course_name']) ?>
                                </td>

                                <td><?= h($record['academic_year']) ?></td>

                                <td><?= h($record['semester']) ?></td>

                                <td>
                                    <?= $record['assignment_score'] !== null
                                        ? h($record['assignment_score'])
                                        : 'Not entered' ?>
                                </td>

                                <td>
                                    <?= $record['quiz_score'] !== null
                                        ? h($record['quiz_score'])
                                        : 'Not entered' ?>
                                </td>

                                <td>
                                    <?= $record['midterm_score'] !== null
                                        ? h($record['midterm_score'])
                                        : 'Not entered' ?>
                                </td>

                                <td>
                                    <?= $record['final_score'] !== null
                                        ? h($record['final_score'])
                                        : 'Not entered' ?>
                                </td>

                                <td>
                                    <?= $record['total_classes'] !== null
                                        ? h($record['total_classes'])
                                        : 'Not recorded' ?>
                                </td>

                                <td>
                                    <?= $record['attended_classes'] !== null
                                        ? h($record['attended_classes'])
                                        : 'Not recorded' ?>
                                </td>

                                <td>
                                    <?= $record['total_classes'] !== null &&
                                        $record['attended_classes'] !== null
                                        ? h((int)$record['total_classes'] - (int)$record['attended_classes'])
                                        : 'Not recorded' ?>
                                </td>

                                <td>
                                    <?= $record['attendance_percentage'] !== null
                                        ? h($record['attendance_percentage']) . '%'
                                        : 'Not recorded' ?>
                                </td>

                                <td>
                                    <?= h(attendanceStatus(
                                        $record['attendance_percentage'] !== null
                                            ? (float)$record['attendance_percentage']
                                            : null
                                    )) ?>
                                </td>
                                
                                
                                <td>
                                    <?php
                                    $weightedScore = null;

                                    if (
                                        $record['final_score'] !== null &&
                                        $record['assignment_score'] !== null &&
                                        $record['quiz_score'] !== null &&
                                        $record['midterm_score'] !== null
                                    ) {
                                        $weightedScore =
                                            ((float)$record['assignment_score'] * $assignmentWeight / 100) +
                                            ((float)$record['quiz_score'] * $quizWeight / 100) +
                                            ((float)$record['midterm_score'] * $midtermWeight / 100) +
                                            ((float)$record['final_score'] * $finalWeight / 100);

                                        echo h(number_format($weightedScore, 2)) . '%';
                                    } else {
                                        echo 'Pending';
                                    }
                                    ?>
                                </td>

                                <td>
                                    <?= h(performanceLevel($weightedScore)) ?>
                                </td>

                                <td>
                                    <?php if ($record['risk_level'] !== null): ?>
                                        <span class="badge bg-<?= h(
                                            riskClass($record['risk_level'])
                                        ) ?>">
                                            <?= h($record['risk_level']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <?php if (!empty($record['recommendation_text'])): ?>
                                <tr>
                                    <td colspan="17">
                                        <strong>Academic Recommendation:</strong>
                                        <?= h($record['recommendation_text']) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                        <?php endforeach; ?>

                        </tbody>
                    </table>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>

    <p class="text-muted mt-4">
        Student Academic Performance Prediction System
    </p>

</div>

</body>
</html>
