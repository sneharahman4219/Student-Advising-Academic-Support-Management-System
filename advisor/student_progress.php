<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['advisor']);
$selectedId = (int)($_GET['student'] ?? 0);
$stmt = $pdo->prepare("SELECT u.id, u.full_name, s.student_id, s.cgpa, s.credits_completed, d.department_name, d.degree_credit_requirement
    FROM advisor_assignments aa JOIN users u ON u.id=aa.student_user_id JOIN students s ON s.user_id=u.id
    JOIN departments d ON d.id=s.department_id WHERE aa.advisor_user_id=? ORDER BY u.full_name");
$stmt->execute([$user['id']]);
$students = $stmt->fetchAll();
$selected = null;
$records = [];
if ($selectedId) {
    $stmt = $pdo->prepare("SELECT u.id, u.full_name, s.student_id, s.cgpa, s.credits_completed, d.department_name, d.degree_credit_requirement
        FROM advisor_assignments aa JOIN users u ON u.id=aa.student_user_id JOIN students s ON s.user_id=u.id
        JOIN departments d ON d.id=s.department_id WHERE aa.advisor_user_id=? AND aa.student_user_id=? LIMIT 1");
    $stmt->execute([$user['id'], $selectedId]);
    $selected = $stmt->fetch() ?: null;
    if ($selected) {
        $stmt = $pdo->prepare("SELECT r.*, c.course_code, c.course_title, c.credit_hours, se.semester_name, se.academic_year
            FROM student_course_records r JOIN courses c ON c.id=r.course_id JOIN semesters se ON se.id=r.semester_id
            WHERE r.student_user_id=? ORDER BY se.academic_year DESC, se.id DESC, c.course_code");
        $stmt->execute([$selectedId]);
        $records = $stmt->fetchAll();
    }
}
page_title('Student Progress');
?>
<div class="page-heading"><div><div class="eyebrow">ADVISING</div><h1>Student progress</h1><p class="muted">Review academic performance and course history for students assigned to you.</p></div></div>
<?php if ($selected): $required = max(1, (int)$selected['degree_credit_requirement']); $completed = (float)$selected['credits_completed']; $progress = min(100, round(($completed / $required) * 100)); ?>
<section class="panel"><div class="panel-heading"><div><h2><?= e($selected['full_name']) ?></h2><p class="muted"><?= e($selected['student_id']) ?> · <?= e($selected['department_name']) ?></p></div><a class="button button-ghost button-small" href="student_progress.php">All students</a></div>
<div class="stats-grid"><div class="stat-card"><span>CGPA</span><strong><?= $selected['cgpa'] === null ? '—' : e(number_format((float)$selected['cgpa'], 2)) ?></strong></div><div class="stat-card"><span>Completed credits</span><strong><?= e(number_format($completed, 1)) ?></strong></div><div class="stat-card"><span>Degree progress</span><strong><?= e($progress) ?>%</strong></div></div>
<div class="progress-track"><div class="progress-fill" style="width:<?= e($progress) ?>%"></div></div><p class="hint">Progress target: <?= e($required) ?> credits. Confirm the programme requirement in the department settings.</p></section>
<section class="panel"><h2>Academic record</h2><div class="table-wrap"><table><thead><tr><th>Course</th><th>Credits</th><th>Semester</th><th>Marks</th><th>Grade</th><th>Point</th><th>Status</th></tr></thead><tbody><?php foreach ($records as $r): ?><tr><td><strong><?= e($r['course_code']) ?></strong><small class="table-sub"><?= e($r['course_title']) ?></small></td><td><?= e($r['credit_hours']) ?></td><td><?= e($r['semester_name'] . ' ' . $r['academic_year']) ?></td><td><?= $r['marks'] === null ? '—' : e(number_format((float)$r['marks'], 2)) ?></td><td><?= e($r['grade_letter'] ?: '—') ?></td><td><?= $r['grade_point'] === null ? '—' : e(number_format((float)$r['grade_point'], 2)) ?></td><td><span class="status-pill status-<?= e($r['result_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $r['result_status']))) ?></span></td></tr><?php endforeach; ?><?php if (!$records): ?><tr><td colspan="7" class="empty">No academic records available.</td></tr><?php endif; ?></tbody></table></div></section>
<?php elseif ($selectedId): ?><div class="alert alert-error">This student is not assigned to your advising account.</div><?php endif; ?>
<section class="panel"><h2>Assigned students</h2><div class="table-wrap"><table><thead><tr><th>Student</th><th>Department</th><th>CGPA</th><th>Credits completed</th><th>Action</th></tr></thead><tbody>
<?php foreach ($students as $s): ?><tr><td><?= e($s['full_name']) ?><small class="table-sub"><?= e($s['student_id']) ?></small></td><td><?= e($s['department_name']) ?></td><td><?= $s['cgpa'] === null ? '—' : e(number_format((float)$s['cgpa'], 2)) ?></td><td><?= e(number_format((float)$s['credits_completed'], 1)) ?> / <?= e($s['degree_credit_requirement']) ?></td><td><a class="text-link" href="student_progress.php?student=<?= (int)$s['id'] ?>">View progress</a></td></tr><?php endforeach; ?>
<?php if (!$students): ?><tr><td colspan="5" class="empty">No students are assigned to you yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
