<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$rows = $pdo->query('SELECT l.*, u.full_name AS actor_name, u.role AS actor_role FROM audit_logs l LEFT JOIN users u ON u.id=l.actor_user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 250')->fetchAll();
page_title('Audit Log');
?>
<div class="page-heading"><div><div class="eyebrow">SYSTEM OVERSIGHT</div><h1>Audit log</h1><p class="muted">A traceable history of key academic and advising actions. Latest 250 events are shown.</p></div></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Date & time</th><th>Actor</th><th>Action</th><th>Area</th><th>Record</th><th>Description</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['actor_name'] ?: 'Deleted account') ?><small class="table-sub"><?= e($r['actor_role'] ?: '') ?></small></td><td><span class="status-pill"><?= e($r['action_type']) ?></span></td><td><?= e(ucwords(str_replace('_', ' ', $r['entity_type']))) ?></td><td><?= $r['entity_id'] === null ? '—' : e($r['entity_id']) ?></td><td><?= e($r['description']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="empty">No audit events recorded yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php page_footer(); ?>
