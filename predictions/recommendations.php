<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid prediction ID.');
}

// Verify prediction exists.
$stmt = $pdo->prepare(
    'SELECT p.prediction_id, p.predicted_score,
            p.performance_level, p.risk_level,
            s.full_name, s.student_number,
            c.course_code, c.course_name
     FROM predictions p
     INNER JOIN enrollments e
        ON p.enrollment_id = e.enrollment_id
     INNER JOIN students s
        ON e.student_id = s.student_id
     INNER JOIN courses c
        ON e.course_id = c.course_id
     WHERE p.prediction_id = ?'
);

$stmt->execute([$id]);
$prediction = $stmt->fetch();

if (!$prediction) {
    http_response_code(404);
    exit('Prediction not found.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Refresh and try again.';
    } elseif (isset($_POST['add_recommendation'])) {

        $recommendation = trim(
            $_POST['recommendation_text'] ?? ''
        );

        if ($recommendation === '') {
            $error = 'Please enter a recommendation.';
        } elseif (mb_strlen($recommendation) > 10000) {
            $error = 'Recommendation is too long.';
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO recommendations
                 (prediction_id, recommendation_text)
                 VALUES (?, ?)'
            );

            $insert->execute([$id, $recommendation]);

            header(
                'Location: recommendations.php?id=' .
                $id . '&added=1'
            );
            exit;
        }

    } elseif (isset($_POST['delete_recommendation'])) {

        $recommendationId = filter_var(
            $_POST['recommendation_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$recommendationId || $recommendationId < 1) {
            $error = 'Invalid recommendation ID.';
        } else {
            $delete = $pdo->prepare(
                'DELETE FROM recommendations
                 WHERE recommendation_id = ?
                 AND prediction_id = ?'
            );

            $delete->execute([$recommendationId, $id]);

            if ($delete->rowCount() > 0) {
                header(
                    'Location: recommendations.php?id=' .
                    $id . '&deleted=1'
                );
                exit;
            }

            $error = 'Recommendation not found.';
        }
    }
}

$list = $pdo->prepare(
    'SELECT recommendation_id,
            recommendation_text,
            created_at
     FROM recommendations
     WHERE prediction_id = ?
     ORDER BY recommendation_id DESC'
);

$list->execute([$id]);
$recommendations = $list->fetchAll();

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Manage Recommendations</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <h2>Manage Recommendations</h2>

        <a href="view.php?id=<?= (int)$id ?>"
           class="btn btn-secondary">

            Back to Prediction

        </a>

    </div>

    <!-- Student Information -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-dark text-white">
            Prediction Information
        </div>

        <div class="card-body">

            <p>
                <strong>Student:</strong>
                <?= e($prediction['full_name']) ?>
            </p>

            <p>
                <strong>Student Number:</strong>
                <?= e($prediction['student_number']) ?>
            </p>

            <p>
                <strong>Course:</strong>
                <?= e($prediction['course_code']) ?> -
                <?= e($prediction['course_name']) ?>
            </p>

            <p>
                <strong>Predicted Score:</strong>
                <?= number_format(
                    (float)$prediction['predicted_score'],
                    2
                ) ?>/100
            </p>

            <p>
                <strong>Performance:</strong>
                <?= e($prediction['performance_level']) ?>
            </p>

            <p class="mb-0">
                <strong>Risk Level:</strong>
                <?= e($prediction['risk_level']) ?>
            </p>

        </div>
    </div>

    <!-- Notifications -->

    <?php if (isset($_GET['added'])): ?>

        <div class="alert alert-success">
            Recommendation added successfully.
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>

        <div class="alert alert-success">
            Recommendation deleted successfully.
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <!-- Add Recommendation -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-primary text-white">
            Add New Recommendation
        </div>

        <div class="card-body">

            <form method="post">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">

                    <label class="form-label">
                        Recommendation Description
                    </label>

                    <textarea
                        name="recommendation_text"
                        class="form-control"
                        rows="4"
                        maxlength="10000"
                        placeholder="Enter academic improvement recommendation..."
                        required></textarea>

                </div>

                <button type="submit"
                        name="add_recommendation"
                        value="1"
                        class="btn btn-primary">

                    Add Recommendation

                </button>

            </form>

        </div>
    </div>

    <!-- Existing Recommendations -->

    <div class="card shadow-sm">

        <div class="card-header bg-success text-white">
            Existing Recommendations
        </div>

        <div class="card-body">

            <?php if (!$recommendations): ?>

                <div class="alert alert-warning">
                    No recommendations found for this prediction.
                </div>

            <?php else: ?>

                <?php foreach ($recommendations as $item): ?>

                    <div class="border rounded p-3 mb-3 bg-white">

                        <div class="d-flex justify-content-between align-items-start gap-2">

                            <strong>
                                Recommendation #<?= (int)$item['recommendation_id'] ?>
                            </strong>

                            <form method="post"
                                  onsubmit="return confirm('Delete this recommendation?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden"
                                       name="recommendation_id"
                                       value="<?= (int)$item['recommendation_id'] ?>">

                                <button type="submit"
                                        name="delete_recommendation"
                                        value="1"
                                        class="btn btn-danger btn-sm">

                                    Delete

                                </button>

                            </form>

                        </div>

                        <p class="mt-3 mb-2">
                            <?= nl2br(e($item['recommendation_text'])) ?>
                        </p>

                        <small class="text-muted">
                            Created: <?= e($item['created_at']) ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</div>

</body>
</html>
