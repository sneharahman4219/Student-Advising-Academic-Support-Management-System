<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? 'save';
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM grade_scales WHERE id=?');
            $stmt->execute([$id]);
            record_audit_log('DELETE', 'grade_scale', $id, 'Deleted a grading scale entry. Existing saved grades remain unchanged.');
            flash('success', 'Grade scale entry deleted. Existing academic records keep their saved grade snapshot.');
            redirect('grading_scale.php');
        }

        $id = (int)($_POST['id'] ?? 0);
        $letter = strtoupper(trim($_POST['grade_letter'] ?? ''));
        $min = filter_var($_POST['min_marks'] ?? null, FILTER_VALIDATE_FLOAT);
        $max = filter_var($_POST['max_marks'] ?? null, FILTER_VALIDATE_FLOAT);
        $point = filter_var($_POST['grade_point'] ?? null, FILTER_VALIDATE_FLOAT);
        $passing = isset($_POST['is_passing']) ? 1 : 0;
        if ($letter === '' || $min === false || $max === false || $point === false || $min < 0 || $max > 100 || $max < $min || $point < 0 || $point > 4) {
            throw new RuntimeException('Enter a valid grade letter, mark range (0–100), and grade point (0–4).');
        }
        $overlap = $pdo->prepare('SELECT COUNT(*) FROM grade_scales WHERE id<>? AND NOT (max_marks < ? OR min_marks > ?)');
        $overlap->execute([$id, $min, $max]);
        if ((int)$overlap->fetchColumn() > 0) throw new RuntimeException('This mark range overlaps another grade range.');

        if ($id) {
            $stmt = $pdo->prepare('UPDATE grade_scales SET grade_letter=?, min_marks=?, max_marks=?, grade_point=?, is_passing=? WHERE id=?');
            $stmt->execute([$letter, $min, $max, $point, $passing, $id]);
            record_audit_log('UPDATE', 'grade_scale', $id, 'Updated grade scale ' . $letter . '.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO grade_scales (grade_letter,min_marks,max_marks,grade_point,is_passing) VALUES (?,?,?,?,?)');
            $stmt->execute([$letter, $min, $max, $point, $passing]);
            record_audit_log('CREATE', 'grade_scale', (int)$pdo->lastInsertId(), 'Created grade scale ' . $letter . '.');
        }
        flash('success', 'Grading scale saved.');
        redirect('grading_scale.php');
    } catch (Throwable $ex) {
        $error = $ex instanceof PDOException
            ? ((($_POST['action'] ?? '') === 'delete')
                ? 'This grade scale entry is referenced by an academic record and cannot be deleted. Edit the scale only after reviewing its existing records.'
                : 'Could not save the grade. Check for a duplicate grade letter or overlapping mark range.')
            : $ex->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM grade_scales WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM grade_scales ORDER BY min_marks DESC')->fetchAll();
page_title('Grading Scale');
?>
<div class="page-heading"><div><div class="eyebrow">ACADEMIC CONFIGURATION</div><h1>Grading scale</h1><p class="muted">Configure the mark ranges and grade points used by academic records.</p></div></div>
<div class="alert alert-warning">The preloaded grading scale is for demonstration only. It is not represented as the official EWU grading policy. Confirm the approved scale with the department before entering real results.</div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2><?= $edit ? 'Edit grade' : 'Add grade' ?></h2><form method="post" class="form-grid">
<?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<label>Letter grade<input name="grade_letter" required maxlength="4" value="<?= e($edit['grade_letter'] ?? '') ?>" placeholder="A+"></label>
<label>Minimum marks<input type="number" name="min_marks" required min="0" max="100" step="0.01" value="<?= e($edit['min_marks'] ?? '') ?>"></label>
<label>Maximum marks<input type="number" name="max_marks" required min="0" max="100" step="0.01" value="<?= e($edit['max_marks'] ?? '') ?>"></label>
<label>Grade point<input type="number" name="grade_point" required min="0" max="4" step="0.01" value="<?= e($edit['grade_point'] ?? '') ?>"></label>
<label class="check-label"><input type="checkbox" name="is_passing" value="1" <?= !isset($edit['is_passing']) || (int)$edit['is_passing'] === 1 ? 'checked' : '' ?>> Passing grade</label>
<div class="form-actions"><button class="button button-primary">Save grade</button><?php if ($edit): ?><a class="button button-ghost" href="grading_scale.php">Cancel</a><?php endif; ?></div>
</form></section>
<section class="panel"><h2>Configured grading scale</h2><div class="table-wrap"><table><thead><tr><th>Grade</th><th>Marks range</th><th>Grade point</th><th>Result</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['grade_letter']) ?></strong></td><td><?= e(number_format((float)$r['min_marks'], 2)) ?> – <?= e(number_format((float)$r['max_marks'], 2)) ?></td><td><?= e(number_format((float)$r['grade_point'], 2)) ?></td><td><span class="status-pill <?= (int)$r['is_passing'] ? 'status-accepted' : 'status-declined' ?>"><?= (int)$r['is_passing'] ? 'Pass' : 'Fail' ?></span></td><td class="actions"><a class="text-link" href="grading_scale.php?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this grade scale entry?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-button danger-text">Delete</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">No grading scale configured. Add the department-approved grade ranges before entering marks.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
