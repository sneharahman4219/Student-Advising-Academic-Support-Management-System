<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['advisor']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? 'save';
        if ($action === 'delete') {
            $planId = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM course_plans WHERE id=? AND advisor_user_id=? AND status='published'");
            $stmt->execute([$planId, $user['id']]);
            if (!$stmt->rowCount()) throw new RuntimeException('Only your published plans can be removed. Accepted or declined plans are retained for history.');
            record_audit_log('DELETE', 'course_plan', $planId, 'Deleted a published semester plan.');
            flash('success', 'Semester plan deleted.');
            redirect('course_plans.php');
        }

        $studentId = (int)($_POST['student_user_id'] ?? 0);
        $semesterId = (int)($_POST['semester_id'] ?? 0);
        $title = trim($_POST['plan_title'] ?? '');
        $note = trim($_POST['advisor_note'] ?? '');
        $courseIds = $_POST['course_ids'] ?? [];
        if (!is_array($courseIds)) $courseIds = [];
        $courseIds = array_values(array_unique(array_filter(array_map('intval', $courseIds))));
        if (!$studentId || !$semesterId || count($courseIds) < 1) throw new RuntimeException('Select a student, semester, and at least one course.');
        $assigned = $pdo->prepare('SELECT COUNT(*) FROM advisor_assignments WHERE student_user_id=? AND advisor_user_id=?');
        $assigned->execute([$studentId, $user['id']]);
        if (!(int)$assigned->fetchColumn()) throw new RuntimeException('You can only prepare plans for students assigned to you.');

        $courseLookup = $pdo->prepare('SELECT course_code, course_title, credit_hours FROM courses WHERE id=?');
        $totalCredits = 0.0;
        foreach ($courseIds as $courseId) {
            $missing = missing_course_prerequisites($studentId, $courseId);
            if ($missing) {
                $courseLookup->execute([$courseId]);
                $courseName = $courseLookup->fetchColumn();
                throw new RuntimeException('Cannot add ' . $courseName . ': prerequisite(s) not passed yet — ' . implode(', ', $missing) . '.');
            }
            $courseLookup->execute([$courseId]);
            $course = $courseLookup->fetch();
            if (!$course) throw new RuntimeException('One of the selected courses no longer exists.');
            $totalCredits += (float)$course['credit_hours'];
        }
        if ($title === '') $title = 'Semester Study Plan';

        $pdo->beginTransaction();
        $existingPlan = $pdo->prepare('SELECT id,status FROM course_plans WHERE student_user_id=? AND semester_id=? FOR UPDATE');
        $existingPlan->execute([$studentId, $semesterId]);
        $existing = $existingPlan->fetch();
        if ($existing) {
            if ($existing['status'] !== 'declined') {
                throw new RuntimeException('A plan already exists for this student and semester. A new plan can be published after the student declines the current one.');
            }
            $planId = (int)$existing['id'];
            $updatePlan = $pdo->prepare("UPDATE course_plans SET advisor_user_id=?,plan_title=?,advisor_note=?,status='published' WHERE id=?");
            $updatePlan->execute([$user['id'], $title, $note ?: null, $planId]);
            $pdo->prepare('DELETE FROM course_plan_items WHERE plan_id=?')->execute([$planId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO course_plans (student_user_id,advisor_user_id,semester_id,plan_title,advisor_note,status) VALUES (?,?,?,?,?,'published')");
            $stmt->execute([$studentId, $user['id'], $semesterId, $title, $note ?: null]);
            $planId = (int)$pdo->lastInsertId();
        }
        $insertItem = $pdo->prepare('INSERT INTO course_plan_items (plan_id,course_id,sequence_no) VALUES (?,?,?)');
        foreach ($courseIds as $index => $courseId) $insertItem->execute([$planId, $courseId, $index + 1]);
        $pdo->commit();
        record_audit_log('CREATE', 'course_plan', $planId, 'Published a semester study plan containing ' . count($courseIds) . ' courses (' . number_format($totalCredits, 1) . ' credits).');
        flash('success', 'Semester plan published. The student can now review and respond to it.');
        redirect('course_plans.php');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex instanceof PDOException ? 'Could not create the plan. A plan may already exist for this student and semester.' : $ex->getMessage();
    }
}

$stmt = $pdo->prepare('SELECT u.id, u.full_name, s.student_id FROM advisor_assignments aa JOIN users u ON u.id=aa.student_user_id JOIN students s ON s.user_id=u.id WHERE aa.advisor_user_id=? ORDER BY u.full_name');
$stmt->execute([$user['id']]);
$students = $stmt->fetchAll();
$courses = $pdo->query('SELECT id, course_code, course_title, credit_hours FROM courses ORDER BY course_code')->fetchAll();
$semesters = get_semesters();
$stmt = $pdo->prepare("SELECT p.*, su.full_name AS student_name, st.student_id, se.semester_name, se.academic_year,
    GROUP_CONCAT(CONCAT(c.course_code, ' (', c.credit_hours, ' cr)') ORDER BY c.course_code SEPARATOR ', ') AS course_list,
    SUM(c.credit_hours) AS total_credits
    FROM course_plans p JOIN users su ON su.id=p.student_user_id JOIN students st ON st.user_id=p.student_user_id
    JOIN semesters se ON se.id=p.semester_id LEFT JOIN course_plan_items pi ON pi.plan_id=p.id LEFT JOIN courses c ON c.id=pi.course_id
    WHERE p.advisor_user_id=? GROUP BY p.id ORDER BY p.created_at DESC");
$stmt->execute([$user['id']]);
$plans = $stmt->fetchAll();
page_title('Semester Plans');
?>
<div class="page-heading"><div><div class="eyebrow">ADVISING</div><h1>Semester study plans</h1><p class="muted">Build a personalized course plan for an assigned student. Prerequisites are checked before publication.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2>Create a semester plan</h2>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save">
<label>Student<select name="student_user_id" required><option value="">Select student</option><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name'] . ' · ' . $s['student_id']) ?></option><?php endforeach; ?></select></label>
<label>Semester<select name="semester_id" required><option value="">Select semester</option><?php foreach ($semesters as $se): ?><option value="<?= (int)$se['id'] ?>"><?= e($se['semester_name'] . ' ' . $se['academic_year']) ?></option><?php endforeach; ?></select></label>
<label class="span-2">Plan title<input name="plan_title" maxlength="150" placeholder="e.g. Spring 2027 Academic Plan"></label>
<label class="span-2">Select courses <small>Use Ctrl (Windows) or Command (Mac) to select multiple courses.</small><select name="course_ids[]" multiple size="8" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['course_title'] . ' — ' . $c['credit_hours'] . ' credits') ?></option><?php endforeach; ?></select></label>
<label class="span-2">Advisor guidance<textarea name="advisor_note" rows="3" placeholder="Explain the recommended course load or academic priorities"></textarea></label>
<div class="form-actions"><button class="button button-primary">Publish semester plan</button></div>
</form><p class="hint">A student can accept or decline a published plan. A plan is guidance only; it does not register the student in courses.</p></section>
<section class="panel"><h2>Plans created</h2><div class="table-wrap"><table><thead><tr><th>Student</th><th>Semester</th><th>Plan</th><th>Courses</th><th>Total credits</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($plans as $p): ?><tr><td><?= e($p['student_name']) ?><small class="table-sub"><?= e($p['student_id']) ?></small></td><td><?= e($p['semester_name'] . ' ' . $p['academic_year']) ?></td><td><?= e($p['plan_title']) ?><small class="table-sub"><?= e($p['advisor_note'] ?: '') ?></small></td><td><?= e($p['course_list'] ?: '—') ?></td><td><?= e(number_format((float)$p['total_credits'], 1)) ?></td><td><span class="status-pill status-<?= e($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></td><td><?php if ($p['status'] === 'published'): ?><form method="post" onsubmit="return confirm('Delete this published plan?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="text-button danger-text">Delete</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$plans): ?><tr><td colspan="7" class="empty">No semester plans created yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
