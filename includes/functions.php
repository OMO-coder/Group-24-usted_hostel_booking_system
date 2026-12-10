<?php
require_once __DIR__ . '/db.php';

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $path): never {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (!current_user()) {
        set_flash('Please log in to continue.', 'warning');
        redirect('login.php');
    }
}
function require_admin(): void {
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied.');
    }
}
function set_flash(string $message, string $type='success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function get_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your form session expired. Go back, refresh the page and try again.');
    }
}
function money($amount): string {
    return 'GH₵ ' . number_format((float)$amount, 2);
}
function booking_code(): string {
    return 'UST-' . strtoupper(bin2hex(random_bytes(4)));
}
function create_notification(int $userId, string $message): void {
    $stmt = db()->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $stmt->execute([$userId, $message]);
    // Optional live SMS integration. Configure Twilio values in config.php to enable.
    if (defined('TWILIO_SID') && defined('TWILIO_TOKEN') && defined('TWILIO_FROM')) {
        $phoneStmt = db()->prepare('SELECT phone FROM users WHERE id = ?');
        $phoneStmt->execute([$userId]);
        $phone = $phoneStmt->fetchColumn();
        if ($phone) {
            $ch = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . TWILIO_SID . '/Messages.json');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query(['To' => $phone, 'From' => TWILIO_FROM, 'Body' => $message]),
                CURLOPT_USERPWD => TWILIO_SID . ':' . TWILIO_TOKEN,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}
function active_booking_for_user(int $userId): ?array {
    $stmt = db()->prepare("SELECT b.*, h.name AS hostel_name, r.room_number
        FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN hostels h ON h.id=r.hostel_id
        WHERE b.user_id=? AND b.status='confirmed' ORDER BY b.created_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}
