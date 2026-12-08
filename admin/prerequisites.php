<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            $courseId = (int)($_POST['course_id'] ?? 0);
            $prerequisiteId = (int)($_POST['prerequisite_course_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM course_prerequisites WHERE course_id=? AND prerequisite_course_id=?');
            $stmt->execute([$courseId, $prerequisiteId]);
            record_audit_log('DELETE', 'course_prerequisite', $courseId, 'Removed a course prerequisite relationship.');
            flash('success', 'Prerequisite removed.');
            redirect('prerequisites.php');
        }
        $courseId = (int)($_POST['course_id'] ?? 0);
        $prerequisiteId = (int)($_POST['prerequisite_course_id'] ?? 0);
        if (!$courseId || !$prerequisiteId || $courseId === $prerequisiteId) throw new RuntimeException('Select two different courses.');
        $stmt = $pdo->prepare('INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES (?,?)');
        $stmt->execute([$courseId, $prerequisiteId]);
        record_audit_log('CREATE', 'course_prerequisite', $courseId, 'Added a course prerequisite relationship.');
        flash('success', 'Course prerequisite saved.');
        redirect('prerequisites.php');
    } catch (Throwable $ex) {
        $error = $ex instanceof PDOException ? 'Could not save the prerequisite. It may already exist.' : $ex->getMessage();
    }
}
$courses = $pdo->query('SELECT id, course_code, course_title FROM courses ORDER BY course_code')->fetchAll();
$rows = $pdo->query('SELECT cp.course_id, cp.prerequisite_course_id, c.course_code, c.course_title, p.course_code AS prerequisite_code, p.course_title AS prerequisite_title FROM course_prerequisites cp JOIN courses c ON c.id=cp.course_id JOIN courses p ON p.id=cp.prerequisite_course_id ORDER BY c.course_code, p.course_code')->fetchAll();
page_title('Course Prerequisites');
?>
<div class="page-heading"><div><div class="eyebrow">ACADEMIC CATALOG</div><h1>Course prerequisites</h1><p class="muted">Define which courses a student must pass before an advisor can include a course in a semester plan.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2>Add prerequisite rule</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save">
<label>Target course<select name="course_id" required><option value="">Select course</option><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['course_title']) ?></option><?php endforeach; ?></select></label>
<label>Required prerequisite<select name="prerequisite_course_id" required><option value="">Select prerequisite</option><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code'] . ' · ' . $c['course_title']) ?></option><?php endforeach; ?></select></label>
<div class="form-actions"><button class="button button-primary">Add prerequisite</button></div></form><p class="hint">Example: CSE302 may require CSE207 first. Only configure prerequisites confirmed by the approved curriculum.</p></section>
<section class="panel"><h2>Prerequisite rules</h2><div class="table-wrap"><table><thead><tr><th>Course</th><th>Requires completed course</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['course_code']) ?></strong><small class="table-sub"><?= e($r['course_title']) ?></small></td><td><?= e($r['prerequisite_code'] . ' · ' . $r['prerequisite_title']) ?></td><td><form method="post" onsubmit="return confirm('Remove this prerequisite rule?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="course_id" value="<?= (int)$r['course_id'] ?>"><input type="hidden" name="prerequisite_course_id" value="<?= (int)$r['prerequisite_course_id'] ?>"><button class="text-button danger-text">Remove</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="3" class="empty">No prerequisite rules configured.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
