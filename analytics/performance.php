<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$stmt = $pdo->query("
    SELECT
        performance_level,
        COUNT(*) AS total
    FROM predictions
    GROUP BY performance_level
");

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$levels = [
    'Excellent' => 0,
    'Good' => 0,
    'Satisfactory' => 0,
    'Poor' => 0
];

foreach ($results as $row) {
    $level = $row['performance_level'];

    if (isset($levels[$level])) {
        $levels[$level] = (int)$row['total'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Performance Distribution</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="container mt-5">

    <h2>Academic Performance Distribution</h2>

    <p class="text-secondary">
        Distribution of students across academic performance levels.
    </p>

    <div class="card p-4 mt-4">
        <canvas id="performanceChart"></canvas>
    </div>

    <a href="index.php" class="btn btn-secondary mt-4">
        Back to Analytics
    </a>

</div>

<script>
const performanceData = <?= json_encode(array_values($levels)) ?>;

new Chart(document.getElementById('performanceChart'), {
    type: 'bar',

    data: {
        labels: ['Excellent', 'Good', 'Satisfactory', 'Poor'],

        datasets: [{
            label: 'Number of Students',
            data: performanceData,
            backgroundColor: [
                '#198754',
                '#0d6efd',
                '#ffc107',
                '#dc3545'
            ]
        }]
    },

    options: {
        responsive: true,
        plugins: {
            legend: {
                display: true
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>

</body>
</html>
