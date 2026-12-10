<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $name=trim($_POST['name']??''); $location=trim($_POST['location']??''); $description=trim($_POST['description']??'');
 if($name==='') $error='Hostel name is required.';
 else { $s=db()->prepare('INSERT INTO hostels(name,location,description) VALUES(?,?,?)'); $s->execute([$name,$location,$description]); set_flash('Hostel added.'); redirect('admin_hostels.php'); }
}
$list=db()->query('SELECT h.*, (SELECT COUNT(*) FROM rooms r WHERE r.hostel_id=h.id) room_count FROM hostels h ORDER BY h.name')->fetchAll();
$pageTitle='Manage hostels'; require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ADMINISTRATION</span><h1>Manage hostels</h1><p class="muted">Add university-owned hostels to the directory.</p></div><a class="btn secondary" href="<?= BASE_URL ?>/admin.php">Back to dashboard</a></div>
<div class="admin-grid"><section class="card"><h2>Add a hostel</h2><?php if($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Hostel name<input name="name" required></label><label>Location<input name="location" placeholder="e.g. USTED Kumasi Campus"></label><label>Description<textarea name="description" rows="4"></textarea></label><button class="btn primary">Save hostel</button></form></section>
<section class="card"><h2>Existing hostels</h2><div class="stack"><?php foreach($list as $h): ?><div class="list-row"><div><b><?=e($h['name'])?></b><small><?=e($h['location'])?> · <?= (int)$h['room_count']?> rooms</small></div><span class="status <?= $h['is_active']?'available':'full'?>"><?= $h['is_active']?'ACTIVE':'INACTIVE'?></span></div><?php endforeach; ?><?php if(!$list): ?><p class="muted">No hostels added yet.</p><?php endif; ?></div></section></div>
<?php require __DIR__.'/includes/footer.php'; ?>
