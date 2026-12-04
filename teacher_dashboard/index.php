<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role(['teacher']);

$pdo = getPDO();

$userId = (int)$_SESSION['user_id'];

// Find the logged-in teacher
$teacherStmt = $pdo->prepare(
    "SELECT teacher_id, full_name
     FROM teachers
     WHERE user_id = ?"
);
$teacherStmt->execute([$userId]);
$teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    exit('Teacher profile not found. Please contact the administrator.');
}

$teacherId = (int)$teacher['teacher_id'];

// Retrieve students in this teacher's assigned courses
$sql = "
    SELECT
        s.student_id,
        s.full_name AS student_name,
        c.course_code,
        c.course_name,
        e.academic_year,
        e.semester,

        g.assignment_score,
        g.quiz_score,
        g.midterm_score,
        g.final_score,

        w.assignment_weight,
        w.quiz_weight,
        w.midterm_weight,
        w.final_weight

    FROM teacher_course_assignments tca

    INNER JOIN courses c
        ON tca.course_id = c.course_id

    INNER JOIN departments d
        ON c.department_id = d.department_id

    INNER JOIN enrollments e
        ON e.course_id = c.course_id
        AND e.academic_year = tca.academic_year
        AND e.semester = tca.semester

    INNER JOIN students s
        ON e.student_id = s.student_id

    LEFT JOIN grades g
        ON e.enrollment_id = g.enrollment_id

    LEFT JOIN department_grading_weights w
        ON d.department_id = w.department_id

    WHERE tca.teacher_id = ?

    ORDER BY c.course_name, s.full_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$teacherId]);

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$totalStudents = count($records);
$completedCount = 0;
$scoreSum = 0.0;

foreach ($records as $record) {
    if ($record['final_score'] !== null &&
        $record['assignment_score'] !== null &&
        $record['quiz_score'] !== null &&
        $record['midterm_score'] !== null) {

        $assignmentWeight = (float)($record['assignment_weight'] ?? 10);
        $quizWeight = (float)($record['quiz_weight'] ?? 10);
        $midtermWeight = (float)($record['midterm_weight'] ?? 30);
        $finalWeight = (float)($record['final_weight'] ?? 50);

        $totalWeight = $assignmentWeight
            + $quizWeight
            + $midtermWeight
            + $finalWeight;

        if (abs($totalWeight - 100) < 0.001) {
            $score =
                ((float)$record['assignment_score'] * $assignmentWeight / 100) +
                ((float)$record['quiz_score'] * $quizWeight / 100) +
                ((float)$record['midterm_score'] * $midtermWeight / 100) +
                ((float)$record['final_score'] * $finalWeight / 100);

            $completedCount++;
            $scoreSum += $score;
        }
    }
}

$averageScore = $completedCount > 0
    ? $scoreSum / $completedCount
    : null;
    $performanceCounts = [
    'Excellent' => 0,
    'Very Good' => 0,
    'Good' => 0,
    'Satisfactory' => 0,
    'Poor' => 0
];

foreach ($records as $record) {
    if ($record['final_score'] === null) {
        continue;
    }

    $aw = (float)($record['assignment_weight'] ?? 10);
    $qw = (float)($record['quiz_weight'] ?? 10);
    $mw = (float)($record['midterm_weight'] ?? 30);
    $fw = (float)($record['final_weight'] ?? 50);

    if (abs(($aw + $qw + $mw + $fw) - 100) >= 0.001) {
        continue;
    }

    $score =
        (float)$record['assignment_score'] * $aw / 100 +
        (float)$record['quiz_score'] * $qw / 100 +
        (float)$record['midterm_score'] * $mw / 100 +
        (float)$record['final_score'] * $fw / 100;

    if ($score >= 90) {
        $performanceCounts['Excellent']++;
    } elseif ($score >= 80) {
        $performanceCounts['Very Good']++;
    } elseif ($score >= 70) {
        $performanceCounts['Good']++;
    } elseif ($score >= 60) {
        $performanceCounts['Satisfactory']++;
    } else {
        $performanceCounts['Poor']++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Teacher Performance Dashboard</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            color: #263b55;
        }

        .summary {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .card {
            background: #eef3f8;
            padding: 18px;
            border-radius: 6px;
            min-width: 180px;
        }

        .card h3 {
            margin: 0 0 10px;
            color: #263b55;
        }

        .card p {
            font-size: 22px;
            font-weight: bold;
            margin: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 11px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #263b55;
            color: white;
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

    <h2>Teacher Academic Performance Dashboard</h2>

    <p>
        Welcome, <strong><?= h($teacher['full_name']) ?></strong>
    </p>

    <div class="summary">

        <div class="card">
            <h3>Enrolled Students</h3>
            <p><?= $totalStudents ?></p>
        </div>

        <div class="card">
            <h3>Completed Grade Records</h3>
            <p><?= $completedCount ?></p>
        </div>

        <div class="card">
            <h3>Average Performance</h3>
            <p>
                <?= $averageScore !== null
                    ? number_format($averageScore, 2) . '%'
                    : 'N/A' ?>
            </p>
        </div>

    </div>

    <h3>Student Academic Performance</h3>
    <h3>Performance Classification Summary</h3>

<div class="summary">
    <?php foreach ($performanceCounts as $level => $count): ?>
        <div class="card">
            <h3><?= h($level) ?></h3>
            <p><?= $count ?></p>
        </div>
    <?php endforeach; ?>
</div>

    <?php if (empty($records)): ?>

        <p>No students found in your assigned courses.</p>

    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Academic Year</th>
                    <th>Semester</th>
                    <th>Grading Weights</th>
                    <th>Weighted Score</th>
                    <th>Performance Level</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($records as $record): ?>

                <?php
                $score = null;

                if (
                    $record['final_score'] !== null &&
                    $record['assignment_score'] !== null &&
                    $record['quiz_score'] !== null &&
                    $record['midterm_score'] !== null
                ) {
                    $aw = (float)($record['assignment_weight'] ?? 10);
                    $qw = (float)($record['quiz_weight'] ?? 10);
                    $mw = (float)($record['midterm_weight'] ?? 30);
                    $fw = (float)($record['final_weight'] ?? 50);

                    if (abs(($aw + $qw + $mw + $fw) - 100) < 0.001) {
                        $score =
                            (float)$record['assignment_score'] * $aw / 100 +
                            (float)$record['quiz_score'] * $qw / 100 +
                            (float)$record['midterm_score'] * $mw / 100 +
                            (float)$record['final_score'] * $fw / 100;
                    }
                }
                $performanceLevel = 'Not Available';

                if ($score !== null) {
                    if ($score >= 90) {
                        $performanceLevel = 'Excellent';
                    } elseif ($score >= 80) {
                        $performanceLevel = 'Very Good';
                    } elseif ($score >= 70) {
                        $performanceLevel = 'Good';
                    } elseif ($score >= 60) {
                        $performanceLevel = 'Satisfactory';
                    } else {
                        $performanceLevel = 'Poor';
                    }
                }
                ?>

                <tr>
                    <td><?= h($record['student_name']) ?></td>

                    <td>
                        <?= h($record['course_code']) ?>
                        - <?= h($record['course_name']) ?>
                    </td>

                    <td><?= h($record['academic_year']) ?></td>

                    <td><?= h($record['semester']) ?></td>

                    <td>
                        Assignment: <?= h($record['assignment_weight'] ?? 10) ?>%<br>
                        Quiz: <?= h($record['quiz_weight'] ?? 10) ?>%<br>
                        Midterm: <?= h($record['midterm_weight'] ?? 30) ?>%<br>
                        Final: <?= h($record['final_weight'] ?? 50) ?>%
                    </td>

                    <td>
                        <?= $score !== null
                            ? number_format($score, 2) . '%'
                            : 'N/A' ?>
                    </td>
                    <td>
                        <?= h($performanceLevel) ?>
                    </td>

                    <td>
                        <?= $score !== null
                            ? 'Grades complete'
                            : 'Grades incomplete' ?>
                    </td>
                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

    <?php endif; ?>

    <a class="back" href="../dashboard.php">
        Back to Dashboard
    </a>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<h3>Student Performance Distribution</h3>

<div style="width: 100%; max-width: 750px; margin: 20px auto;">
    <canvas id="performanceChart"></canvas>
</div>

<script>
const performanceLabels = [
    'Excellent',
    'Very Good',
    'Good',
    'Satisfactory',
    'Poor'
];

const performanceData = [
    <?= (int)$performanceCounts['Excellent'] ?>,
    <?= (int)$performanceCounts['Very Good'] ?>,
    <?= (int)$performanceCounts['Good'] ?>,
    <?= (int)$performanceCounts['Satisfactory'] ?>,
    <?= (int)$performanceCounts['Poor'] ?>
];

new Chart(document.getElementById('performanceChart'), {
    type: 'bar',

    data: {
        labels: performanceLabels,
        datasets: [{
            label: 'Number of Students',
            data: performanceData,
            borderWidth: 1
        }]
    },

    options: {
        responsive: true,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                },
                title: {
                    display: true,
                    text: 'Number of Students'
                }
            },

            x: {
                title: {
                    display: true,
                    text: 'Performance Level'
                }
            }
        }
    }
});
</script>
</body>


</body>
</html>
