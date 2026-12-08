<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
page_title('Dashboard');
function stat_card(string $label, string $value, string $hint, string $icon = '•'): void {
    echo '<div class="stat-card"><div class="stat-top"><span>' . e($label) . '</span><span class="stat-icon">' . e($icon) . '</span></div><strong>' . e($value) . '</strong><small>' . e($hint) . '</small></div>';
}
?>
<div class="welcome-banner"><div><div class="eyebrow">EAST WEST UNIVERSITY · ACADEMIC ADVISING</div><h1>Welcome back, <?= e($user['full_name']) ?></h1><p>One connected workspace for academic guidance, student progress, and semester planning.</p></div><span class="role-pill"><?= e(ucfirst($user['role'])) ?> workspace</span></div>
<?php if ($user['role'] === 'admin'): ?>
    <?php
    $students = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $advisors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='advisor'")->fetchColumn();
    $appointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
    $plans = (int)$pdo->query('SELECT COUNT(*) FROM course_plans')->fetchColumn();
    $records = (int)$pdo->query('SELECT COUNT(*) FROM student_course_records')->fetchColumn();
    $courses = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
    ?>
    <div class="stats-grid">
        <?php stat_card('Students', (string)$students, 'Registered student accounts', 'S'); ?>
        <?php stat_card('Advisors', (string)$advisors, 'Academic advisor accounts', 'A'); ?>
        <?php stat_card('Pending appointments', (string)$appointments, 'Requests awaiting review', 'P'); ?>
        <?php stat_card('Semester plans', (string)$plans, 'Personalized study plans', '↗'); ?>
        <?php stat_card('Academic records', (string)$records, 'Course results recorded', 'G'); ?>
        <?php stat_card('Courses', (string)$courses, 'Academic catalog', 'C'); ?>
    </div>
    <section class="panel"><div class="panel-heading"><h2>Administration centre</h2><span class="subtle-label">SYSTEM CONTROL</span></div><div class="quick-grid">
        <a class="quick-link" href="admin/users.php">Manage users <span>→</span></a>
        <a class="quick-link" href="admin/departments.php">Departments & degree credits <span>→</span></a>
        <a class="quick-link" href="admin/courses.php">Manage courses <span>→</span></a>
        <a class="quick-link" href="admin/prerequisites.php">Course prerequisites <span>→</span></a>
        <a class="quick-link" href="admin/assignments.php">Assign advisors <span>→</span></a>
        <a class="quick-link" href="admin/academic_records.php">Record marks & grades <span>→</span></a>
        <a class="quick-link" href="admin/grading_scale.php">Configure grading scale <span>→</span></a>
        <a class="quick-link" href="admin/audit_logs.php">View audit log <span>→</span></a>
    </div></section>
<?php elseif ($user['role'] === 'advisor'): ?>
    <?php
    $q = $pdo->prepare('SELECT COUNT(*) FROM advisor_assignments WHERE advisor_user_id=?'); $q->execute([$user['id']]); $assigned = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE advisor_user_id=? AND status='pending'"); $q->execute([$user['id']]); $pending = (int)$q->fetchColumn();
    $q = $pdo->prepare('SELECT COUNT(*) FROM course_recommendations WHERE advisor_user_id=?'); $q->execute([$user['id']]); $recs = (int)$q->fetchColumn();
    $q = $pdo->prepare('SELECT COUNT(*) FROM course_plans WHERE advisor_user_id=?'); $q->execute([$user['id']]); $plans = (int)$q->fetchColumn();
    $q = $pdo->prepare('SELECT AVG(s.cgpa) FROM advisor_assignments aa JOIN students s ON s.user_id=aa.student_user_id WHERE aa.advisor_user_id=?'); $q->execute([$user['id']]); $averageCgpa = $q->fetchColumn();
    ?>
    <div class="stats-grid">
        <?php stat_card('Assigned students', (string)$assigned, 'Students under your guidance', 'S'); ?>
        <?php stat_card('Pending requests', (string)$pending, 'Appointments awaiting review', 'P'); ?>
        <?php stat_card('Course recommendations', (string)$recs, 'Individual course suggestions', 'C'); ?>
        <?php stat_card('Semester plans', (string)$plans, 'Personalized plans published', '↗'); ?>
        <?php stat_card('Average student CGPA', $averageCgpa === null ? '—' : number_format((float)$averageCgpa, 2), 'Across your assigned students', 'G'); ?>
    </div>
    <section class="panel"><div class="panel-heading"><h2>Advisor workspace</h2><span class="subtle-label">STUDENT SUCCESS</span></div><p class="muted">Review appointments, understand student progress, and guide each student with a structured course plan.</p><div class="quick-grid">
        <a class="quick-link" href="advisor/appointments.php">Review appointments <span>→</span></a>
        <a class="quick-link" href="advisor/student_progress.php">Explore student progress <span>→</span></a>
        <a class="quick-link" href="advisor/recommendations.php">Course recommendations <span>→</span></a>
        <a class="quick-link" href="advisor/course_plans.php">Create semester study plan <span>→</span></a>
    </div></section>
<?php else: ?>
    <?php
    $q = $pdo->prepare('SELECT s.cgpa,s.credits_completed,d.degree_credit_requirement,d.department_name FROM students s JOIN departments d ON d.id=s.department_id WHERE s.user_id=?'); $q->execute([$user['id']]); $academic = $q->fetch() ?: ['cgpa'=>null,'credits_completed'=>0,'degree_credit_requirement'=>140,'department_name'=>''];
    $q = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE student_user_id=?'); $q->execute([$user['id']]); $appointments = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM course_recommendations WHERE student_user_id=? AND status='recommended'"); $q->execute([$user['id']]); $recs = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM course_plans WHERE student_user_id=? AND status='published'"); $q->execute([$user['id']]); $plans = (int)$q->fetchColumn();
    $q = $pdo->prepare('SELECT u.full_name FROM advisor_assignments aa JOIN users u ON u.id=aa.advisor_user_id WHERE aa.student_user_id=? LIMIT 1'); $q->execute([$user['id']]); $advisor = $q->fetchColumn() ?: 'Not assigned yet';
    $required = max(1, (int)$academic['degree_credit_requirement']); $completed = (float)$academic['credits_completed']; $progress = min(100, round(($completed / $required) * 100));
    ?>
    <div class="stats-grid">
        <?php stat_card('Current CGPA', $academic['cgpa'] === null ? '—' : number_format((float)$academic['cgpa'], 2), 'Based on recorded course results', 'G'); ?>
        <?php stat_card('Credits completed', number_format($completed, 1), 'Out of ' . $required . ' required credits', 'C'); ?>
        <?php stat_card('New recommendations', (string)$recs, 'Individual courses to review', 'R'); ?>
        <?php stat_card('New semester plans', (string)$plans, 'Plans awaiting your response', '↗'); ?>
        <?php stat_card('My appointments', (string)$appointments, 'Your advising requests', 'A'); ?>
        <?php stat_card('Assigned advisor', (string)$advisor, 'Your academic advisor', '★'); ?>
    </div>
    <section class="panel"><div class="panel-heading"><h2>Your academic journey</h2><strong><?= e($progress) ?>%</strong></div><div class="progress-track"><div class="progress-fill" style="width:<?= e($progress) ?>%"></div></div><p class="hint"><?= e(number_format($completed, 1)) ?> of <?= e($required) ?> degree credits completed. Visit Academic Progress to view your transcript and course results.</p></section>
    <section class="panel"><div class="panel-heading"><h2>Student workspace</h2><span class="subtle-label">YOUR NEXT STEP</span></div><div class="quick-grid">
        <a class="quick-link" href="student/academic_records.php">View academic progress <span>→</span></a>
        <a class="quick-link" href="student/course_plans.php">Review semester plan <span>→</span></a>
        <a class="quick-link" href="student/appointments.php">Book an appointment <span>→</span></a>
        <a class="quick-link" href="student/recommendations.php">View recommendations <span>→</span></a>
    </div></section>
<?php endif; ?>
<?php page_footer(); ?>
