<?php
$user = current_user();
$title = $GLOBALS['pageTitle'] ?? 'Student Advising System';
$role = $user['role'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123f35">
    <title><?= e($title) ?> | EWU Advising</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/student_advising_system/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="/student_advising_system/dashboard.php"><span class="brand-mark">EWU</span><span>Student Advising <small>Management System</small></span></a>
    <?php if ($user): ?>
    <div class="topbar-right"><span class="user-chip"><?= e($user['full_name']) ?> · <?= e(ucfirst($role)) ?></span>
        <form method="post" action="/student_advising_system/logout.php" class="inline-form"><?= csrf_field() ?><button class="button button-ghost button-small" type="submit">Log out</button></form>
    </div>
    <?php endif; ?>
</header>
<?php if ($user): ?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-label">WORKSPACE</div>
        <a href="/student_advising_system/dashboard.php">Overview</a>
        <?php if ($role === 'admin'): ?>
            <div class="sidebar-label">ADMINISTRATION</div>
            <a href="/student_advising_system/admin/users.php">Users</a>
            <a href="/student_advising_system/admin/departments.php">Departments</a>
            <a href="/student_advising_system/admin/courses.php">Courses</a>
            <a href="/student_advising_system/admin/prerequisites.php">Course Prerequisites</a>
            <a href="/student_advising_system/admin/semesters.php">Semesters</a>
            <a href="/student_advising_system/admin/assignments.php">Advisor Assignments</a>
            <div class="sidebar-label">ACADEMIC RECORDS</div>
            <a href="/student_advising_system/admin/grading_scale.php">Grading Scale</a>
            <a href="/student_advising_system/admin/academic_records.php">Academic Records</a>
            <div class="sidebar-label">OVERSIGHT</div>
            <a href="/student_advising_system/admin/audit_logs.php">Audit Log</a>
        <?php elseif ($role === 'advisor'): ?>
            <div class="sidebar-label">ADVISING</div>
            <a href="/student_advising_system/advisor/appointments.php">Appointments</a>
            <a href="/student_advising_system/advisor/student_progress.php">Student Progress</a>
            <a href="/student_advising_system/advisor/recommendations.php">Course Recommendations</a>
            <a href="/student_advising_system/advisor/course_plans.php">Semester Study Plans</a>
        <?php elseif ($role === 'student'): ?>
            <div class="sidebar-label">MY ADVISING</div>
            <a href="/student_advising_system/student/academic_records.php">Academic Progress</a>
            <a href="/student_advising_system/student/appointments.php">My Appointments</a>
            <a href="/student_advising_system/student/recommendations.php">Course Recommendations</a>
            <a href="/student_advising_system/student/course_plans.php">My Semester Plans</a>
        <?php endif; ?>
    </aside>
    <main class="main-content">
<?php else: ?>
<main class="auth-main">
<?php endif; ?>
<?php if ($success = flash('success')): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error = flash('error')): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
