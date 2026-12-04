<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$stmt = $pdo->query("
    SELECT
        c.course_name,
        AVG(p.predicted_score) AS average_score,
        COUNT(p.prediction_id) AS total_predictions
    FROM predictions p
    INNER JOIN enrollments e
        ON p.enrollment_id = e.enrollment_id
    INNER JOIN courses c
        ON e.course_id = c.course_id
    INNER JOIN (
        SELECT enrollment_id, MAX(prediction_id) AS latest_id
        FROM predictions
        GROUP BY enrollment_id
    ) latest
        ON p.prediction_id = latest.latest_id
    GROUP BY c.course_id, c.course_name
    ORDER BY average_score DESC
");

$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$courseNames = [];
$averageScores = [];

foreach ($courses as $course) {
    $courseNames[] = $course['course_name'];
    $averageScores[] = round((float)$course['average_score'], 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Course Performance Comparison</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="container mt-5">

    <h2>Course Performance Comparison</h2>

    <p class="text-secondary">
        Compare average predicted academic scores across courses.
    </p>

    <?php if (count($courses) > 0): ?>

        <div class="card p-4 mt-4">
            <canvas id="courseChart"></canvas>
        </div>

        <div class="table-responsive mt-4">
            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Course</th>
                        <th>Average Predicted Score</th>
                        <th>Total Predictions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?= htmlspecialchars($course['course_name']) ?></td>
                            <td>
                                <?= number_format((float)$course['average_score'], 2) ?>%
                            </td>
                            <td><?= (int)$course['total_predictions'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php else: ?>

        <div class="alert alert-info mt-4">
            No course performance data is available yet.
            Generate predictions to compare course performance.
        </div>

    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-3">
        Back to Analytics
    </a>

</div>

<?php if (count($courses) > 0): ?>
<script>
const courseNames = <?= json_encode($courseNames) ?>;
const averageScores = <?= json_encode($averageScores) ?>;

new Chart(document.getElementById('courseChart'), {
    type: 'bar',

    data: {
        labels: courseNames,

        datasets: [{
            label: 'Average Predicted Score (%)',
            data: averageScores,
            backgroundColor: '#198754'
        }]
    },

    options: {
        responsive: true,

        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});
</script>
<?php endif; ?>

</body>
</html>
