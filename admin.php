<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$pdo=db();
$hostels=(int)$pdo->query('SELECT COUNT(*) FROM hostels')->fetchColumn();
$rooms=(int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$students=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$active=(int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn();
$recent=$pdo->query("SELECT b.booking_code,b.created_at,b.status,u.full_name,u.student_id,h.name hostel_name,r.room_number
 FROM bookings b JOIN users u ON u.id=b.user_id JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
 ORDER BY b.created_at DESC LIMIT 10")->fetchAll();
$pageTitle='Administration';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">CONTROL PANEL</span><h1>Administration</h1><p class="muted">Manage university hostel listings and monitor reservations.</p></div><span class="status confirmed">ADMIN</span></div>
<div class="stats"><div class="stat"><span>Hostels</span><b><?= $hostels ?></b></div><div class="stat"><span>Room listings</span><b><?= $rooms ?></b></div><div class="stat"><span>Students</span><b><?= $students ?></b></div><div class="stat"><span>Active bookings</span><b><?= $active ?></b></div></div>
<div class="admin-grid">
<section class="card"><h2>Manage accommodation</h2><p class="muted">Create hostel listings and add rooms with either whole-room or individual-bed booking.</p><div class="actions"><a class="btn primary" href="<?= BASE_URL ?>/admin_hostels.php">Manage hostels</a><a class="btn secondary" href="<?= BASE_URL ?>/admin_rooms.php">Manage rooms</a></div></section>
<section class="card"><h2>Reports</h2><p class="muted">Review student reservations and current occupancy.</p><div class="actions"><a class="btn secondary" href="<?= BASE_URL ?>/admin_bookings.php">View all bookings</a><a class="btn secondary" href="<?= BASE_URL ?>/admin_payments.php">View payments</a></div></section>
</div>
<section class="card"><div class="section-title"><h2>Recent bookings</h2><a class="text-link" href="<?= BASE_URL ?>/admin_bookings.php">View all →</a></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Hostel / Room</th><th>Reference</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach($recent as $b): ?><tr><td><?= e($b['full_name']) ?><small><?= e($b['student_id']) ?></small></td><td><?= e($b['hostel_name']) ?><small>Room <?= e($b['room_number']) ?></small></td><td><?= e($b['booking_code']) ?></td><td><?= e(date('d M Y',strtotime($b['created_at']))) ?></td><td><span class="status <?= e($b['status']) ?>"><?= strtoupper(e($b['status'])) ?></span></td></tr><?php endforeach; ?>
<?php if(!$recent): ?><tr><td colspan="5" class="empty-cell">No bookings yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
