<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password']) && $user['is_active']) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>(int)$user['id'],'name'=>$user['full_name'],'email'=>$user['email'],'role'=>$user['role']];
        redirect('dashboard.php');
    }
    $error = 'Invalid email, password or inactive account.';
}
$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow card"><span class="eyebrow">WELCOME BACK</span><h1>Sign in</h1><p class="muted">Access your hostel booking dashboard.</p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Email address<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required></label>
<button class="btn primary full">Sign in</button></form>
<p class="small-note">New student? <a href="<?= BASE_URL ?>/register.php">Create an account</a></p></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
