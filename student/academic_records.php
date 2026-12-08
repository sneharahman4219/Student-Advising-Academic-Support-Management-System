<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
$stmt = $pdo->prepare('SELECT s.cgpa, s.credits_completed, d.degree_credit_requirement, d.department_name FROM students s JOIN departments d ON d.id=s.department_id WHERE s.user_id=?');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch() ?: ['cgpa' => null, 'credits_completed' => 0, 'degree_credit_requirement' => 140, 'department_name' => ''];
$required = max(1, (int)$profile['degree_credit_requirement']);
$completed = (float)$profile['credits_completed'];
$progress = min(100, round(($completed / $required) * 100));
$stmt = $pdo->prepare("SELECT r.*, c.course_code, c.course_title, c.credit_hours, se.semester_name, se.academic_year
    FROM student_course_records r JOIN courses c ON c.id=r.course_id JOIN semesters se ON se.id=r.semester_id
    WHERE r.student_user_id=? ORDER BY se.academic_year DESC, se.id DESC, c.course_code");
$stmt->execute([$user['id']]);
$records = $stmt->fetchAll();
page_title('Academic Progress');
?>
<div class="page-heading"><div><div class="eyebrow">MY ACADEMICS</div><h1>Academic progress</h1><p class="muted">Your recorded results, CGPA, and earned credits in one place.</p></div></div>
<div class="stats-grid">
    <div class="stat-card"><span>Current CGPA</span><strong><?= $profile['cgpa'] === null ? '—' : e(number_format((float)$profile['cgpa'], 2)) ?></strong><small>Calculated from graded course records</small></div>
    <div class="stat-card"><span>Completed credits</span><strong><?= e(number_format($completed, 1)) ?></strong><small>Credits from passed courses</small></div>
    <div class="stat-card"><span>Degree credit target</span><strong><?= e($required) ?></strong><small><?= e($profile['department_name']) ?> programme setting</small></div>
</div>
<section class="panel"><div class="panel-heading"><h2>Degree progress</h2><strong><?= e($progress) ?>%</strong></div><div class="progress-track"><div class="progress-fill" style="width:<?= e($progress) ?>%"></div></div><p class="hint"><?= e(number_format($completed, 1)) ?> of <?= e($required) ?> required credits completed. The target is configured by the administrator and should match the approved programme curriculum.</p></section>
<section class="panel"><h2>Academic transcript</h2><div class="table-wrap"><table><thead><tr><th>Course</th><th>Credits</th><th>Semester</th><th>Marks</th><th>Grade</th><th>Grade point</th><th>Status</th></tr></thead><tbody>
<?php foreach ($records as $r): ?><tr><td><strong><?= e($r['course_code']) ?></strong><small class="table-sub"><?= e($r['course_title']) ?></small></td><td><?= e($r['credit_hours']) ?></td><td><?= e($r['semester_name'] . ' ' . $r['academic_year']) ?></td><td><?= $r['marks'] === null ? '—' : e(number_format((float)$r['marks'], 2)) ?></td><td><?= e($r['grade_letter'] ?: '—') ?></td><td><?= $r['grade_point'] === null ? '—' : e(number_format((float)$r['grade_point'], 2)) ?></td><td><span class="status-pill status-<?= e($r['result_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $r['result_status']))) ?></span></td></tr><?php endforeach; ?>
<?php if (!$records): ?><tr><td colspan="7" class="empty">No academic records have been entered for your account yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
