<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? 'save';
        if ($action === 'delete') {
            $pdo->beginTransaction();
            $id = (int)($_POST['id'] ?? 0);
            $find = $pdo->prepare('SELECT student_user_id FROM student_course_records WHERE id=?');
            $find->execute([$id]);
            $studentId = (int)($find->fetchColumn() ?: 0);
            if (!$studentId) throw new RuntimeException('Academic record not found.');
            $stmt = $pdo->prepare('DELETE FROM student_course_records WHERE id=?');
            $stmt->execute([$id]);
            refresh_student_academic_summary($studentId);
            record_audit_log('DELETE', 'academic_record', $id, 'Deleted an academic record for student account #' . $studentId . '.');
            $pdo->commit();
            flash('success', 'Academic record deleted and student progress recalculated.');
            redirect('academic_records.php');
        }

        $id = (int)($_POST['id'] ?? 0);
        $studentId = (int)($_POST['student_user_id'] ?? 0);
        $courseId = (int)($_POST['course_id'] ?? 0);
        $semesterId = (int)($_POST['semester_id'] ?? 0);
        $marksInput = trim((string)($_POST['marks'] ?? ''));
        $remarks = trim($_POST['remarks'] ?? '');
        if (!$studentId || !$courseId || !$semesterId) throw new RuntimeException('Select a student, course, and semester.');
        if ($marksInput !== '' && (!is_numeric($marksInput) || (float)$marksInput < 0 || (float)$marksInput > 100)) {
            throw new RuntimeException('Marks must be between 0 and 100. Leave marks blank for an in-progress course.');
        }

        $studentCheck = $pdo->prepare('SELECT COUNT(*) FROM students WHERE user_id=?');
        $studentCheck->execute([$studentId]);
        if (!(int)$studentCheck->fetchColumn()) throw new RuntimeException('Select a valid student account.');

        $marks = null; $letter = null; $point = null; $gradeScaleId = null; $resultStatus = 'in_progress';
        if ($marksInput !== '') {
            $marks = round((float)$marksInput, 2);
            $grade = $pdo->prepare('SELECT id, grade_letter, grade_point, is_passing FROM grade_scales WHERE ? BETWEEN min_marks AND max_marks ORDER BY min_marks DESC LIMIT 1');
            $grade->execute([$marks]);
            $scale = $grade->fetch();
            if (!$scale) throw new RuntimeException('No grading-scale range covers these marks. Configure the grading scale first.');
            $letter = $scale['grade_letter'];
            $point = $scale['grade_point'];
            $gradeScaleId = (int)$scale['id'];
            $resultStatus = (int)$scale['is_passing'] === 1 ? 'passed' : 'failed';
        }

        $pdo->beginTransaction();
        if ($id) {
            $old = $pdo->prepare('SELECT student_user_id FROM student_course_records WHERE id=?');
            $old->execute([$id]);
            $oldStudentId = (int)($old->fetchColumn() ?: 0);
            if (!$oldStudentId) throw new RuntimeException('Academic record not found.');
            $stmt = $pdo->prepare('UPDATE student_course_records SET student_user_id=?, course_id=?, semester_id=?, marks=?, grade_letter=?, grade_point=?, grade_scale_id=?, result_status=?, remarks=?, recorded_by_user_id=? WHERE id=?');
            $stmt->execute([$studentId, $courseId, $semesterId, $marks, $letter, $point, $gradeScaleId, $resultStatus, $remarks ?: null, $user['id'], $id]);
            refresh_student_academic_summary($oldStudentId);
            if ($oldStudentId !== $studentId) refresh_student_academic_summary($studentId);
            record_audit_log('UPDATE', 'academic_record', $id, 'Updated academic result for student account #' . $studentId . '.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO student_course_records (student_user_id,course_id,semester_id,marks,grade_letter,grade_point,grade_scale_id,result_status,remarks,recorded_by_user_id) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$studentId, $courseId, $semesterId, $marks, $letter, $point, $gradeScaleId, $resultStatus, $remarks ?: null, $user['id']]);
            $id = (int)$pdo->lastInsertId();
            record_audit_log('CREATE', 'academic_record', $id, 'Added academic result for student account #' . $studentId . '.');
            refresh_student_academic_summary($studentId);
        }
        $pdo->commit();
        flash('success', 'Academic record saved. Student CGPA and completed credits were recalculated.');
        redirect('academic_records.php');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex instanceof PDOException ? 'Could not save the record. A student may already have a record for this course and semester, or a database rule rejected the change.' : $ex->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM student_course_records WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$students = $pdo->query("SELECT s.user_id, s.student_id, u.full_name FROM students s JOIN users u ON u.id=s.user_id ORDER BY u.full_name")->fetchAll();
$courses = $pdo->query('SELECT id, course_code, course_title, credit_hours FROM courses ORDER BY course_code')->fetchAll();
$semesters = get_semesters();
$rows = $pdo->query("SELECT r.*, u.full_name AS student_name, st.student_id, c.course_code, c.course_title, c.credit_hours, se.semester_name, se.academic_year
    FROM student_course_records r JOIN users u ON u.id=r.student_user_id JOIN students st ON st.user_id=r.student_user_id
    JOIN courses c ON c.id=r.course_id JOIN semesters se ON se.id=r.semester_id
    ORDER BY se.academic_year DESC, se.id DESC, u.full_name, c.course_code")->fetchAll();
page_title('Academic Records');
?>
<div class="page-heading"><div><div class="eyebrow">ACADEMIC MANAGEMENT</div><h1>Academic records</h1><p class="muted">Record course marks and results. Student CGPA and earned credits are calculated from graded records.</p></div></div>
<div class="alert alert-warning">Use fictional demo records during development. Confirm the department's approved grading scale before entering real academic results.</div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2><?= $edit ? 'Edit academic record' : 'Add academic record' ?></h2>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<label>Student<select name="student_user_id" required><option value="">Select student</option><?php foreach ($students as $s): ?><option value="<?= (int)$s['user_id'] ?>" <?= (int)($edit['student_user_id'] ?? 0) === (int)$s['user_id'] ? 'selected' : '' ?>><?= e($s['full_name'] . ' · ' . $s['student_id']) ?></option><?php endforeach; ?></select></label>
<label>Course<select name="course_id" required><option value="">Select course</option><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($edit['course_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code'] . ' · ' . $c['course_title'] . ' (' . $c['credit_hours'] . ' credits)') ?></option><?php endforeach; ?></select></label>
<label>Semester<select name="semester_id" required><option value="">Select semester</option><?php foreach ($semesters as $se): ?><option value="<?= (int)$se['id'] ?>" <?= (int)($edit['semester_id'] ?? 0) === (int)$se['id'] ? 'selected' : '' ?>><?= e($se['semester_name'] . ' ' . $se['academic_year']) ?></option><?php endforeach; ?></select></label>
<label>Marks (0–100)<input type="number" name="marks" min="0" max="100" step="0.01" value="<?= e($edit['marks'] ?? '') ?>" placeholder="Leave blank if in progress"><small>Grade and grade point are assigned automatically from the configured grading scale.</small></label>
<label class="span-2">Remarks<textarea name="remarks" rows="2" maxlength="500"><?= e($edit['remarks'] ?? '') ?></textarea></label>
<div class="form-actions"><button class="button button-primary">Save academic record</button><?php if ($edit): ?><a class="button button-ghost" href="academic_records.php">Cancel</a><?php endif; ?></div>
</form></section>
<section class="panel"><h2>Recorded results</h2><div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Semester</th><th>Marks</th><th>Grade</th><th>Point</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['student_name']) ?><small class="table-sub"><?= e($r['student_id']) ?></small></td><td><strong><?= e($r['course_code']) ?></strong><small class="table-sub"><?= e($r['course_title']) ?></small></td><td><?= e($r['semester_name'] . ' ' . $r['academic_year']) ?></td><td><?= $r['marks'] === null ? '—' : e(number_format((float)$r['marks'], 2)) ?></td><td><?= e($r['grade_letter'] ?: '—') ?></td><td><?= $r['grade_point'] === null ? '—' : e(number_format((float)$r['grade_point'], 2)) ?></td><td><span class="status-pill status-<?= e($r['result_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $r['result_status']))) ?></span></td><td class="actions"><a class="text-link" href="academic_records.php?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this academic record?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-button danger-text">Delete</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="empty">No academic records have been entered.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
