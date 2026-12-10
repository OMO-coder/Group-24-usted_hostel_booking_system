<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $current=$_POST['current_password']??'';
    $new=$_POST['new_password']??'';
    $confirm=$_POST['confirm_password']??'';
    $q=db()->prepare('SELECT password FROM users WHERE id=?');
    $q->execute([current_user()['id']]);
    $hash=$q->fetchColumn();
    if(!$hash || !password_verify($current,$hash)) $error='Your current password is incorrect.';
    elseif(strlen($new)<8) $error='The new password must contain at least 8 characters.';
    elseif($new!==$confirm) $error='The new passwords do not match.';
    else {
        $u=db()->prepare('UPDATE users SET password=? WHERE id=?');
        $u->execute([password_hash($new,PASSWORD_DEFAULT),current_user()['id']]);
        set_flash('Your password has been changed successfully.');
        redirect('dashboard.php');
    }
}
$pageTitle='Change password';
require __DIR__.'/includes/header.php';
?>
<div class="narrow card"><span class="eyebrow">ACCOUNT SECURITY</span><h1>Change password</h1>
<p class="muted">Choose a strong password with at least eight characters.</p>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<label>Current password<input type="password" name="current_password" required></label>
<label>New password<input type="password" name="new_password" minlength="8" required></label>
<label>Confirm new password<input type="password" name="confirm_password" minlength="8" required></label>
<button class="btn primary full">Update password</button></form></div>
<?php require __DIR__.'/includes/footer.php';?>
