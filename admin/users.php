<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)current_user()['id']) throw new RuntimeException('You cannot delete your own administrator account.');
            $stmt=$pdo->prepare('DELETE FROM users WHERE id=?'); $stmt->execute([$id]);
            record_audit_log('DELETE', 'user', $id, 'Deleted a user account.');
            flash('success','User deleted successfully.'); redirect('users.php');
        }
        $id=(int)($_POST['id'] ?? 0); $name=trim($_POST['full_name'] ?? ''); $email=trim($_POST['email'] ?? ''); $password=$_POST['password'] ?? ''; $role=$_POST['role'] ?? ''; $department=(int)($_POST['department_id'] ?? 0); $studentId=trim($_POST['student_id'] ?? ''); $batch=trim($_POST['batch'] ?? ''); $designation=trim($_POST['designation'] ?? '');
        if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || !in_array($role,['admin','advisor','student'],true)) throw new RuntimeException('Enter a name, valid email, and valid role.');
        if (!$id && strlen($password)<8) throw new RuntimeException('New user password must be at least 8 characters.');
        if ($role==='student' && ($department<1 || $studentId==='')) throw new RuntimeException('Student ID and department are required for student accounts.');
        if ($role==='advisor' && $department<1) throw new RuntimeException('Department is required for advisor accounts.');
        $pdo->beginTransaction();
        if ($id) {
            if ($password!=='') {
                if (strlen($password)<8) throw new RuntimeException('Password must be at least 8 characters.');
                $stmt=$pdo->prepare('UPDATE users SET full_name=?,email=?,password_hash=?,role=? WHERE id=?'); $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$id]);
            } else { $stmt=$pdo->prepare('UPDATE users SET full_name=?,email=?,role=? WHERE id=?'); $stmt->execute([$name,$email,$role,$id]); }
        } else {
            $stmt=$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,status) VALUES (?,?,?,?,'active')"); $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]); $id=(int)$pdo->lastInsertId();
        }
        if ($role === 'student') {
            // Keep an existing student profile intact on ordinary edits; remove only an incompatible advisor profile.
            $pdo->prepare('DELETE FROM advisors WHERE user_id=?')->execute([$id]);
            $stmt=$pdo->prepare('INSERT INTO students (user_id,student_id,department_id,batch) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE student_id=VALUES(student_id), department_id=VALUES(department_id), batch=VALUES(batch)');
            $stmt->execute([$id,$studentId,$department,$batch ?: null]);
        } elseif ($role === 'advisor') {
            $pdo->prepare('DELETE FROM students WHERE user_id=?')->execute([$id]);
            $stmt=$pdo->prepare('INSERT INTO advisors (user_id,department_id,designation) VALUES (?,?,?) ON DUPLICATE KEY UPDATE department_id=VALUES(department_id), designation=VALUES(designation)');
            $stmt->execute([$id,$department,$designation ?: 'Academic Advisor']);
        } else {
            $pdo->prepare('DELETE FROM students WHERE user_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM advisors WHERE user_id=?')->execute([$id]);
        }
        $pdo->commit(); record_audit_log($id && isset($_POST['id']) && (int)$_POST['id'] > 0 ? 'UPDATE' : 'CREATE', 'user', $id, 'Saved user account ' . $name . ' (' . $role . ').'); flash('success','User saved successfully.'); redirect('users.php');
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error=$ex instanceof PDOException ? 'Could not save user. The email or student ID may already exist.' : $ex->getMessage(); }
}
$edit=null;
if (isset($_GET['edit'])) { $stmt=$pdo->prepare("SELECT u.*,s.student_id,s.department_id AS student_department,s.batch,a.department_id AS advisor_department,a.designation FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN advisors a ON a.user_id=u.id WHERE u.id=?"); $stmt->execute([(int)$_GET['edit']]); $edit=$stmt->fetch() ?: null; }
$departments=get_departments();
$users=$pdo->query("SELECT u.id,u.full_name,u.email,u.role,u.status,d.department_name,s.student_id FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN advisors a ON a.user_id=u.id LEFT JOIN departments d ON d.id=COALESCE(s.department_id,a.department_id) ORDER BY u.created_at DESC")->fetchAll();
page_title('Manage Users');
?>
<div class="page-heading"><div><div class="eyebrow">ADMINISTRATION</div><h1>Users</h1><p class="muted">Create and maintain administrator, advisor, and student accounts.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2><?= $edit ? 'Edit user' : 'Add a user' ?></h2>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<label>Full name<input name="full_name" required value="<?= e($edit['full_name'] ?? '') ?>"></label><label>Email<input type="email" name="email" required value="<?= e($edit['email'] ?? '') ?>"></label>
<label>Password <?= $edit ? '<small>(leave blank to keep current)</small>' : '' ?><input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="8" autocomplete="new-password"></label>
<label>Role<select name="role" id="role" required><option value="">Select role</option><?php foreach(['admin'=>'Admin','advisor'=>'Advisor','student'=>'Student'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= (($edit['role']??'')===$k)?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Department<select name="department_id"><option value="0">Select department</option><?php foreach($departments as $d): ?><option value="<?= e($d['id']) ?>" <?= ((int)($edit['student_department'] ?? $edit['advisor_department'] ?? 0)===(int)$d['id'])?'selected':'' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select></label>
<label>Student ID <input name="student_id" value="<?= e($edit['student_id'] ?? '') ?>" placeholder="Required for students"></label><label>Batch <input name="batch" value="<?= e($edit['batch'] ?? '') ?>"></label><label>Designation <input name="designation" value="<?= e($edit['designation'] ?? '') ?>" placeholder="e.g. Lecturer"></label>
<div class="form-actions"><button class="button button-primary" type="submit">Save user</button><?php if($edit): ?><a class="button button-ghost" href="users.php">Cancel edit</a><?php endif; ?></div></form>
<p class="hint">Create departments first. Student accounts require a unique Student ID and department; advisor accounts require a department.</p></section>
<section class="panel"><div class="panel-heading"><h2>All users</h2><span class="muted"><?= count($users) ?> accounts</span></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Student ID</th><th>Actions</th></tr></thead><tbody>
<?php foreach($users as $u): ?><tr><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><span class="role-pill"><?= e(ucfirst($u['role'])) ?></span></td><td><?= e($u['department_name'] ?? '—') ?></td><td><?= e($u['student_id'] ?? '—') ?></td><td class="actions"><a class="text-link" href="users.php?edit=<?= e($u['id']) ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this account?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($u['id']) ?>"><button class="text-button danger-text" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
<?php if(!$users): ?><tr><td colspan="6" class="empty">No users yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
