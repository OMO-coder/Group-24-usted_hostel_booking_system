<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$rows=db()->query("SELECT b.*,u.full_name,u.student_id,u.email,h.name hostel_name,r.room_number
 FROM bookings b JOIN users u ON u.id=b.user_id JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
 ORDER BY b.created_at DESC")->fetchAll();
$pageTitle='Booking reports';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ADMINISTRATION / REPORTS</span><h1>Booking records</h1><p class="muted">All student reservations and their current status.</p></div><a class="btn secondary" href="<?=BASE_URL?>/admin.php">Back to dashboard</a></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Hostel / Room</th><th>Booking reference</th><th>Created</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['full_name'])?></b><small><?=e($r['student_id'])?> · <?=e($r['email'])?></small></td><td><?=e($r['hostel_name'])?><small>Room <?=e($r['room_number'])?><?= $r['bed_number']?' · Bed '.$r['bed_number']:''?></small></td><td><?=e($r['booking_code'])?></td><td><?=e(date('d M Y H:i',strtotime($r['created_at'])))?></td><td><span class="status <?=e($r['status'])?>"><?=strtoupper(e($r['status']))?></span></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="5" class="empty-cell">No booking records found.</td></tr><?php endif;?></tbody></table></div>
<?php require __DIR__.'/includes/footer.php';?>
