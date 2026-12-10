<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $studentId = trim($_POST['student_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $studentId === '' || strlen($password) < 8) {
        $error = 'Complete all required fields. Password must contain at least 8 characters.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (full_name,email,student_id,phone,password,role) VALUES (?,?,?,?,?,'student')");
            $stmt->execute([$name,$email,$studentId,$phone,password_hash($password,PASSWORD_DEFAULT)]);
            set_flash('Account created successfully. You can now sign in.');
            redirect('login.php');
        } catch (PDOException $e) { $error = 'Email or student ID is already registered.'; }
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow card"><span class="eyebrow">STUDENT ACCESS</span><h1>Create your account</h1><p class="muted">Register with your student details to access hostel bookings.</p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Full name<input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></label>
<label>Student ID<input name="student_id" required value="<?= e($_POST['student_id'] ?? '') ?>"></label>
<label>Email address<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
<label>Phone number <span class="muted">(optional)</span><input name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" minlength="8" required></label>
<button class="btn primary full">Create account</button>
</form><p class="small-note">Already registered? <a href="<?= BASE_URL ?>/login.php">Sign in</a></p></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
