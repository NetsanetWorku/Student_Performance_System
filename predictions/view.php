<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('Invalid prediction ID. Please select a prediction from the dashboard.');
}

$sql = '
    SELECT
        p.prediction_id,
        p.enrollment_id,
        p.predicted_score,
        p.performance_level,
        p.risk_level,
        p.model_version,
        p.prediction_date,

        s.student_number,
        s.full_name,
        s.email,

        c.course_code,
        c.course_name,

        e.academic_year,
        e.semester,

        g.assignment_score,
        g.quiz_score,
        g.midterm_score,
        g.final_score,

        a.total_classes,
        a.attended_classes,
        a.attendance_percentage

    FROM predictions p

    INNER JOIN enrollments e
        ON p.enrollment_id = e.enrollment_id

    INNER JOIN students s
        ON e.student_id = s.student_id

    INNER JOIN courses c
        ON e.course_id = c.course_id

    LEFT JOIN grades g
        ON e.enrollment_id = g.enrollment_id

    LEFT JOIN attendance a
        ON e.enrollment_id = a.enrollment_id

    WHERE p.prediction_id = ?
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);

$prediction = $stmt->fetch();

if (!$prediction) {
    http_response_code(404);
    exit('Prediction record not found.');
}

$recommendationStmt = $pdo->prepare(
    'SELECT recommendation_id, recommendation_text, created_at
     FROM recommendations
     WHERE prediction_id = ?
     ORDER BY recommendation_id ASC'
);

$recommendationStmt->execute([$id]);
$recommendations = $recommendationStmt->fetchAll();

$score = (float)$prediction['predicted_score'];
$attendance = (float)($prediction['attendance_percentage'] ?? 0);

$performanceClass = match ($prediction['performance_level']) {
    'Excellent' => 'success',
    'Good' => 'primary',
    'Satisfactory' => 'info',
    'Poor' => 'danger',
    default => 'secondary'
};

$riskClass = match ($prediction['risk_level']) {
    'High' => 'danger',
    'Medium' => 'warning',
    default => 'success'
};

$gradesAvailable = $prediction['assignment_score'] !== null;
$attendanceAvailable = $prediction['total_classes'] !== null;
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Prediction Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>Academic Prediction Details</h2>

        <a href="index.php" class="btn btn-secondary">
            Back to Predictions
        </a>
    </div>

    <!-- Student Information -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-dark text-white">
            Student Information
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-3">
                    <strong>Student Name:</strong>
                    <?= e($prediction['full_name']) ?>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Student Number:</strong>
                    <?= e($prediction['student_number']) ?>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Email:</strong>
                    <?= e($prediction['email'] ?? 'Not available') ?>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Course:</strong>
                    <?= e($prediction['course_code']) ?> -
                    <?= e($prediction['course_name']) ?>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Academic Year:</strong>
                    <?= e($prediction['academic_year']) ?>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Semester:</strong>
                    <?= (int)$prediction['semester'] ?>
                </div>

            </div>

        </div>
    </div>

    <!-- Prediction Summary -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-primary text-white">
            Prediction Summary
        </div>

        <div class="card-body">

            <div class="row text-center">

                <div class="col-md-4 mb-3">

                    <h6>Predicted Score</h6>

                    <h2 class="text-primary">
                        <?= number_format($score, 2) ?>/100
                    </h2>

                </div>

                <div class="col-md-4 mb-3">

                    <h6>Performance Level</h6>

                    <span class="badge bg-<?= $performanceClass ?> fs-5">
                        <?= e($prediction['performance_level']) ?>
                    </span>

                </div>

                <div class="col-md-4 mb-3">

                    <h6>Academic Risk</h6>

                    <span class="badge bg-<?= $riskClass ?> fs-5">
                        <?= e($prediction['risk_level']) ?> Risk
                    </span>

                </div>

            </div>

            <hr>

            <div class="row">

                <div class="col-md-6">
                    <strong>Model Version:</strong>
                    <?= e($prediction['model_version']) ?>
                </div>

                <div class="col-md-6">
                    <strong>Prediction Date:</strong>
                    <?= e($prediction['prediction_date']) ?>
                </div>

            </div>

        </div>
    </div>

    <!-- Grade Information -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-dark text-white">
            Academic Grades
        </div>

        <div class="card-body">

            <?php if (!$gradesAvailable): ?>

                <div class="alert alert-warning">
                    Grade information is unavailable.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-bordered">

                        <thead class="table-light">
                            <tr>
                                <th>Component</th>
                                <th>Score</th>
                                <th>Weight</th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr>
                                <td>Assignment</td>
                                <td><?= number_format((float)$prediction['assignment_score'], 2) ?></td>
                                <td>10%</td>
                            </tr>

                            <tr>
                                <td>Quiz</td>
                                <td><?= number_format((float)$prediction['quiz_score'], 2) ?></td>
                                <td>10%</td>
                            </tr>

                            <tr>
                                <td>Midterm</td>
                                <td><?= number_format((float)$prediction['midterm_score'], 2) ?></td>
                                <td>30%</td>
                            </tr>

                            <tr>
                                <td>Final Examination</td>
                                <td>
                                    <?= $prediction['final_score'] === null
                                        ? 'Pending'
                                        : number_format((float)$prediction['final_score'], 2) ?>
                                </td>
                                <td>50%</td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Attendance Information -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-dark text-white">
            Attendance Information
        </div>

        <div class="card-body">

            <?php if (!$attendanceAvailable): ?>

                <div class="alert alert-warning">
                    Attendance information is unavailable.
                </div>

            <?php else: ?>

                <div class="row text-center">

                    <div class="col-md-4">
                        <h6>Total Classes</h6>
                        <h3><?= (int)$prediction['total_classes'] ?></h3>
                    </div>

                    <div class="col-md-4">
                        <h6>Attended Classes</h6>
                        <h3 class="text-success">
                            <?= (int)$prediction['attended_classes'] ?>
                        </h3>
                    </div>

                    <div class="col-md-4">
                        <h6>Attendance Percentage</h6>
                        <h3 class="text-primary">
                            <?= number_format($attendance, 2) ?>%
                        </h3>
                    </div>

                </div>

                <div class="progress mt-3" style="height: 20px;">

                    <div class="progress-bar bg-success"
                         role="progressbar"
                         style="width: <?= min(100, max(0, $attendance)) ?>%"
                         aria-valuenow="<?= min(100, max(0, $attendance)) ?>"
                         aria-valuemin="0"
                         aria-valuemax="100">

                        <?= number_format($attendance, 1) ?>%

                    </div>

                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Recommendations -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-success text-white">
            Academic Recommendations
        </div>

        <div class="card-body">

            <?php if (!$recommendations): ?>

                <div class="alert alert-warning">
                    No recommendations have been generated.
                </div>

            <?php else: ?>

                <ul class="list-group">

                    <?php foreach ($recommendations as $item): ?>

                        <li class="list-group-item">

                            <strong>
                                Recommendation #<?= (int)$item['recommendation_id'] ?>
                            </strong>

                            <p class="mb-1 mt-2">
                                <?= nl2br(e($item['recommendation_text'])) ?>
                            </p>

                            <small class="text-muted">
                                <?= e($item['created_at']) ?>
                            </small>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

            <a href="recommendations.php?id=<?= (int)$id ?>"
               class="btn btn-success mt-3">

                Manage Recommendations

            </a>

        </div>
    </div>

</div>

</body>
</html>
