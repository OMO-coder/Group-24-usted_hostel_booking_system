<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
if ($user['role'] === 'admin') redirect('admin.php');
$pdo = db();
$bookingId = (int)($_GET['booking'] ?? $_POST['booking_id'] ?? 0);

$methods = [
    'mtn_momo'         => 'MTN Mobile Money',
    'telecel_cash'     => 'Telecel Cash',
    'airteltigo_money' => 'AirtelTigo Money',
    'bank'             => 'Bank deposit (needs admin confirmation)',
];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $method = $_POST['method'] ?? '';
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $ref    = trim($_POST['reference'] ?? '');

    if (!isset($methods[$method])) {
        $error = 'Choose a payment method.';
    } elseif ($amount < 1) {
        $error = 'Enter an amount of at least GH₵ 1.00.';
    } elseif ($method !== 'bank' && !preg_match('/^(0|\+233)\d{9}$/', $ref)) {
        $error = 'Enter a valid mobile money number, e.g. 0241234567.';
    } elseif ($method === 'bank' && strlen($ref) < 4) {
        $error = 'Enter the bank deposit slip or transaction reference.';
    } else {
        try {
            $pdo->beginTransaction();
            // Lock the booking row so two payments cannot overpay at the same time.
            $lock = $pdo->prepare("SELECT b.status, r.price FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.id=? AND b.user_id=? FOR UPDATE");
            $lock->execute([$bookingId, $user['id']]);
            $row = $lock->fetch();
            if (!$row || $row['status'] !== 'confirmed') {
                throw new RuntimeException('This booking cannot accept payments.');
            }
            $s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=? AND status IN ('successful','pending')");
            $s->execute([$bookingId]);
            $balance = round((float)$row['price'] - (float)$s->fetchColumn(), 2);
            if ($balance <= 0) {
                throw new RuntimeException('This booking is already fully paid.');
            }
            if ($amount > $balance + 0.001) {
                throw new RuntimeException('Amount is more than the outstanding balance of ' . money($balance) . '.');
            }
            // Demo mode: mobile money is simulated and succeeds immediately.
            // Bank deposits stay pending until an administrator confirms them.
            $status = $method === 'bank' ? 'pending' : 'successful';
            $code = 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
            $ins = $pdo->prepare('INSERT INTO payments(payment_code,booking_id,user_id,amount,method,reference,status) VALUES(?,?,?,?,?,?,?)');
            $ins->execute([$code, $bookingId, $user['id'], $amount, $method, $ref, $status]);
            $msg = $status === 'successful'
                ? "Payment {$code} of " . money($amount) . ' received.'
                : "Payment {$code} of " . money($amount) . ' submitted and awaiting confirmation.';
            $n = $pdo->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)');
            $n->execute([$user['id'], $msg]);
            $pdo->commit();
            set_flash($msg);
            redirect('pay.php?booking=' . $bookingId);
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Payment could not be recorded. Please try again.';
        }
    }
}

$q = $pdo->prepare("SELECT b.*, h.name hostel_name, r.room_number, r.price, r.price_unit,
 (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id=b.id AND p.status='successful') paid,
 (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id=b.id AND p.status='pending') pending
 FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
 WHERE b.id=? AND b.user_id=?");
$q->execute([$bookingId, $user['id']]);
$b = $q->fetch();
if (!$b) { set_flash('Booking not found.', 'error'); redirect('my_bookings.php'); }

$price   = (float)$b['price'];
$paid    = (float)$b['paid'];
$pending = (float)$b['pending'];
$balance = max(0, round($price - $paid - $pending, 2));
$canPay  = $b['status'] === 'confirmed' && $balance > 0;

$h = $pdo->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY created_at DESC');
$h->execute([$bookingId]);
$history = $h->fetchAll();
$statusClass = ['successful' => 'confirmed', 'pending' => 'available', 'failed' => 'cancelled', 'refunded' => 'full'];
// Labels for the history table (Paystack is not in the manual form above).
$allMethods = $methods + ['paystack' => 'Paystack (card / mobile money)'];

$pageTitle = 'Payment';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow"><a href="<?= BASE_URL ?>/my_bookings.php">MY BOOKINGS</a> / PAYMENT</span><h1>Pay for your hostel</h1><p class="muted"><?= e($b['hostel_name']) ?> · Room <?= e($b['room_number']) ?> · Ref <?= e($b['booking_code']) ?></p></div><a class="btn secondary" href="<?= BASE_URL ?>/my_bookings.php">Back to bookings</a></div>

<div class="stats">
  <div class="stat"><span>Total fee (<?= e($b['price_unit']) ?>)</span><b><?= money($price) ?></b></div>
  <div class="stat"><span>Paid</span><b><?= money($paid) ?></b></div>
  <div class="stat"><span>Awaiting confirmation</span><b><?= money($pending) ?></b></div>
  <div class="stat"><span>Balance</span><b><?= money($balance) ?></b></div>
</div>

<div class="admin-grid">
<section class="card"><h2>Make a payment</h2>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if ($b['status'] !== 'confirmed'): ?>
  <div class="alert warning">This booking is cancelled, so payments are closed.</div>
<?php elseif ($balance <= 0): ?>
  <div class="alert info"><?= $pending > 0 ? 'Your remaining payment is awaiting confirmation.' : 'This booking is fully paid. Thank you!' ?></div>
<?php else: ?>
  <p class="muted">You can pay in full or in instalments until the balance is cleared.</p>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
    <label>Payment method
      <select name="method" required>
        <?php foreach ($methods as $k => $label): ?><option value="<?= e($k) ?>" <?= (($_POST['method'] ?? '') === $k) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <label>Amount (GH₵)<input type="number" name="amount" min="1" max="<?= e((string)$balance) ?>" step="0.01" value="<?= e($_POST['amount'] ?? (string)$balance) ?>" required></label>
    <label>Mobile money number or bank slip reference<input name="reference" required value="<?= e($_POST['reference'] ?? '') ?>" placeholder="e.g. 0241234567"></label>
    <button class="btn primary full">Pay now</button>
  </form>
  <p class="small-note">Demonstration mode: mobile money payments are simulated and no real money is charged.</p>
  <?php require_once __DIR__ . '/includes/paystack.php'; if (paystack_is_configured()): ?>
  <hr>
  <h3>Or pay with Paystack</h3>
  <p class="muted">Card or mobile money on Paystack's secure page. Test mode: no real money is charged.</p>
  <form method="post" action="<?= BASE_URL ?>/paystack_start.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
    <label>Amount (GH₵)<input type="number" name="amount" min="1" max="<?= e((string)$balance) ?>" step="0.01" value="<?= e((string)$balance) ?>" required></label>
    <button class="btn secondary full">Pay with Paystack</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</section>

<section class="card"><h2>Payment history</h2>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach ($history as $p): ?><tr><td><b><?= e($p['payment_code']) ?></b></td><td><?= e($allMethods[$p['method']] ?? $p['method']) ?><small><?= e($p['reference']) ?></small></td><td><?= money($p['amount']) ?></td><td><?= e(date('d M Y, H:i', strtotime($p['created_at']))) ?></td><td><span class="status <?= e($statusClass[$p['status']] ?? 'full') ?>"><?= strtoupper(e($p['status'])) ?></span></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="5" class="empty-cell">No payments made yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
