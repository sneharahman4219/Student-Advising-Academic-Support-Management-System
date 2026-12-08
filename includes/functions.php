<?php
require_once __DIR__ . '/../config/database.php';

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $message = null): ?string {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Invalid or expired form token. Please go back and try again.');
    }
}

function current_user(): ?array {
    global $pdo;
    static $loaded = false;
    static $user = null;
    if ($loaded) return $user;
    $loaded = true;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id, full_name, email, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        $user = null;
    }
    return $user;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to continue.');
        redirect('/student_advising_system/login.php');
    }
    return $user;
}

function require_role(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 - You do not have permission to access this page.');
    }
    return $user;
}

function page_title(string $title): void {
    $GLOBALS['pageTitle'] = $title;
    require __DIR__ . '/header.php';
}

function page_footer(): void {
    require __DIR__ . '/footer.php';
}

function get_departments(): array {
    global $pdo;
    return $pdo->query('SELECT id, department_name, department_code FROM departments ORDER BY department_name')->fetchAll();
}

function get_semesters(): array {
    global $pdo;
    return $pdo->query('SELECT id, semester_name, academic_year FROM semesters ORDER BY academic_year DESC, id DESC')->fetchAll();
}

/** Record a meaningful action for the administrator's audit trail. */
function record_audit_log(string $action, string $entityType, ?int $entityId, string $description): void {
    global $pdo;
    $actorId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_user_id, action_type, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$actorId, $action, $entityType, $entityId, substr($description, 0, 500)]);
}

/** Recalculate the cached CGPA and earned-credit summary using the SQL stored procedure. */
function refresh_student_academic_summary(int $studentUserId): void {
    global $pdo;
    if ($studentUserId <= 0) {
        throw new InvalidArgumentException('A valid student account is required.');
    }
    $stmt = $pdo->prepare('CALL sp_refresh_student_academic_summary(?)');
    $stmt->execute([$studentUserId]);
    // Drain the CALL result sets so the same PDO connection can run another query.
    while ($stmt->nextRowset()) {
        // The procedure intentionally returns no result set.
    }
    $stmt->closeCursor();
}

/** Return prerequisite course codes that the student has not passed yet. */
function missing_course_prerequisites(int $studentUserId, int $courseId): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT required.course_code
        FROM course_prerequisites cp
        JOIN courses required ON required.id=cp.prerequisite_course_id
        WHERE cp.course_id=? AND NOT EXISTS (
            SELECT 1 FROM student_course_records r
            WHERE r.student_user_id=? AND r.course_id=cp.prerequisite_course_id AND r.result_status='passed'
        ) ORDER BY required.course_code");
    $stmt->execute([$courseId, $studentUserId]);
    return array_column($stmt->fetchAll(), 'course_code');
}

/** Check that a requested appointment does not overlap another active appointment. */
function has_appointment_conflict(int $studentUserId, int $advisorUserId, string $date, string $start, string $end, ?int $excludeId = null): bool {
    global $pdo;
    $sql = "SELECT COUNT(*) FROM appointments
        WHERE appointment_date=? AND status IN ('pending','approved')
          AND (student_user_id=? OR advisor_user_id=?)
          AND start_time < ? AND end_time > ?";
    $params = [$date, $studentUserId, $advisorUserId, $end, $start];
    if ($excludeId !== null) {
        $sql .= ' AND id<>?';
        $params[] = $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}
