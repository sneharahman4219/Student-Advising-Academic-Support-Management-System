<?php
require_once __DIR__ . '/includes/functions.php';

$count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$localConfigPath = __DIR__ . '/config/local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
$setupKey = is_array($localConfig) ? (string)($localConfig['setup_key'] ?? '') : '';
$error = '';
$message = '';

if ($count > 0) {
    $message = 'The system has already been initialized. Initial setup is disabled.';
} elseif ($setupKey === '' || str_starts_with($setupKey, 'REPLACE_WITH_') || strlen($setupKey) < 32) {
    $error = 'Setup is locked. Copy config/local.example.php to config/local.php and configure a random setup_key with at least 32 characters.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $providedKey = $_POST['setup_key'] ?? '';
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!is_string($providedKey) || !hash_equals($setupKey, $providedKey)) {
        $error = 'Invalid setup key.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        $error = 'Enter a name, valid email, and a password of at least 12 characters.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, 'admin', 'active')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $message = 'Administrator account created. Remove setup.php after confirming that you can log in.';
        } catch (PDOException $e) {
            $error = 'Could not create the administrator. The email may already be registered.';
        }
    }
}

page_title('Initial Setup');
?>
<div class="auth-card">
    <div class="eyebrow">ONE-TIME SETUP</div>
    <h1>System setup</h1>
    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($count === 0 && !$message && !$error): ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Setup key<input type="password" name="setup_key" required autocomplete="off"></label>
        <label>Administrator name<input name="full_name" required maxlength="120"></label>
        <label>Administrator email<input type="email" name="email" required maxlength="150"></label>
        <label>Administrator password<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
        <button class="button button-primary button-full" type="submit">Create administrator</button>
    </form>
    <?php endif; ?>
    <a class="button button-ghost button-full" href="login.php">Go to login</a>
</div>
<?php page_footer(); ?>
