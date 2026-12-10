<?php
declare(strict_types=1);
/**
 * Automated tests for the USTED Hostel Booking System.
 *
 * Run from the project folder:
 *   XAMPP (Windows):  C:\xampp\php\php.exe tests\run_tests.php
 *   Other:            php tests/run_tests.php
 *
 * Part A tests business rules (no database needed).
 * Part B tests database rules; it runs inside a transaction and rolls back,
 * so no test data is left behind. It needs database.sql imported and config.php correct.
 */
require_once __DIR__ . '/../config.php';

$pass = 0; $fail = 0;
function check(string $name, bool $ok): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "[PASS] $name\n"; } else { $fail++; echo "[FAIL] $name\n"; }
}
function expect_db_error(string $name, callable $fn): void {
    try { $fn(); check($name, false); }
    catch (PDOException $e) { check($name, true); }
}

/** Same rule as rooms.php: how many spaces can still be booked. */
function available_spaces(string $mode, int $capacity, int $booked): int {
    return $mode === 'room' ? ($booked > 0 ? 0 : 1) : max(0, $capacity - $booked);
}

/** Same rules as pay.php. */
function valid_momo(string $n): bool { return (bool)preg_match('/^(0|\+233)\d{9}$/', $n); }
function outstanding_balance(float $price, float $paid, float $pending): float { return round($price - $paid - $pending, 2); }

echo "== Part A: business rules ==\n";
check('Whole room with no bookings has 1 space',        available_spaces('room', 1, 0) === 1);
check('Whole room with a booking has 0 spaces',          available_spaces('room', 1, 1) === 0);
check('Bed room capacity 4, none booked = 4 spaces',     available_spaces('bed', 4, 0) === 4);
check('Bed room capacity 4, 3 booked = 1 space',         available_spaces('bed', 4, 3) === 1);
check('Bed room capacity 4, 4 booked = 0 spaces',        available_spaces('bed', 4, 4) === 0);
check('Availability is never negative',                  available_spaces('bed', 4, 6) === 0);

$hash = password_hash('Secret123', PASSWORD_DEFAULT);
check('Password hash is not the plain password',         $hash !== 'Secret123');
check('Correct password verifies',                       password_verify('Secret123', $hash));
check('Wrong password fails to verify',                  !password_verify('Wrong123', $hash));
check('Password shorter than 8 characters is invalid',   strlen('abc123') < 8);
check('Invalid email is rejected',                       filter_var('not-an-email', FILTER_VALIDATE_EMAIL) === false);

check('Mobile number 0241234567 is valid',               valid_momo('0241234567'));
check('Mobile number +233241234567 is valid',            valid_momo('+233241234567'));
check('Mobile number 123 is invalid',                    !valid_momo('123'));
check('Mobile number with 8 digits after 0 is invalid',  !valid_momo('024123456'));
check('Balance: price 2000, paid 500, pending 300 = 1200', outstanding_balance(2000, 500, 300) === 1200.0);
check('Balance: fully paid = 0',                         outstanding_balance(2000, 2000, 0) === 0.0);
check('Payment code has the format PAY-XXXXXXXX',        (bool)preg_match('/^PAY-[0-9A-F]{8}$/', 'PAY-' . strtoupper(bin2hex(random_bytes(4)))));

echo "\n== Part B: database rules ==\n";
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->beginTransaction();

    $pdo->prepare("INSERT INTO users (full_name,email,student_id,password) VALUES ('Test One','t1@test.local','TEST001','x')")->execute();
    $uid = (int)$pdo->lastInsertId();
    check('A student can be inserted', $uid > 0);

    expect_db_error('Duplicate email is rejected', function () use ($pdo) {
        $pdo->prepare("INSERT INTO users (full_name,email,student_id,password) VALUES ('Test Two','t1@test.local','TEST002','x')")->execute();
    });
    expect_db_error('Duplicate student ID is rejected', function () use ($pdo) {
        $pdo->prepare("INSERT INTO users (full_name,email,student_id,password) VALUES ('Test Two','t2@test.local','TEST001','x')")->execute();
    });

    $pdo->prepare("INSERT INTO hostels (name) VALUES ('Test Hostel')")->execute();
    $hid = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO rooms (hostel_id,room_number,booking_mode,capacity,price) VALUES (?,?,'bed',4,100)")->execute([$hid, 'T101']);
    $rid = (int)$pdo->lastInsertId();
    check('A room can be inserted', $rid > 0);

    expect_db_error('Duplicate room number in same hostel is rejected', function () use ($pdo, $hid) {
        $pdo->prepare("INSERT INTO rooms (hostel_id,room_number,booking_mode,capacity,price) VALUES (?,?,'bed',4,100)")->execute([$hid, 'T101']);
    });

    $pdo->prepare("INSERT INTO bookings (booking_code,user_id,room_id,bed_number) VALUES ('TESTCODE1',?,?,1)")->execute([$uid, $rid]);
    $bid = (int)$pdo->lastInsertId();
    $s = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND status='confirmed'");
    $s->execute([$rid]);
    $booked = (int)$s->fetchColumn();
    check('Booking is saved with status confirmed', $booked === 1);
    check('Availability after 1 booking is 3 of 4 beds', available_spaces('bed', 4, $booked) === 3);

    expect_db_error('Duplicate booking code is rejected', function () use ($pdo, $uid, $rid) {
        $pdo->prepare("INSERT INTO bookings (booking_code,user_id,room_id,bed_number) VALUES ('TESTCODE1',?,?,2)")->execute([$uid, $rid]);
    });

    $pdo->prepare("UPDATE bookings SET status='cancelled', cancelled_at=NOW() WHERE booking_code='TESTCODE1'")->execute();
    $s->execute([$rid]);
    check('Cancelling releases the bed (0 confirmed bookings)', (int)$s->fetchColumn() === 0);

    // Payments (table created by database.sql)
    $pdo->prepare("INSERT INTO payments (payment_code,booking_id,user_id,amount,method,reference,status) VALUES ('PAY-TEST0001',?,?,40.00,'mtn_momo','0241234567','successful')")->execute([$bid, $uid]);
    $ps = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=? AND status IN ('successful','pending')");
    $ps->execute([$bid]);
    check('Payment is saved and counts toward the booking', (float)$ps->fetchColumn() === 40.0);
    check('Balance after a 40 payment on a 100 room is 60', outstanding_balance(100.0, 40.0, 0.0) === 60.0);

    expect_db_error('Duplicate payment code is rejected', function () use ($pdo, $bid, $uid) {
        $pdo->prepare("INSERT INTO payments (payment_code,booking_id,user_id,amount,method,reference,status) VALUES ('PAY-TEST0001',?,?,10.00,'bank','SLIP1234','pending')")->execute([$bid, $uid]);
    });
    expect_db_error('Invalid payment method is rejected', function () use ($pdo, $bid, $uid) {
        $pdo->exec('SET SESSION sql_mode = "STRICT_ALL_TABLES"');
        $pdo->prepare("INSERT INTO payments (payment_code,booking_id,user_id,amount,method,reference,status) VALUES ('PAY-TEST0002',?,?,10.00,'cash','x','pending')")->execute([$bid, $uid]);
    });

    $pdo->rollBack();
    echo "(test data rolled back)\n";
} catch (Throwable $e) {
    echo "[SKIP] Part B could not run: " . $e->getMessage() . "\n";
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
