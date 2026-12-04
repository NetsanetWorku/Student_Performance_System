<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role(['admin']);

$pdo = getPDO();

if (empty($_SESSION['grading_settings_token'])) {
    $_SESSION['grading_settings_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// Save department grading weights
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['grading_settings_token'], $token)
    ) {
        $message = 'Invalid security token. Please refresh the page.';
        $messageType = 'error';
    } else {
        $departmentId = filter_var(
            $_POST['department_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $fields = [
            'assignment_weight',
            'quiz_weight',
            'midterm_weight',
            'final_weight'
        ];

        $weights = [];
        $valid = $departmentId !== false && $departmentId > 0;

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_numeric($value)) {
                $valid = false;
                break;
            }

            $number = (float)$value;

            if ($number < 0 || $number > 100) {
                $valid = false;
                break;
            }

            $weights[$field] = round($number, 2);
        }

        if (!$valid) {
            $message = 'Please enter valid grading weights between 0 and 100.';
            $messageType = 'error';
        } elseif (
            abs(array_sum($weights) - 100) > 0.001
        ) {
            $message = 'The four grading weights must total exactly 100%.';
            $messageType = 'error';
        } else {
            try {
                $check = $pdo->prepare(
                    "SELECT department_id
                     FROM departments
                     WHERE department_id = ?"
                );
                $check->execute([$departmentId]);

                if (!$check->fetch()) {
                    $message = 'Department not found.';
                    $messageType = 'error';
                } else {
                    $sql = "
                        INSERT INTO department_grading_weights (
                            department_id,
                            assignment_weight,
                            quiz_weight,
                            midterm_weight,
                            final_weight
                        )
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            assignment_weight = VALUES(assignment_weight),
                            quiz_weight = VALUES(quiz_weight),
                            midterm_weight = VALUES(midterm_weight),
                            final_weight = VALUES(final_weight)
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $departmentId,
                        $weights['assignment_weight'],
                        $weights['quiz_weight'],
                        $weights['midterm_weight'],
                        $weights['final_weight']
                    ]);

                    $message = 'Grading weights saved successfully.';
                }
            } catch (PDOException $e) {
                $message = 'Database error while saving grading weights.';
                $messageType = 'error';
            }
        }
    }
}

// Retrieve all departments and their grading weights
$sql = "
    SELECT
        d.department_id,
        d.department_name,
        COALESCE(w.assignment_weight, 10.00) AS assignment_weight,
        COALESCE(w.quiz_weight, 10.00) AS quiz_weight,
        COALESCE(w.midterm_weight, 30.00) AS midterm_weight,
        COALESCE(w.final_weight, 50.00) AS final_weight
    FROM departments d
    LEFT JOIN department_grading_weights w
        ON d.department_id = w.department_id
    ORDER BY d.department_name
";

$departments = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

function escapeHtml($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Grading Settings</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            color: #263b55;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
            background: #e5f7e9;
            color: #176b31;
        }

        .error {
            background: #fde8e8;
            color: #a11;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px 8px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #263b55;
            color: white;
        }

        input[type="number"] {
            width: 75px;
            padding: 8px;
        }

        button {
            background: #176b45;
            color: white;
            border: none;
            padding: 9px 14px;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background: #105536;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #176b45;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Department Grading Settings</h2>

    <p>
        Configure assessment weights for each department.
        All four weights must total 100%.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message <?= $messageType === 'error' ? 'error' : '' ?>">
            <?= escapeHtml($message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($departments)): ?>

        <p>No departments found. Please create a department first.</p>

    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Assignment (%)</th>
                    <th>Quiz (%)</th>
                    <th>Midterm (%)</th>
                    <th>Final (%)</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($departments as $department): ?>

                <tr>
                    <form method="POST">

                        <td>
                            <?= escapeHtml($department['department_name']) ?>
                        </td>

                        <td>
                            <input
                                type="number"
                                name="assignment_weight"
                                min="0"
                                max="100"
                                step="0.01"
                                value="<?= escapeHtml($department['assignment_weight']) ?>"
                                required
                            >
                        </td>

                        <td>
                            <input
                                type="number"
                                name="quiz_weight"
                                min="0"
                                max="100"
                                step="0.01"
                                value="<?= escapeHtml($department['quiz_weight']) ?>"
                                required
                            >
                        </td>

                        <td>
                            <input
                                type="number"
                                name="midterm_weight"
                                min="0"
                                max="100"
                                step="0.01"
                                value="<?= escapeHtml($department['midterm_weight']) ?>"
                                required
                            >
                        </td>

                        <td>
                            <input
                                type="number"
                                name="final_weight"
                                min="0"
                                max="100"
                                step="0.01"
                                value="<?= escapeHtml($department['final_weight']) ?>"
                                required
                            >
                        </td>

                        <td>
                            <input
                                type="hidden"
                                name="department_id"
                                value="<?= (int)$department['department_id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escapeHtml($_SESSION['grading_settings_token']) ?>"
                            >

                            <button type="submit">Save</button>
                        </td>

                    </form>
                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

    <?php endif; ?>

    <a class="back" href="../dashboard.php">
        Back to Dashboard
    </a>

</div>

</body>
</html>
