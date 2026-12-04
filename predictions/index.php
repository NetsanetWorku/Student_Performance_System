<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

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
        c.course_code,
        c.course_name,
        (
            SELECT COUNT(*)
            FROM recommendations r
            WHERE r.prediction_id = p.prediction_id
        ) AS recommendation_count
    FROM predictions p
    INNER JOIN (
        SELECT enrollment_id, MAX(prediction_id) AS latest_id
        FROM predictions
        GROUP BY enrollment_id
    ) latest ON p.prediction_id = latest.latest_id
    INNER JOIN enrollments e ON p.enrollment_id = e.enrollment_id
    INNER JOIN students s ON e.student_id = s.student_id
    INNER JOIN courses c ON e.course_id = c.course_id
    ORDER BY p.prediction_date DESC
';

$predictions = $pdo->query($sql)->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Academic Performance Prediction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>Academic Performance Prediction</h2>

        <form method="post" action="generate.php"
              onsubmit="return confirm('Generate new predictions for all eligible enrollments?');">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <button type="submit" class="btn btn-primary">
                Generate Predictions
            </button>
        </form>
    </div>

    <?php if (isset($_GET['generated'])): ?>
        <div class="alert alert-success">
            Successfully generated
            <?= (int)$_GET['generated'] ?> prediction records.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= e($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-info">
        <strong>Model:</strong> weighted-v1
        <br>
        Predictions use grades and attendance information.
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            Student Performance Predictions
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">

                <thead class="table-dark">
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Predicted Score</th>
                        <th>Performance</th>
                        <th>Risk Level</th>
                        <th>Recommendations</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$predictions): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            No predictions generated yet.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($predictions as $prediction): ?>

                    <?php
                    $risk = $prediction['risk_level'];

                    $riskClass = match ($risk) {
                        'High' => 'danger',
                        'Medium' => 'warning',
                        default => 'success'
                    };
                    ?>

                    <tr>
                        <td>
                            <strong><?= e($prediction['full_name']) ?></strong>
                            <br>
                            <small><?= e($prediction['student_number']) ?></small>
                        </td>

                        <td>
                            <?= e($prediction['course_code']) ?>
                            <br>
                            <small><?= e($prediction['course_name']) ?></small>
                        </td>

                        <td>
                            <strong>
                                <?= number_format(
                                    (float)$prediction['predicted_score'],
                                    2
                                ) ?>/100
                            </strong>
                        </td>

                        <td>
                            <?= e($prediction['performance_level']) ?>
                        </td>

                        <td>
                            <span class="badge bg-<?= $riskClass ?>">
                                <?= e($risk) ?>
                            </span>
                        </td>

                        <td>
                            <?= (int)$prediction['recommendation_count'] ?>
                        </td>

                        <td>
                            <?= e($prediction['prediction_date']) ?>
                        </td>

                        <td>
                            <a href="view.php?id=<?= (int)$prediction['prediction_id'] ?>"
                               class="btn btn-info btn-sm">
                                View
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>
    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>

</body>
</html>
