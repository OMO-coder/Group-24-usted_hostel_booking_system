<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
if (current_user()['role'] === 'admin') redirect('admin.php');
$hostels = db()->query("SELECT h.*, (SELECT COUNT(*) FROM rooms r WHERE r.hostel_id=h.id AND r.is_active=1) AS room_count FROM hostels h WHERE h.is_active=1 ORDER BY h.name")->fetchAll();
$pageTitle = 'Find a hostel';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACCOMMODATION DIRECTORY</span><h1>Find your hostel</h1><p class="muted">Browse university-owned hostel listings.</p></div></div>
<?php if (!$hostels): ?><div class="card empty"><h2>No hostels listed yet</h2><p class="muted">The administrator has not added hostel listings. Please check again later.</p></div><?php endif; ?>
<div class="cards">
<?php foreach ($hostels as $h): ?><article class="hostel-card"><div class="hostel-banner"><span>USTED · KUMASI CAMPUS</span><b>⌂</b></div><div class="hostel-content"><h2><?= e($h['name']) ?></h2><p class="muted"><?= e($h['location'] ?: 'Kumasi Campus') ?></p><p><?= e($h['description'] ?: 'University hostel accommodation.') ?></p><div class="card-meta"><span><?= (int)$h['room_count'] ?> room listings</span><a class="text-link" href="<?= BASE_URL ?>/rooms.php?hostel=<?= (int)$h['id'] ?>">View rooms →</a></div></div></article><?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
