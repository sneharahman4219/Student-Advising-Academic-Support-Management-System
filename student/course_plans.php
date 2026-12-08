<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $planId = (int)($_POST['plan_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['accepted', 'declined'], true)) {
        $stmt = $pdo->prepare("UPDATE course_plans SET status=? WHERE id=? AND student_user_id=? AND status='published'");
        $stmt->execute([$status, $planId, $user['id']]);
        if ($stmt->rowCount()) {
            record_audit_log('UPDATE', 'course_plan', $planId, 'Student responded to the semester plan: ' . $status . '.');
            flash('success', 'Your response to the semester plan has been saved.');
        } else {
            flash('error', 'This plan is no longer awaiting your response.');
        }
    }
    redirect('course_plans.php');
}
$stmt = $pdo->prepare("SELECT p.*, u.full_name AS advisor_name, se.semester_name, se.academic_year,
    GROUP_CONCAT(CONCAT(c.course_code, ' — ', c.course_title) ORDER BY pi.sequence_no SEPARATOR '||') AS courses,
    GROUP_CONCAT(c.credit_hours ORDER BY pi.sequence_no SEPARATOR ',') AS credits,
    SUM(c.credit_hours) AS total_credits
    FROM course_plans p JOIN users u ON u.id=p.advisor_user_id JOIN semesters se ON se.id=p.semester_id
    LEFT JOIN course_plan_items pi ON pi.plan_id=p.id LEFT JOIN courses c ON c.id=pi.course_id
    WHERE p.student_user_id=? GROUP BY p.id ORDER BY p.created_at DESC");
$stmt->execute([$user['id']]);
$plans = $stmt->fetchAll();
page_title('My Semester Plans');
?>
<div class="page-heading"><div><div class="eyebrow">MY ADVISING</div><h1>My semester plans</h1><p class="muted">Review your advisor's suggested course load and respond to each plan.</p></div></div>
<?php foreach ($plans as $p): $courseNames = $p['courses'] ? explode('||', $p['courses']) : []; $courseCredits = $p['credits'] ? explode(',', $p['credits']) : []; ?>
<section class="panel plan-card">
    <div class="panel-heading"><div><div class="eyebrow"><?= e($p['semester_name'] . ' ' . $p['academic_year']) ?></div><h2><?= e($p['plan_title']) ?></h2></div><span class="status-pill status-<?= e($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></div>
    <p class="muted">Prepared by <?= e($p['advisor_name']) ?> · <?= e(number_format((float)$p['total_credits'], 1)) ?> total credits</p>
    <div class="plan-course-list">
    <?php foreach ($courseNames as $i => $courseName): ?><div class="plan-course"><span class="plan-course-number"><?= $i + 1 ?></span><strong><?= e($courseName) ?></strong><span><?= e($courseCredits[$i] ?? '') ?> credits</span></div><?php endforeach; ?>
    </div>
    <?php if ($p['advisor_note']): ?><div class="advisor-note"><strong>Advisor guidance</strong><p><?= nl2br(e($p['advisor_note'])) ?></p></div><?php endif; ?>
    <?php if ($p['status'] === 'published'): ?><form method="post" class="inline-actions"><?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>"><button class="button button-primary button-small" name="status" value="accepted">Accept plan</button><button class="button button-ghost button-small" name="status" value="declined">Decline</button></form><?php endif; ?>
</section>
<?php endforeach; ?>
<?php if (!$plans): ?><section class="panel empty-state"><h2>No semester plan yet</h2><p class="muted">Your advisor has not published a study plan for you. You can request an advising appointment to discuss your next semester.</p><a class="button button-primary" href="appointments.php">Request an appointment</a></section><?php endif; ?>
<?php page_footer(); ?>
