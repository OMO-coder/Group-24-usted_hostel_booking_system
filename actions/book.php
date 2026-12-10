<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
if (current_user()['role'] !== 'student') redirect('admin.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('hostels.php');
verify_csrf();
$userId = (int)current_user()['id'];
$roomId = (int)($_POST['room_id'] ?? 0);
$pdo = db();
try {
    $pdo->beginTransaction();
    // Lock the student row so simultaneous requests from one student cannot create multiple active bookings.
    $u = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
    $u->execute([$userId]);
    $existing = $pdo->prepare("SELECT id FROM bookings WHERE user_id=? AND status='confirmed' LIMIT 1");
    $existing->execute([$userId]);
    if ($existing->fetch()) throw new RuntimeException('You already have an active booking. Cancel it before making another reservation.');
    // Lock the room row. This serialises competing bookings for the same room.
    $r = $pdo->prepare('SELECT r.*, h.is_active AS hostel_active FROM rooms r JOIN hostels h ON h.id=r.hostel_id WHERE r.id=? AND r.is_active=1 FOR UPDATE');
    $r->execute([$roomId]); $room = $r->fetch();
    if (!$room || !(int)$room['hostel_active']) throw new RuntimeException('This room is not currently available for booking.');
    if ($room['booking_mode'] === 'room') {
        $count = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND status='confirmed'");
        $count->execute([$roomId]);
        if ((int)$count->fetchColumn() > 0) throw new RuntimeException('Sorry, this room has just been booked by another student.');
        $bedNo = null;
    } else {
        $taken = $pdo->prepare("SELECT bed_number FROM bookings WHERE room_id=? AND status='confirmed' AND bed_number IS NOT NULL");
        $taken->execute([$roomId]);
        $used = array_map('intval', $taken->fetchAll(PDO::FETCH_COLUMN));
        $bedNo = null;
        for ($i=1; $i <= (int)$room['capacity']; $i++) if (!in_array($i,$used,true)) { $bedNo=$i; break; }
        if ($bedNo === null) throw new RuntimeException('Sorry, all beds in this room have been booked.');
    }
    $code = booking_code();
    $ins = $pdo->prepare("INSERT INTO bookings (booking_code,user_id,room_id,bed_number,status) VALUES (?,?,?,?,'confirmed')");
    $ins->execute([$code,$userId,$roomId,$bedNo]);
    $pdo->commit();
    create_notification($userId, 'Your hostel booking is confirmed. Reference: ' . $code);
    set_flash('Booking confirmed! Your reference is ' . $code);
    redirect('my_bookings.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash($e->getMessage(),'error');
    redirect('hostels.php');
}
