<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$counts = [
    'High' => 0,
    'Medium' => 0,
    'Low' => 0
];

// Get the latest prediction for each enrollment
$sql = "
    SELECT p.risk_level, COUNT(*) AS total
    FROM predictions p
    INNER JOIN (
        SELECT enrollment_id, MAX(prediction_id) AS latest_id
        FROM predictions
        GROUP BY enrollment_id
    ) latest ON p.prediction_id = latest.latest_id
    GROUP BY p.risk_level
";

$stmt = $pdo->query($sql);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $level = $row['risk_level'];

    if (isset($counts[$level])) {
        $counts[$level] = (int)$row['total'];
    }
}

$totalAtRisk = $counts['High'] + $counts['Medium'];

// Retrieve individual student risk records
$studentSql = "
    SELECT
        p.prediction_id,
        p.predicted_score,
        p.performance_level,
        p.risk_level,
        p.prediction_date,
        s.full_name AS student_name,
        c.course_code,
        c.course_name,
        e.academic_year,
        e.semester

    FROM predictions p

    INNER JOIN (
        SELECT enrollment_id, MAX(prediction_id) AS latest_id
        FROM predictions
        GROUP BY enrollment_id
    ) latest ON p.prediction_id = latest.latest_id

    INNER JOIN enrollments e
        ON p.enrollment_id = e.enrollment_id

    INNER JOIN students s
        ON e.student_id = s.student_id

    INNER JOIN courses c
        ON e.course_id = c.course_id

    ORDER BY
        CASE p.risk_level
            WHEN 'High' THEN 1
            WHEN 'Medium' THEN 2
            WHEN 'Low' THEN 3
            ELSE 4
        END,
        s.full_name
";

$studentStmt = $pdo->query($studentSql);
$studentRisks = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function riskBadge(string $risk): string
{
    switch ($risk) {
        case 'High':
            return 'danger';

        case 'Medium':
            return 'warning';

        case 'Low':
            return 'success';

        default:
            return 'secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title>Student Risk Monitoring</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-5">

    <h2 class="mb-2">Student Risk Monitoring</h2>

    <p class="text-muted">
        Monitor student academic risk and identify students who need support.
    </p>

    <!-- Risk Statistics -->

    <div class="row g-3 mt-3">

        <div class="col-md-3">
            <div class="card border-danger shadow-sm">
                <div class="card-body">
                    <h6>High Risk</h6>
                    <h2 class="text-danger"><?= $counts['High'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <h6>Medium Risk</h6>
                    <h2 class="text-warning"><?= $counts['Medium'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h6>Low Risk</h6>
                    <h2 class="text-success"><?= $counts['Low'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body">
                    <h6>Students Needing Support</h6>
                    <h2 class="text-primary"><?= $totalAtRisk ?></h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Individual Student Risk Report -->

    <div class="card shadow-sm mt-4">

        <div class="card-body">

            <h4 class="mb-3">Individual Student Risk Report</h4>

            <?php if (empty($studentRisks)): ?>

                <div class="alert alert-info">
                    No individual student risk records are available yet.
                    Generate academic performance predictions to see student risks.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped table-hover">

                        <thead class="table-dark">

                            <tr>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Predicted Score</th>
                                <th>Performance Level</th>
                                <th>Risk Level</th>
                                <th>Prediction Date</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($studentRisks as $student): ?>

                            <tr>

                                <td>
                                    <?= h($student['student_name']) ?>
                                </td>

                                <td>
                                    <?= h($student['course_code']) ?>
                                    - <?= h($student['course_name']) ?>
                                </td>

                                <td>
                                    <?= h($student['academic_year']) ?>
                                </td>

                                <td>
                                    <?= h($student['semester']) ?>
                                </td>

                                <td>
                                    <?= number_format(
                                        (float)$student['predicted_score'],
                                        2
                                    ) ?>%
                                </td>

                                <td>
                                    <?= h($student['performance_level']) ?>
                                </td>

                                <td>
                                    <span class="badge bg-<?= riskBadge(
                                        (string)$student['risk_level']
                                    ) ?>">
                                        <?= h($student['risk_level']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= h($student['prediction_date']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- Risk Monitoring Actions -->

    <div class="card shadow-sm mt-4">

        <div class="card-body">

            <h5>Risk Monitoring Actions</h5>

            <a href="recommendations.php" class="btn btn-success">
                View Recommendations
            </a>

            <a href="../dashboard.php" class="btn btn-secondary ms-2">
                Back to Dashboard
            </a>

        </div>

    </div>

</div>

</body>
</html>
