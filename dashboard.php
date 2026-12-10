<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
if ($user['role'] === 'admin') redirect('admin.php');
$active = active_booking_for_user((int)$user['id']);
$hostelCount = (int)db()->query('SELECT COUNT(*) FROM hostels WHERE is_active=1')->fetchColumn();
$roomCount = (int)db()->query('SELECT COUNT(*) FROM rooms WHERE is_active=1')->fetchColumn();
$pageTitle = 'Student dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">STUDENT PORTAL</span><h1>Hello, <?= e($user['name']) ?></h1><p class="muted">Manage your university accommodation from here.</p></div><a class="btn primary" href="<?= BASE_URL ?>/hostels.php">Find a hostel</a></div>
<div class="stats"><div class="stat"><span>Listed hostels</span><b><?= $hostelCount ?></b></div><div class="stat"><span>Active room listings</span><b><?= $roomCount ?></b></div><div class="stat"><span>My active booking</span><b><?= $active ? '1' : '0' ?></b></div></div>
<?php if ($active): ?><section class="card"><div class="section-title"><h2>Your confirmed booking</h2><span class="status confirmed">CONFIRMED</span></div><h3><?= e($active['hostel_name']) ?> · Room <?= e($active['room_number']) ?></h3><p>Booking reference: <b><?= e($active['booking_code']) ?></b></p><a href="<?= BASE_URL ?>/my_bookings.php" class="text-link">View booking details →</a></section>
<?php else: ?><section class="card empty"><div class="empty-icon">⌂</div><h2>You don't have an active booking</h2><p class="muted">Browse the available university hostels and reserve a room or bed.</p><a class="btn primary" href="<?= BASE_URL ?>/hostels.php">Browse hostels</a></section><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
