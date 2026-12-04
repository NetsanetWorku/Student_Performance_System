<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$message = '';
$error = '';

if (empty($_SESSION['recommendations_token'])) {
    $_SESSION['recommendations_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['recommendations_token'];

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function riskBadge(string $risk): string
{
    $risk = strtolower(trim($risk));

    if ($risk === 'high' || $risk === 'high risk') {
        return 'danger';
    }

    if ($risk === 'medium' || $risk === 'medium risk') {
        return 'warning';
    }

    return 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)) {
        $error = 'Invalid security token. Please refresh the page.';
    } else {
        try {
            $sql = "
                SELECT p.prediction_id, p.risk_level
                FROM predictions p
                INNER JOIN (
                    SELECT enrollment_id, MAX(prediction_id) AS latest_id
                    FROM predictions
                    GROUP BY enrollment_id
                ) latest
                    ON p.prediction_id = latest.latest_id
            ";

            $predictions = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $checkStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM recommendations
                WHERE prediction_id = ?
            ");

            $insertStmt = $pdo->prepare("
                INSERT INTO recommendations
                    (prediction_id, recommendation_text)
                VALUES
                    (?, ?)
            ");

            $generated = 0;
            $skipped = 0;

            foreach ($predictions as $prediction) {
                $predictionId = (int)$prediction['prediction_id'];
                $risk = strtolower(trim((string)$prediction['risk_level']));

                $checkStmt->execute([$predictionId]);

                if ((int)$checkStmt->fetchColumn() > 0) {
                    $skipped++;
                    continue;
                }

                if ($risk === 'high' || $risk === 'high risk') {
                    $recommendation =
                        'High-risk student: Arrange immediate academic support, '
                        . 'meet with the student, identify learning difficulties, '
                        . 'and monitor progress regularly.';
                } elseif ($risk === 'medium' || $risk === 'medium risk') {
                    $recommendation =
                        'Medium-risk student: Provide additional exercises, '
                        . 'encourage regular study, and monitor academic progress.';
                } elseif ($risk === 'low' || $risk === 'low risk') {
                    $recommendation =
                        'Low-risk student: Encourage continued good study habits '
                        . 'and maintain regular academic progress.';
                } else {
                    $skipped++;
                    continue;
                }

                $insertStmt->execute([$predictionId, $recommendation]);
                $generated++;
            }

            $message = "Generation completed. Generated: {$generated}. "
                . "Skipped: {$skipped}.";

            $_SESSION['recommendations_token'] =
                bin2hex(random_bytes(32));

            $csrfToken = $_SESSION['recommendations_token'];

        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$sql = "
    SELECT
        r.recommendation_id,
        r.prediction_id,
        r.recommendation_text,
        r.created_at,
        p.risk_level,
        p.predicted_score,
        s.full_name,
        s.student_id,
        c.course_name
    FROM recommendations r
    INNER JOIN predictions p
        ON r.prediction_id = p.prediction_id
    INNER JOIN enrollments e
        ON p.enrollment_id = e.enrollment_id
    INNER JOIN students s
        ON e.student_id = s.student_id
    INNER JOIN courses c
        ON e.course_id = c.course_id
    ORDER BY r.created_at DESC
";

$stmt = $pdo->query($sql);
$recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academic Recommendations</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-light">

<div class="container mt-4">

    <h2>Academic Recommendations</h2>
    <p>Generate and view recommendations for students.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success">
            <?= h($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="mb-4">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= h($csrfToken) ?>"
        >

        <button type="submit" class="btn btn-primary">
            Generate Recommendations
        </button>
    </form>

    <div class="card shadow-sm">
        <div class="card-header">
            <strong>Saved Recommendations</strong>
        </div>

        <div class="card-body table-responsive">

            <?php if (empty($recommendations)): ?>

                <div class="alert alert-info">
                    No recommendations found yet.
                    Generate recommendations after predictions are available.
                </div>

            <?php else: ?>

                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Course</th>
                        <th>Predicted Score</th>
                        <th>Risk Level</th>
                        <th>Recommendation</th>
                        <th>Date</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($recommendations as $row): ?>
                        <tr>
                            <td><?= h($row['student_id']) ?></td>
                            <td><?= h($row['full_name']) ?></td>
                            <td><?= h($row['course_name']) ?></td>
                            <td><?= h($row['predicted_score']) ?></td>

                            <td>
                                <span class="badge bg-<?= h(
                                    riskBadge((string)$row['risk_level'])
                                ) ?>">
                                    <?= h($row['risk_level']) ?>
                                </span>
                            </td>

                            <td><?= h($row['recommendation_text']) ?></td>
                            <td><?= h($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        </div>
    </div>

    <a href="index.php" class="btn btn-secondary mt-3">
        Back to Risk Monitoring
    </a>

</div>

</body>
</html>
