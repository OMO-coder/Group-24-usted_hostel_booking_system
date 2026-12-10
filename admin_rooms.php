<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$error='';
$hostels=db()->query('SELECT id,name FROM hostels WHERE is_active=1 ORDER BY name')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $hostel=(int)($_POST['hostel_id']??0); $number=trim($_POST['room_number']??''); $type=trim($_POST['room_type']??'Standard'); $mode=$_POST['booking_mode']??'bed'; $capacity=max(1,(int)($_POST['capacity']??1)); $price=(float)($_POST['price']??0); $unit=$_POST['price_unit']??'academic_year'; $desc=trim($_POST['description']??'');
 if(!$hostel || $number==='' || $price<0 || !in_array($mode,['room','bed'],true)) $error='Enter valid room details.';
 else { try{$s=db()->prepare('INSERT INTO rooms(hostel_id,room_number,room_type,booking_mode,capacity,price,price_unit,description) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$hostel,$number,$type,$mode,$capacity,$price,$unit,$desc]);set_flash('Room added successfully.');redirect('admin_rooms.php');}catch(PDOException $e){$error='That room number already exists in this hostel.';} }
}
$list=db()->query('SELECT r.*,h.name hostel_name FROM rooms r JOIN hostels h ON h.id=r.hostel_id ORDER BY h.name,r.room_number')->fetchAll();
$pageTitle='Manage rooms';require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ADMINISTRATION</span><h1>Manage rooms</h1><p class="muted">Choose whether students reserve a whole room or an individual bed.</p></div><a class="btn secondary" href="<?=BASE_URL?>/admin.php">Back to dashboard</a></div>
<div class="admin-grid"><section class="card"><h2>Add a room</h2><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php if(!$hostels):?><div class="alert warning">Add a hostel first before creating rooms.</div><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<label>Hostel<select name="hostel_id" required><?php foreach($hostels as $h):?><option value="<?=$h['id']?>"><?=e($h['name'])?></option><?php endforeach;?></select></label>
<label>Room number<input name="room_number" required placeholder="e.g. A101"></label><label>Room type<input name="room_type" value="Standard"></label>
<label>Booking arrangement<select name="booking_mode"><option value="bed">Individual beds in shared room</option><option value="room">Entire room</option></select></label>
<label>Number of beds / capacity<input type="number" name="capacity" min="1" value="4" required></label>
<label>Price (GH₵)<input type="number" name="price" min="0" step="0.01" value="0" required></label>
<label>Price period<select name="price_unit"><option value="academic_year">Academic year</option><option value="semester">Semester</option><option value="month">Month</option></select></label>
<label>Description<textarea name="description" rows="3"></textarea></label><button class="btn primary">Save room</button></form><?php endif;?></section>
<section class="card"><h2>Room inventory</h2><div class="stack"><?php foreach($list as $r):?><div class="list-row"><div><b><?=e($r['hostel_name'])?> · <?=e($r['room_number'])?></b><small><?=e($r['room_type'])?> · <?=$r['booking_mode']==='bed'?'Bed booking':'Whole-room booking'?> · <?=money($r['price'])?></small></div><span class="status available"><?= (int)$r['capacity']?> capacity</span></div><?php endforeach;?><?php if(!$list):?><p class="muted">No rooms added yet.</p><?php endif;?></div></section></div>
<?php require __DIR__.'/includes/footer.php';?>
