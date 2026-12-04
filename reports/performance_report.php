<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

// Get the latest prediction for each enrollment.
$stmt = $pdo->query("
    SELECT
        p.prediction_id,
        p.enrollment_id,
        p.predicted_score,
        p.performance_level,
        p.risk_level,
        p.model_version,
        p.prediction_date,
        s.full_name,
        c.course_name,
        c.course_code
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
    ORDER BY p.prediction_date DESC
");

$predictions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate report summaries.
$totalPredictions = count($predictions);

$performanceCounts = [
    'Excellent' => 0,
    'Good' => 0,
    'Satisfactory' => 0,
    'Poor' => 0
];

$riskCounts = [
    'Low' => 0,
    'Medium' => 0,
    'High' => 0
];

foreach ($predictions as $prediction) {
    $level = $prediction['performance_level'];
    $risk = $prediction['risk_level'];

    if (isset($performanceCounts[$level])) {
        $performanceCounts[$level]++;
    }

    if (isset($riskCounts[$risk])) {
        $riskCounts[$risk]++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Academic Performance Reports</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>

<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Academic Performance Reports</h2>
            <p>Student prediction and academic risk summaries.</p>
        </div>

        <button onclick="window.print()"
                class="btn btn-success no-print">
            Print Report
        </button>
    </div>

    <!-- Summary cards -->
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card p-3 text-center">
                <h6>Total Predictions</h6>
                <h2><?= $totalPredictions ?></h2>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card p-3 text-center">
                <h6>Low Risk</h6>
                <h2><?= $riskCounts['Low'] ?></h2>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card p-3 text-center">
                <h6>High Risk</h6>
                <h2><?= $riskCounts['High'] ?></h2>
            </div>
        </div>

    </div>

    <!-- Performance summary -->
    <h4>Performance Level Summary</h4>

    <div class="table-responsive mb-4">
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Performance Level</th>
                    <th>Number of Students</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($performanceCounts as $level => $count): ?>
                    <tr>
                        <td><?= htmlspecialchars($level) ?></td>
                        <td><?= $count ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Risk summary -->
    <h4>Academic Risk Summary</h4>

    <div class="table-responsive mb-4">
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Risk Level</th>
                    <th>Number of Students</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($riskCounts as $level => $count): ?>
                    <tr>
                        <td><?= htmlspecialchars($level) ?></td>
                        <td><?= $count ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Individual prediction records -->
    <h4>Individual Prediction Details</h4>

    <?php if ($totalPredictions > 0): ?>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Predicted Score</th>
                        <th>Performance</th>
                        <th>Risk</th>
                        <th>Prediction Date</th>
                        <th class="no-print">Details</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($predictions as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['course_code'] . ' - ' . $row['course_name']
                                ) ?>
                            </td>

                            <td>
                                <?= number_format((float)$row['predicted_score'], 2) ?>
                            </td>

                            <td><?= htmlspecialchars($row['performance_level']) ?></td>

                            <td><?= htmlspecialchars($row['risk_level']) ?></td>

                            <td><?= htmlspecialchars($row['prediction_date']) ?></td>

                            <td class="no-print">
                                <a href="../predictions/view.php?id=<?= (int)$row['prediction_id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php else: ?>

        <div class="alert alert-info">
            No predictions are available yet.
            Generate academic performance predictions after registering
            students, enrollments, grades, and attendance.
        </div>

    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary no-print mt-3">
        Back to Reports
    </a>

</div>

</body>
</html>
