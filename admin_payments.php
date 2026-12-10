<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$pdo = db();

$methods = [
    'mtn_momo' => 'MTN Mobile Money', 'telecel_cash' => 'Telecel Cash',
    'airteltigo_money' => 'AirtelTigo Money', 'bank' => 'Bank deposit',
];
$statusClass = ['successful' => 'confirmed', 'pending' => 'available', 'failed' => 'cancelled', 'refunded' => 'full'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    // action => [required current status, new status, student message]
    $rules = [
        'confirm' => ['pending', 'successful', 'was confirmed'],
        'reject'  => ['pending', 'failed', 'was rejected. Please contact the hostel office'],
        'refund'  => ['successful', 'refunded', 'has been refunded'],
    ];
    if (isset($rules[$action])) {
        [$from, $to, $text] = $rules[$action];
        $s = $pdo->prepare('SELECT user_id, payment_code, amount FROM payments WHERE id=? AND status=?');
        $s->execute([$id, $from]);
        $p = $s->fetch();
        if ($p) {
            $pdo->prepare('UPDATE payments SET status=? WHERE id=? AND status=?')->execute([$to, $id, $from]);
            $pdo->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)')
                ->execute([$p['user_id'], "Payment {$p['payment_code']} of " . money($p['amount']) . " {$text}."]);
            set_flash('Payment updated.');
        } else {
            set_flash('That payment can no longer be changed.', 'error');
        }
    }
    redirect('admin_payments.php');
}

$totals = $pdo->query("SELECT
  COALESCE(SUM(CASE WHEN status='successful' THEN amount END),0) collected,
  COALESCE(SUM(CASE WHEN status='pending' THEN amount END),0) pending_amount,
  SUM(status='pending') pending_count
  FROM payments")->fetch();

$rows = $pdo->query("SELECT p.*, u.full_name, u.student_id, h.name hostel_name, r.room_number, b.status booking_status, b.booking_code
 FROM payments p JOIN users u ON u.id=p.user_id JOIN bookings b ON b.id=p.booking_id
 JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
 ORDER BY (p.status='pending') DESC, p.created_at DESC")->fetchAll();

$pageTitle = 'Payments';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ADMINISTRATION / REPORTS</span><h1>Payments</h1><p class="muted">Monitor student payments and confirm bank deposits.</p></div><a class="btn secondary" href="<?= BASE_URL ?>/admin.php">Back to dashboard</a></div>
<div class="stats">
  <div class="stat"><span>Collected</span><b><?= money($totals['collected']) ?></b></div>
  <div class="stat"><span>Awaiting confirmation</span><b><?= money($totals['pending_amount']) ?></b></div>
  <div class="stat"><span>Pending payments</span><b><?= (int)$totals['pending_count'] ?></b></div>
</div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Hostel / Room</th><th>Payment</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr>
<td><b><?= e($p['full_name']) ?></b><small><?= e($p['student_id']) ?></small></td>
<td><?= e($p['hostel_name']) ?><small>Room <?= e($p['room_number']) ?> · <?= e($p['booking_code']) ?><?= $p['booking_status'] === 'cancelled' ? ' · CANCELLED' : '' ?></small></td>
<td><b><?= e($p['payment_code']) ?></b><small><?= e($methods[$p['method']] ?? $p['method']) ?> · <?= e($p['reference']) ?> · <?= e(date('d M Y H:i', strtotime($p['created_at']))) ?></small></td>
<td><?= money($p['amount']) ?></td>
<td><span class="status <?= e($statusClass[$p['status']] ?? 'full') ?>"><?= strtoupper(e($p['status'])) ?></span></td>
<td>
<?php
$buttons = [];
if ($p['status'] === 'pending') { $buttons = ['confirm' => ['Confirm', 'primary'], 'reject' => ['Reject', 'danger']]; }
elseif ($p['status'] === 'successful' && $p['booking_status'] === 'cancelled') { $buttons = ['refund' => ['Mark refunded', 'secondary']]; }
foreach ($buttons as $act => [$label, $cls]): ?>
<form method="post" style="display:inline" onsubmit="return confirm('<?= e($label) ?> this payment?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="<?= e($act) ?>"><button class="btn small <?= e($cls) ?>"><?= e($label) ?></button></form>
<?php endforeach; if (!$buttons): ?><span class="muted">—</span><?php endif; ?>
</td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="empty-cell">No payments recorded yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
