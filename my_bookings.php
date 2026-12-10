<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (current_user()['role'] === 'admin') redirect('admin.php');
$stmt = db()->prepare("SELECT b.*,h.name hostel_name,r.room_number,r.booking_mode,r.price,r.price_unit,
 (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id=b.id AND p.status='successful') AS paid
 FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
 WHERE b.user_id=? ORDER BY b.created_at DESC");
$stmt->execute([current_user()['id']]); $bookings=$stmt->fetchAll();
$pageTitle='My bookings';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">STUDENT PORTAL</span><h1>My bookings</h1><p class="muted">View your reservation history, payments and current booking status.</p></div><a class="btn primary" href="<?= BASE_URL ?>/hostels.php">Find a hostel</a></div>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Hostel / Room</th><th>Reserved</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($bookings as $b):
 $price=(float)$b['price']; $paid=(float)$b['paid'];
 if($paid>=$price && $price>0 || $price==0){ $payLabel='PAID'; $payClass='confirmed'; }
 elseif($paid>0){ $payLabel='PART PAID'; $payClass='available'; }
 else { $payLabel='UNPAID'; $payClass='full'; }
?><tr><td><b><?= e($b['booking_code']) ?></b></td><td><?= e($b['hostel_name']) ?><small>Room <?= e($b['room_number']) ?><?= $b['bed_number'] ? ' · Bed '.$b['bed_number'] : '' ?></small></td><td><?= e(date('d M Y, H:i',strtotime($b['created_at']))) ?></td>
<td><?php if($b['status']==='confirmed'): ?><span class="status <?= $payClass ?>"><?= $payLabel ?></span><small><?= money($paid) ?> of <?= money($price) ?></small><?php else: ?><span class="muted">—</span><?php endif; ?></td>
<td><span class="status <?= e($b['status']) ?>"><?= strtoupper(e($b['status'])) ?></span></td>
<td><?php if($b['status']==='confirmed'): ?><a class="btn small primary" href="<?= BASE_URL ?>/pay.php?booking=<?= (int)$b['id'] ?>"><?= $paid>=$price ? 'Receipts' : 'Pay now' ?></a> <form method="post" action="<?= BASE_URL ?>/actions/cancel.php" style="display:inline" onsubmit="return confirm('Cancel this booking?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn small danger">Cancel</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$bookings): ?><tr><td colspan="6" class="empty-cell">You have not made any bookings yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
 
