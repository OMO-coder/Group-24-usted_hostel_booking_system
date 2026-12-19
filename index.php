<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('dashboard.php');
$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow">UNIVERSITY ACCOMMODATION PORTAL</span>
    <h1>Find your place.<br><em>Book with confidence.</em></h1>
    <p>Explore university hostel accommodation, check room availability and reserve a space online through a simple first-come, first-served process.</p>
    <div class="actions"><a class="btn primary" href="<?= BASE_URL ?>/register.php">Get started</a><a class="btn secondary" href="<?= BASE_URL ?>/login.php">Sign in</a></div>
    <p class="small-note">For demonstration purposes. Hostel details and availability are managed by the system administrator.</p>
  </div>
  <div class="hero-panel">
    <div class="panel-top"><span class="dot"></span><span class="dot"></span><span class="dot"></span><span class="panel-label">ACCOMMODATION</span></div>
    <div class="room-art"><div class="sun"></div><div class="building"><div class="roof"></div><div class="windows"><i></i><i></i><i></i><i></i><i></i><i></i></div><div class="door"></div></div></div>
    <div class="panel-bottom"><div><b>Simple booking</b><small>Check availability in one place</small></div><span class="check">✓</span></div>
  </div>
</section>
<section class="feature-grid">
  <article><span class="feature-icon">⌕</span><h3>Explore hostels</h3><p>View hostel details, facilities, room types and prices.</p></article>
  <article><span class="feature-icon">▦</span><h3>Check availability</h3><p>See available room spaces before making a reservation.</p></article>
  <article><span class="feature-icon">✓</span><h3>Book automatically</h3><p>Eligible bookings are confirmed using first-come, first-served allocation.</p></article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
