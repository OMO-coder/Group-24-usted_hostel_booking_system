<?php
require_once __DIR__ . '/includes/functions.php';
$message = '';
try {
    $count = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($count === 0) {
        $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $stmt = db()->prepare("INSERT INTO users (full_name,email,student_id,phone,password,role) VALUES (?,?,?,?,?,'admin')");
        $stmt->execute(['System Administrator','admin@usted.edu.gh','ADMIN001','', $hash]);
        $message = 'Administrator account created.';
    } else {
        $message = 'An administrator account already exists. No changes were made.';
    }
} catch (Throwable $e) {
    $message = 'Setup could not complete. Confirm that you imported database.sql and updated config.php. Details: ' . $e->getMessage();
}
$pageTitle = 'Setup';
require __DIR__ . '/includes/header.php';
?>
<div class="narrow card">
<h1>Initial system setup</h1><div class="alert info"><?= e($message) ?></div>
<p><b>Default administrator login</b></p>
<p>Email: <code>admin@usted.edu.gh</code><br>Password: <code>Admin@123</code></p>
<p class="small-note">Sign in and change the default password. For security, delete or rename setup.php after setup.</p>
<a class="btn primary" href="<?= BASE_URL ?>/login.php">Go to sign in</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
