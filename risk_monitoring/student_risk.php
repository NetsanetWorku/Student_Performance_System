<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$sql = "
    SELECT
        p.prediction_id,
        p.enrollment_id,
        p.predicted_score,
        p.performance_level,
        p.risk_level,
        p.prediction_date,
        s.student_id,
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
    ORDER BY
        CASE p.risk_level
            WHEN 'High' THEN 1
            WHEN 'Medium' THEN 2
            WHEN 'Low' THEN 3
            ELSE 4
        END,
        p.predicted_score ASC
";

$stmt = $pdo->query($sql);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Risk Details</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <h2>Student Risk Details</h2>
    <p class="text-muted">Latest academic risk assessment for each enrollment.</p>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <?php if (empty($students)): ?>

                <div class="alert alert-info">
                    No student risk records are available yet.
                    Generate academic performance predictions first.
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Predicted Score</th>
                                <th>Performance</th>
                                <th>Risk Level</th>
                                <th>Prediction Date</th>
                                <th>Details</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php
                            $risk = strtolower((string)$student['risk_level']);

                            $badgeClass = match ($risk) {
                                'high' => 'bg-danger',
                                'medium' => 'bg-warning text-dark',
                                'low' => 'bg-success',
                                default => 'bg-secondary'
                            };
                            ?>

                            <tr>
                                <td><?= htmlspecialchars((string)$student['student_id']) ?></td>

                                <td><?= htmlspecialchars($student['full_name']) ?></td>

                                <td>
                                    <?= htmlspecialchars($student['course_name']) ?>
                                    (<?= htmlspecialchars($student['course_code']) ?>)
                                </td>

                                <td>
                                    <?= number_format((float)$student['predicted_score'], 2) ?>%
                                </td>

                                <td><?= htmlspecialchars($student['performance_level']) ?></td>

                                <td>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars($student['risk_level']) ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars((string)$student['prediction_date']) ?></td>

                                <td>
                                    <a class="btn btn-sm btn-primary"
                                       href="../predictions/view.php?id=<?= (int)$student['prediction_id'] ?>">
                                        View
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            <?php endif; ?>

            <a href="index.php" class="btn btn-secondary mt-3">
                Back to Risk Monitoring
            </a>

        </div>
    </div>

</div>

</body>
</html>
