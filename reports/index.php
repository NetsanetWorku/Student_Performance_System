<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$pageTitle = 'Reports Management';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-5">
    <h2>Reports Management</h2>
    <p>Generate and review academic reports.</p>

    <div class="row mt-4">

        <div class="col-md-4 mb-3">
            <div class="card p-3">
                <h5>Student Reports</h5>
                <p>View individual student academic records.</p>
                <a href="student_report.php"
                   class="btn btn-primary">Open Student Reports</a>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card p-3">
                <h5>Course Reports</h5>
                <p>Review course enrollment and grades.</p>
                <a href="course_report.php"
                   class="btn btn-primary">Open Course Reports</a>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card p-3">
                <h5>Performance Reports</h5>
                <p>Review academic performance predictions.</p>
                <a href="performance_report.php"
                   class="btn btn-primary">Open Performance Reports</a>
            </div>
        </div>

    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>
</div>

</body>
</html>
