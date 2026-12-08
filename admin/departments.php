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
            $stmt = $pdo->prepare('DELETE FROM departments WHERE id=?');
            $stmt->execute([$id]);
            record_audit_log('DELETE', 'department', $id, 'Deleted a department.');
            flash('success', 'Department deleted.');
            redirect('departments.php');
        }

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['department_name'] ?? '');
        $code = strtoupper(trim($_POST['department_code'] ?? ''));
        $requiredCredits = (int)($_POST['degree_credit_requirement'] ?? 140);
        if ($name === '' || $code === '' || $requiredCredits < 1 || $requiredCredits > 300) {
            throw new RuntimeException('Enter a department name, code, and a valid degree credit requirement (1–300).');
        }
        if ($id) {
            $stmt = $pdo->prepare('UPDATE departments SET department_name=?, department_code=?, degree_credit_requirement=? WHERE id=?');
            $stmt->execute([$name, $code, $requiredCredits, $id]);
            record_audit_log('UPDATE', 'department', $id, 'Updated department ' . $code . ' and its degree credit requirement.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO departments (department_name, department_code, degree_credit_requirement) VALUES (?,?,?)');
            $stmt->execute([$name, $code, $requiredCredits]);
            record_audit_log('CREATE', 'department', (int)$pdo->lastInsertId(), 'Created department ' . $code . '.');
        }
        flash('success', 'Department saved.');
        redirect('departments.php');
    } catch (Throwable $ex) {
        $error = $ex instanceof PDOException ? 'Could not save/delete. The code may already exist or the department may be in use.' : $ex->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM departments WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
page_title('Departments');
?>
<div class="page-heading"><div><div class="eyebrow">ADMINISTRATION</div><h1>Departments</h1><p class="muted">Maintain departments and the credit requirement used for academic progress tracking.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2><?= $edit ? 'Edit department' : 'Add department' ?></h2>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<label>Department name<input name="department_name" required maxlength="120" value="<?= e($edit['department_name'] ?? '') ?>"></label>
<label>Department code<input name="department_code" required maxlength="12" value="<?= e($edit['department_code'] ?? '') ?>" placeholder="e.g. CSE"></label>
<label>Degree credit requirement<input type="number" name="degree_credit_requirement" min="1" max="300" required value="<?= e($edit['degree_credit_requirement'] ?? 140) ?>"><small>Configurable programme target; verify it against the approved curriculum.</small></label>
<div class="form-actions"><button class="button button-primary">Save department</button><?php if ($edit): ?><a class="button button-ghost" href="departments.php">Cancel</a><?php endif; ?></div>
</form></section>
<section class="panel"><h2>Department list</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Code</th><th>Degree credits</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['department_name']) ?></td><td><?= e($r['department_code']) ?></td><td><?= e($r['degree_credit_requirement']) ?></td><td class="actions"><a class="text-link" href="departments.php?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this department?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-button danger-text">Delete</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">No departments added.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
