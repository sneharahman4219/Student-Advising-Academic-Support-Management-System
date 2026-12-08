<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('dashboard.php');
$error = flash('error');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selectedRole = $_POST['role'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($selectedRole, ['admin','advisor','student'], true)) {
        $error = 'Enter a valid email and select a login role.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        if ($account && $account['status'] === 'active' && $account['role'] === $selectedRole && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$account['id'];
            redirect('dashboard.php');
        }
        $error = 'Login failed. Check your credentials and selected account type.';
    }
}
page_title('Login');
?>
<div class="auth-card">
    <div class="eyebrow">EAST WEST UNIVERSITY</div>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to your academic advising workspace.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Login as
            <select name="role" required>
                <option value="">Select your role</option>
                <option value="student">Student</option>
                <option value="advisor">Advisor / Faculty</option>
                <option value="admin">Administrator</option>
            </select>
        </label>
        <label>Email address<input type="email" name="email" placeholder="name@ewu.edu" required autocomplete="username"></label>
        <label>Password<input type="password" name="password" placeholder="Enter your password" required autocomplete="current-password"></label>
        <button class="button button-primary button-full" type="submit">Sign in</button>
    </form>
    <p class="auth-note">Demo accounts are included in the SQL seed. Use the credentials in README.md and change passwords before sharing the project.</p>
</div>
<?php page_footer(); ?>
