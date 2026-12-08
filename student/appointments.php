<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['student']);
$error = '';
$stmt = $pdo->prepare('SELECT advisor_user_id FROM advisor_assignments WHERE student_user_id=?');
$stmt->execute([$user['id']]);
$advisorId = (int)($stmt->fetchColumn() ?: 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (isset($_POST['cancel_id'])) {
            $id = (int)$_POST['cancel_id'];
            $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND student_user_id=? AND status='pending'");
            $stmt->execute([$id, $user['id']]);
            if ($stmt->rowCount()) record_audit_log('CANCEL', 'appointment', $id, 'Student cancelled a pending appointment request.');
            flash('success', 'Appointment request cancelled if it was still pending.');
            redirect('appointments.php');
        }
        $date = $_POST['appointment_date'] ?? '';
        $start = $_POST['start_time'] ?? '';
        $end = $_POST['end_time'] ?? '';
        $purpose = trim($_POST['purpose'] ?? '');
        if (!$advisorId) throw new RuntimeException('No advisor has been assigned to your account yet. Please contact the administrator.');
        if (!$date || !$start || !$end || $end <= $start || $purpose === '') throw new RuntimeException('Enter a valid date, time range, and purpose.');
        if ($date < date('Y-m-d')) throw new RuntimeException('Appointment date cannot be in the past.');
        if (has_appointment_conflict((int)$user['id'], $advisorId, $date, $start, $end)) {
            throw new RuntimeException('This time overlaps another active appointment for you or your advisor. Please choose another time.');
        }
        $stmt = $pdo->prepare("INSERT INTO appointments (student_user_id,advisor_user_id,appointment_date,start_time,end_time,purpose,status) VALUES (?,?,?,?,?,?,'pending')");
        $stmt->execute([$user['id'], $advisorId, $date, $start, $end, $purpose]);
        $appointmentId = (int)$pdo->lastInsertId();
        record_audit_log('CREATE', 'appointment', $appointmentId, 'Student submitted an advising appointment request.');
        flash('success', 'Appointment request submitted.');
        redirect('appointments.php');
    } catch (Throwable $ex) {
        if ($ex instanceof PDOException && str_contains(strtolower($ex->getMessage()), 'overlap')) {
            $error = 'This time overlaps another active appointment for you or your advisor. Please choose another time.';
        } else {
            $error = $ex instanceof PDOException ? 'Could not create appointment. Check the selected date and time.' : $ex->getMessage();
        }
    }
}
$stmt = $pdo->prepare('SELECT ap.*,u.full_name AS advisor_name FROM appointments ap JOIN users u ON u.id=ap.advisor_user_id WHERE ap.student_user_id=? ORDER BY ap.appointment_date DESC,ap.start_time DESC');
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
page_title('My Appointments');
?>
<div class="page-heading"><div><div class="eyebrow">MY ADVISING</div><h1>My appointments</h1><p class="muted">Request a meeting with your assigned academic advisor.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><h2>Request an appointment</h2>
<?php if ($advisorId): ?><form method="post" class="form-grid"><?= csrf_field() ?>
<label>Appointment date<input type="date" name="appointment_date" min="<?= e(date('Y-m-d')) ?>" required></label>
<label>Start time<input type="time" name="start_time" required></label><label>End time<input type="time" name="end_time" required></label>
<label class="span-2">Purpose<textarea name="purpose" rows="2" required placeholder="Briefly describe what you would like to discuss"></textarea></label>
<div class="form-actions"><button class="button button-primary">Submit request</button></div></form><p class="hint">The system checks for overlapping pending or approved appointments before accepting a request.</p>
<?php else: ?><p class="muted">You do not have an advisor assigned yet. Please contact the administrator.</p><?php endif; ?></section>
<section class="panel"><h2>Appointment history</h2><div class="table-wrap"><table><thead><tr><th>Advisor</th><th>Date</th><th>Time</th><th>Purpose</th><th>Advisor message / notes</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['advisor_name']) ?></td><td><?= e($r['appointment_date']) ?></td><td><?= e(substr($r['start_time'], 0, 5) . ' – ' . substr($r['end_time'], 0, 5)) ?></td><td><?= e($r['purpose']) ?></td><td><?= $r['advisor_notes'] ? nl2br(e($r['advisor_notes'])) : '—' ?></td><td><span class="status-pill status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?php if ($r['status'] === 'pending'): ?><form method="post" onsubmit="return confirm('Cancel this appointment request?')"><?= csrf_field() ?><input type="hidden" name="cancel_id" value="<?= (int)$r['id'] ?>"><button class="text-button danger-text">Cancel</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No appointments yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
