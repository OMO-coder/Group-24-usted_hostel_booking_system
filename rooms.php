<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (current_user()['role'] === 'admin') redirect('admin.php');
$hostelId = (int)($_GET['hostel'] ?? 0);
$stmt = db()->prepare('SELECT * FROM hostels WHERE id=? AND is_active=1');
$stmt->execute([$hostelId]);
$hostel = $stmt->fetch();
if (!$hostel) { set_flash('Hostel not found.','error'); redirect('hostels.php'); }
$q = db()->prepare("SELECT r.*,
 (SELECT COUNT(*) FROM bookings b WHERE b.room_id=r.id AND b.status='confirmed' AND (r.booking_mode='room' OR b.bed_number IS NOT NULL)) AS booked_count
 FROM rooms r WHERE r.hostel_id=? AND r.is_active=1 ORDER BY r.room_number");
$q->execute([$hostelId]); $rooms = $q->fetchAll();
$pageTitle = 'Rooms';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow"><a href="<?= BASE_URL ?>/hostels.php">HOSTELS</a> / ROOM LIST</span><h1><?= e($hostel['name']) ?></h1><p class="muted"><?= e($hostel['location']) ?></p></div></div>
<?php if (!$rooms): ?><div class="card empty"><h2>No rooms listed</h2><p class="muted">There are currently no active room listings for this hostel.</p></div><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>Room</th><th>Type</th><th>Booking option</th><th>Price</th><th>Availability</th><th></th></tr></thead><tbody>
<?php foreach ($rooms as $r):
$occupied = (int)$r['booked_count'];
$available = $r['booking_mode']==='room' ? ($occupied ? 0 : 1) : max(0,(int)$r['capacity']-$occupied);
?>
<tr><td><b><?= e($r['room_number']) ?></b><small><?= e($r['description']) ?></small></td><td><?= e($r['room_type']) ?></td><td><?= $r['booking_mode']==='bed' ? 'Individual bed' : 'Entire room' ?></td><td><?= money($r['price']) ?> <small>/ <?= e($r['price_unit']) ?></small></td><td><span class="status <?= $available>0?'available':'full' ?>"><?= $available ?> available</span></td><td><?php if ($available>0): ?><form method="post" action="<?= BASE_URL ?>/actions/book.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>"><button class="btn small primary">Book now</button></form><?php else: ?><span class="muted">Fully booked</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
