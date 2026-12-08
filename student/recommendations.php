<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = $_POST['status'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if (in_array($status, ['accepted', 'declined'], true)) {
        $stmt = $pdo->prepare("UPDATE course_recommendations SET status=? WHERE id=? AND student_user_id=? AND status='recommended'");
        $stmt->execute([$status, $id, $user['id']]);
        if ($stmt->rowCount()) {
            record_audit_log('UPDATE', 'course_recommendation', $id, 'Student responded to an individual course recommendation: ' . $status . '.');
            flash('success', 'Your response has been saved.');
        } else {
            flash('error', 'This recommendation is no longer awaiting a response.');
        }
    }
    redirect('recommendations.php');
}
$stmt = $pdo->prepare('SELECT cr.*,c.course_code,c.course_title,c.credit_hours,se.semester_name,se.academic_year,u.full_name AS advisor_name FROM course_recommendations cr JOIN courses c ON c.id=cr.course_id JOIN semesters se ON se.id=cr.semester_id JOIN users u ON u.id=cr.advisor_user_id WHERE cr.student_user_id=? ORDER BY cr.created_at DESC');
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
page_title('Course Recommendations');
?>
<div class="page-heading"><div><div class="eyebrow">MY ADVISING</div><h1>Course recommendations</h1><p class="muted">Review individual courses recommended by your academic advisor.</p></div></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Course</th><th>Credits</th><th>Semester</th><th>Advisor</th><th>Note</th><th>Status / response</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['course_code']) ?></strong><small class="table-sub"><?= e($r['course_title']) ?></small></td><td><?= e($r['credit_hours']) ?></td><td><?= e($r['semester_name'] . ' ' . $r['academic_year']) ?></td><td><?= e($r['advisor_name']) ?></td><td><?= e($r['recommendation_note']) ?></td><td><?php if ($r['status'] === 'recommended'): ?><form method="post" class="inline-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="button button-small button-primary" name="status" value="accepted">Accept</button><button class="button button-small button-ghost" name="status" value="declined">Decline</button></form><?php else: ?><span class="status-pill status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">No course recommendations yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
