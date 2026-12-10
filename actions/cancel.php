<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('my_bookings.php');
verify_csrf();
$stmt = db()->prepare("UPDATE bookings SET status='cancelled', cancelled_at=NOW() WHERE id=? AND user_id=? AND status='confirmed'");
$stmt->execute([(int)($_POST['booking_id']??0),current_user()['id']]);
if ($stmt->rowCount()) {
    create_notification((int)current_user()['id'],'Your hostel booking has been cancelled.');
    set_flash('Your booking has been cancelled. The space is now available again.');
} else set_flash('Booking could not be cancelled.','error');
redirect('my_bookings.php');
