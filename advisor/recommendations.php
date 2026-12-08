<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['advisor']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM course_recommendations WHERE id=? AND advisor_user_id=?');
            $stmt->execute([$id, $user['id']]);
            if (!$stmt->rowCount()) throw new RuntimeException('Recommendation not found.');
            record_audit_log('DELETE', 'course_recommendation', $id, 'Advisor deleted a course recommendation.');
            flash('success', 'Recommendation deleted.');
            redirect('recommendations.php');
        }
        $student = (int)($_POST['student_user_id'] ?? 0);
        $course = (int)($_POST['course_id'] ?? 0);
        $semester = (int)($_POST['semester_id'] ?? 0);
        $note = trim($_POST['recommendation_note'] ?? '');
        $check = $pdo->prepare('SELECT COUNT(*) FROM advisor_assignments WHERE student_user_id=? AND advisor_user_id=?');
        $check->execute([$student, $user['id']]);
        if (!(int)$check->fetchColumn()) throw new RuntimeException('You can only recommend courses to students assigned to you.');
        if (!$course || !$semester) throw new RuntimeException('Select a course and semester.');
        $stmt = $pdo->prepare("INSERT INTO course_recommendations (student_user_id,advisor_user_id,course_id,semester_id,recommendation_note,status) VALUES (?,?,?,?,?,'recommended')");
        $stmt->execute([$student, $user['id'], $course, $semester, $note]);
        $id = (int)$pdo->lastInsertId();
        record_audit_log('CREATE', 'course_recommendation', $id, 'Advisor recommended a course to student account #' . $student . '.');
        flash('success', 'Course recommendation created.');
        redirect('recommendations.php');
    } catch (Throwable $ex) {
        $error = $ex instanceof PDOException ? 'Could not save recommendation. It may already exist for this student, course, and semester.' : $ex->getMessage();
    }
}
$stmt = $pdo->prepare('SELECT u.id,u.full_name,st.student_id FROM advisor_assignments aa JOIN users u ON u.id=aa.student_user_id JOIN students st ON st.user_id=u.id WHERE aa.advisor_user_id=? ORDER BY u.full_name');
$stmt->execute([$user['id']]);
$students = $stmt->fetchAll();
$courses = $pdo->query('SELECT id,course_code,course_title FROM courses ORDER BY course_code')->fetchAll();
$semesters = get_semesters();
$stmt = $pdo->prepare('SELECT cr.*,su.full_name AS student_name,c.course_code,c.course_title,se.semester_name,se.academic_year FROM course_recommendations cr JOIN users su ON su.id=cr.student_user_id JOIN courses c ON c.id=cr.course_id JOIN semesters se ON se.id=cr.semester_id WHERE cr.advisor_user_id=? ORDER BY cr.created_at DESC');
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
page_title('Course Recommendations');
?>
<div class="page-heading"><div><div class="eyebrow">ADVISING</div><h1>Course recommendations</h1><p class="muted">Recommend individual courses to students assigned to you.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2>Create recommendation</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save">
<label>Student<select name="student_user_id" required><option value="">Select student</option><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name'] . ' · ' . $s['student_id']) ?></option><?php endforeach; ?></select></label>
<label>Course<select name="course_id" required><option value="">Select course</option><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['course_title']) ?></option><?php endforeach; ?></select></label>
<label>Semester<select name="semester_id" required><option value="">Select semester</option><?php foreach ($semesters as $se): ?><option value="<?= (int)$se['id'] ?>"><?= e($se['semester_name'] . ' ' . $se['academic_year']) ?></option><?php endforeach; ?></select></label>
<label class="span-2">Note<textarea name="recommendation_note" rows="2" placeholder="Optional academic advice"></textarea></label>
<div class="form-actions"><button class="button button-primary">Create recommendation</button></div></form><p class="hint">For a complete multi-course semester roadmap, use the Semester Study Plans module.</p></section>
<section class="panel"><h2>Recommendations created</h2><div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Semester</th><th>Status</th><th>Note</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['student_name']) ?></td><td><?= e($r['course_code'] . ' · ' . $r['course_title']) ?></td><td><?= e($r['semester_name'] . ' ' . $r['academic_year']) ?></td><td><span class="status-pill status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?= e($r['recommendation_note']) ?></td><td><form method="post" onsubmit="return confirm('Delete this recommendation?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-button danger-text">Delete</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">No recommendations created.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
