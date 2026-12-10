<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= BASE_URL ?>/index.php"><span class="brand-mark">U</span><span>USTED <small>HOSTEL PORTAL</small></span></a>
  <nav>
    <?php if ($user): ?>
      <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
      <?php if ($user['role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>/admin.php">Administration</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/hostels.php">Find a hostel</a>
        <a href="<?= BASE_URL ?>/my_bookings.php">My bookings</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/change_password.php">Change password</a>
      <a href="<?= BASE_URL ?>/logout.php" class="nav-cta">Sign out</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Sign in</a>
      <a href="<?= BASE_URL ?>/register.php" class="nav-cta">Create account</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
