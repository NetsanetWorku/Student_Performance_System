<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$totalPredictions = (int)$pdo->query("
    SELECT COUNT(*) FROM predictions
")->fetchColumn();

$averageScore = (float)$pdo->query("
    SELECT COALESCE(AVG(predicted_score), 0)
    FROM predictions
")->fetchColumn();

$highRisk = (int)$pdo->query("
    SELECT COUNT(*)
    FROM predictions
    WHERE risk_level = 'High'
")->fetchColumn();

$lowRisk = (int)$pdo->query("
    SELECT COUNT(*)
    FROM predictions
    WHERE risk_level = 'Low'
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Performance Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body>

<div class="container mt-5">

    <h2>Student Performance Analytics</h2>
    <p>Overview of academic performance and student risk.</p>

    <div class="row g-3 mt-3">

        <div class="col-md-3">
            <div class="card p-3">
                <h6>Total Predictions</h6>
                <h2><?= $totalPredictions ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <h6>Average Predicted Score</h6>
                <h2><?= number_format($averageScore, 2) ?>%</h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <h6>High Risk Students</h6>
                <h2><?= $highRisk ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card p-3">
                <h6>Low Risk Students</h6>
                <h2><?= $lowRisk ?></h2>
            </div>
        </div>

    </div>

    <div class="card mt-4 p-4">
        <h5>Analytics Reports</h5>

        <a href="performance.php" class="btn btn-primary mt-2">
            Performance Distribution
        </a>

        <a href="course_comparison.php" class="btn btn-success mt-2">
            Course Performance Comparison
        </a>
    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-4">
        Back to Dashboard
    </a>

</div>

</body>
</html>
