<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['advisor']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $notes = trim((string)($_POST['advisor_notes'] ?? ''));
        if ($id <= 0) throw new RuntimeException('Invalid appointment ID.');

        $check = $pdo->prepare(
            'SELECT id, status, appointment_date, end_time
             FROM appointments
             WHERE id = ? AND advisor_user_id = ?'
        );
        $check->execute([$id, $user['id']]);
        $appointment = $check->fetch();
        if (!$appointment) throw new RuntimeException('Appointment not found or you do not have permission to update it.');

        $current = $appointment['status'];
        $transitions = [
            'pending' => ['pending', 'approved', 'rejected'],
            'approved' => ['approved', 'completed'],
            'rejected' => ['rejected'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
        ];
        if (!in_array($status, $transitions[$current] ?? [], true)) {
            throw new RuntimeException('Invalid status transition. Pending requests may be approved or rejected; approved requests may be completed after the scheduled end time.');
        }

        if ($status === 'completed' && $current !== 'completed') {
            $timezone = new DateTimeZone('Asia/Dhaka');
            $endAt = new DateTimeImmutable($appointment['appointment_date'] . ' ' . $appointment['end_time'], $timezone);
            $now = new DateTimeImmutable('now', $timezone);
            if ($endAt > $now) {
                throw new RuntimeException('You can mark this appointment as completed only after its scheduled end time.');
            }
        }

        $update = $pdo->prepare(
            'UPDATE appointments SET status = ?, advisor_notes = ?
             WHERE id = ? AND advisor_user_id = ?'
        );
        $update->execute([$status, $notes !== '' ? $notes : null, $id, $user['id']]);
        record_audit_log('UPDATE', 'appointment', $id, 'Advisor updated appointment status to ' . $status . ' and saved advising notes.');
        flash('success', 'Appointment updated. The student can view the status and advisor notes in My Appointments.');
        redirect('appointments.php');
    } catch (Throwable $ex) {
        if ($ex instanceof PDOException && str_contains(strtolower($ex->getMessage()), 'overlap')) {
            $error = 'This appointment overlaps another active appointment for you or the student. Choose a different time.';
        } else {
            $error = $ex->getMessage();
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT ap.*, u.full_name AS student_name, st.student_id
     FROM appointments ap
     JOIN users u ON u.id = ap.student_user_id
     LEFT JOIN students st ON st.user_id = u.id
     WHERE ap.advisor_user_id = ?
     ORDER BY ap.appointment_date DESC, ap.start_time DESC'
);
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
page_title('Appointments');
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADVISING</div>
        <h1>Appointment requests</h1>
        <p class="muted">Review requests from your assigned students, record decisions, and send advising notes.</p>
    </div>
</div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Date &amp; time</th><th>Purpose</th><th>Status</th><th>Update / Advisor note</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php
                $current = $r['status'];
                $options = [];
                if ($current === 'pending') {
                    $options = [
                        ['pending', 'Keep pending', false],
                        ['approved', 'Approve', false],
                        ['rejected', 'Reject', false],
                    ];
                } elseif ($current === 'approved') {
                    $endAt = new DateTimeImmutable($r['appointment_date'] . ' ' . $r['end_time'], new DateTimeZone('Asia/Dhaka'));
                    $canComplete = $endAt <= new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
                    $options = [
                        ['approved', 'Keep approved', false],
                        ['completed', $canComplete ? 'Mark as completed' : 'Complete (after end time)', !$canComplete],
                    ];
                }
                ?>
                <tr>
                    <td><?= e($r['student_name']) ?><small class="table-sub"><?= e($r['student_id'] ?? '') ?></small></td>
                    <td><?= e($r['appointment_date']) ?><small class="table-sub"><?= e(substr($r['start_time'], 0, 5) . ' – ' . substr($r['end_time'], 0, 5)) ?></small></td>
                    <td><?= e($r['purpose']) ?></td>
                    <td><span class="status-pill status-<?= e($current) ?>"><?= e(ucfirst($current)) ?></span></td>
                    <td>
                        <?php if ($options): ?>
                            <form method="post" class="table-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <select name="status" required>
                                    <?php foreach ($options as $option): ?>
                                        <option value="<?= e($option[0]) ?>" <?= $option[0] === $current ? 'selected' : '' ?> <?= $option[2] ? 'disabled' : '' ?>><?= e($option[1]) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input name="advisor_notes" maxlength="500" placeholder="Write a note for the student" value="<?= e($r['advisor_notes'] ?? '') ?>">
                                <button class="button button-small button-primary" type="submit">Save</button>
                            </form>
                        <?php else: ?>
                            <div><?= e($r['advisor_notes'] ?: '—') ?></div>
                            <small class="table-sub">Final status — no further action</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="empty">No appointment requests yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php page_footer(); ?>
