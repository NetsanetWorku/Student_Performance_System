<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token. Refresh and try again.');
}

try {
    // Retrieve enrollments with grades, attendance, and student details.
    $sql = '
        SELECT
            e.enrollment_id,
            s.user_id,
            s.full_name,
            g.assignment_score,
            g.quiz_score,
            g.midterm_score,
            g.final_score,
            a.total_classes,
            a.attended_classes,
            c.course_name
        FROM enrollments e
        INNER JOIN students s
            ON e.student_id = s.student_id
        INNER JOIN courses c
            ON e.course_id = c.course_id
        INNER JOIN grades g
            ON e.enrollment_id = g.enrollment_id
        INNER JOIN attendance a
            ON e.enrollment_id = a.enrollment_id
        ORDER BY e.enrollment_id
    ';

    $records = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    if (!$records) {
        header(
            'Location: index.php?error=' .
            urlencode('No enrollments have both grade and attendance records.')
        );
        exit;
    }

    $pdo->beginTransaction();

    $insertPrediction = $pdo->prepare(
        'INSERT INTO predictions
         (enrollment_id, predicted_score, performance_level,
          risk_level, model_version)
         VALUES (?, ?, ?, ?, ?)'
    );

    $insertRecommendation = $pdo->prepare(
        'INSERT INTO recommendations
         (prediction_id, recommendation_text)
         VALUES (?, ?)'
    );

    // Check for an existing notification for this student and prediction.
    $checkNotification = $pdo->prepare(
        'SELECT notification_id
         FROM notifications
         WHERE title = ?
           AND message LIKE ?
           AND target_role = ?
           AND recipient_user_id = ?
         LIMIT 1'
    );

    // Save notification for the correct student and enrollment.
    $insertNotification = $pdo->prepare(
        'INSERT INTO notifications
         (
            title,
            message,
            notification_type,
            target_role,
            recipient_user_id,
            source_enrollment_id
         )
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $generated = 0;
    $notificationsGenerated = 0;

    foreach ($records as $record) {

        $assignment = (float)$record['assignment_score'];
        $quiz = (float)$record['quiz_score'];
        $midterm = (float)$record['midterm_score'];

        $final = $record['final_score'] === null
            ? null
            : (float)$record['final_score'];

        $totalClasses = (int)$record['total_classes'];
        $attendedClasses = (int)$record['attended_classes'];

        // Calculate attendance percentage.
        $attendance = $totalClasses > 0
            ? ($attendedClasses / $totalClasses) * 100
            : 0;

        // Calculate coursework contribution.
        $coursework =
            ($assignment * 0.10) +
            ($quiz * 0.10) +
            ($midterm * 0.30);

        // Use actual final result if available.
        // Otherwise estimate the final score from coursework.
        if ($final !== null) {
            $predictedScore = $coursework + ($final * 0.50);
        } else {
            $predictedScore = $coursework / 0.50;
        }

        $predictedScore = round(
            max(0, min(100, $predictedScore)),
            2
        );

        // Determine academic performance.
        if ($predictedScore >= 85) {
            $performance = 'Excellent';
        } elseif ($predictedScore >= 70) {
            $performance = 'Good';
        } elseif ($predictedScore >= 50) {
            $performance = 'Satisfactory';
        } else {
            $performance = 'Poor';
        }

        // Determine academic risk.
        if ($predictedScore < 50 || $attendance < 60) {
            $risk = 'High';
        } elseif ($predictedScore < 60 || $attendance < 75) {
            $risk = 'Medium';
        } else {
            $risk = 'Low';
        }

        // Save prediction.
        $insertPrediction->execute([
            (int)$record['enrollment_id'],
            $predictedScore,
            $performance,
            $risk,
            'weighted-v1'
        ]);

        $predictionId = (int)$pdo->lastInsertId();

        // Generate recommendations.
        $recommendations = [];

        if ($predictedScore < 50) {
            $recommendations[] =
                'High academic support is recommended. Arrange individual tutoring and regular progress monitoring.';
        } elseif ($predictedScore < 60) {
            $recommendations[] =
                'Create a structured study plan and provide additional academic support.';
        } elseif ($predictedScore < 70) {
            $recommendations[] =
                'Encourage regular revision, practice exercises, and consultation with the course teacher.';
        } else {
            $recommendations[] =
                'Maintain the current study habits and continue improving academic performance.';
        }

        if ($attendance < 60) {
            $recommendations[] =
                'Attendance is critically low. Contact the student and develop an attendance improvement plan.';
        } elseif ($attendance < 75) {
            $recommendations[] =
                'Improve class attendance and avoid unnecessary absences.';
        }

        if ($final === null) {
            $recommendations[] =
                'Final examination result is pending. This score is an estimate based on coursework, not a confirmed final result.';
        }

        foreach ($recommendations as $recommendation) {
            $insertRecommendation->execute([
                $predictionId,
                $recommendation
            ]);
        }

        // Automatically notify students with High or Medium risk.
        if (in_array($risk, ['High', 'Medium'], true)) {

            $studentUserId = (int)$record['user_id'];
            $studentName = (string)$record['full_name'];
            $courseName = (string)$record['course_name'];
            $enrollmentId = (int)$record['enrollment_id'];

            if ($studentUserId <= 0) {
                throw new RuntimeException(
                    'Invalid student user ID for enrollment #' . $enrollmentId
                );
            }

            $title = $risk === 'High'
                ? 'High Academic Risk Alert'
                : 'Medium Academic Risk Alert';

            $notificationType = $risk === 'High'
                ? 'High Risk'
                : 'Medium Risk';

            $notificationMessage =
                'Hello ' . $studentName . ', your academic performance '
                . 'prediction for ' . $courseName
                . ' is ' . number_format($predictedScore, 2)
                . '/100. Your risk level is ' . $risk
                . '. Your attendance is '
                . number_format($attendance, 2)
                . '%. Please review your academic recommendations. '
                . 'Prediction reference: #' . $predictionId;

            // Avoid duplicate notification for the same student and prediction.
            $checkNotification->execute([
                $title,
                '%Prediction reference: #' . $predictionId . '%',
                'student',
                $studentUserId
            ]);

            if (!$checkNotification->fetchColumn()) {

                $insertNotification->execute([
                    $title,
                    $notificationMessage,
                    $notificationType,
                    'student',
                    $studentUserId,
                    $enrollmentId
                ]);

                $notificationsGenerated++;
            }
        }

        $generated++;
    }

    $pdo->commit();

    header(
        'Location: index.php?generated=' . $generated
        . '&notifications=' . $notificationsGenerated
    );
    exit;

} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($exception->getMessage());

    header(
        'Location: index.php?error=' .
        urlencode('Prediction generation failed. Check the PHP error log.')
    );
    exit;
}
