<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

// ── Handle POST actions ────────────────────────────────────────────
$act = $_POST['act'] ?? $_GET['act'] ?? '';
$id  = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($act==='add_type') {
        $name  = sanitize($_POST['type_name']);
        $desc  = sanitize($_POST['description']);
        $price = (float)$_POST['base_price'];
        $occ   = (int)$_POST['max_occupancy'];
        $am    = sanitize($_POST['amenities']);
        mysqli_query($conn,"INSERT INTO room_types (type_name,description,base_price,max_occupancy,amenities)
            VALUES ('$name','$desc',$price,$occ,'$am')");
        $_SESSION['alert']=['msg'=>'Room type added!','type'=>'success'];
    } elseif ($act==='edit_type') {
        $name  = sanitize($_POST['type_name']);
        $desc  = sanitize($_POST['description']);
        $price = (float)$_POST['base_price'];
        $occ   = (int)$_POST['max_occupancy'];
        $am    = sanitize($_POST['amenities']);
        mysqli_query($conn,"UPDATE room_types SET type_name='$name',description='$desc',
            base_price=$price,max_occupancy=$occ,amenities='$am' WHERE room_type_id=$id");
        $_SESSION['alert']=['msg'=>'Room type updated!','type'=>'success'];
    } elseif ($act==='add_room') {
        $num   = sanitize($_POST['room_number']);
        $tid   = (int)$_POST['room_type_id'];
        $floor = (int)$_POST['floor_number'];
        $stat  = sanitize($_POST['status']);
        mysqli_query($conn,"INSERT INTO rooms (room_number,room_type_id,floor_number,status)
            VALUES ('$num',$tid,$floor,'$stat')");
        $_SESSION['alert']=['msg'=>'Room added!','type'=>'success'];
    } elseif ($act==='edit_room') {
        $num   = sanitize($_POST['room_number']);
        $tid   = (int)$_POST['room_type_id'];
        $floor = (int)$_POST['floor_number'];
        $stat  = sanitize($_POST['status']);
        mysqli_query($conn,"UPDATE rooms SET room_number='$num',room_type_id=$tid,
            floor_number=$floor,status='$stat' WHERE room_id=$id");
        $_SESSION['alert']=['msg'=>'Room updated!','type'=>'success'];
    }
    header('Location: rooms.php'); exit();
}

if ($act==='del_type' && $id) {
    mysqli_query($conn,"DELETE FROM room_types WHERE room_type_id=$id");
    $_SESSION['alert']=['msg'=>'Room type deleted.','type'=>'warning'];
    header('Location: rooms.php'); exit();
}
if ($act==='del_room' && $id) {
    mysqli_query($conn,"DELETE FROM rooms WHERE room_id=$id");
    $_SESSION['alert']=['msg'=>'Room deleted.','type'=>'warning'];
    header('Location: rooms.php'); exit();
}

// Edit prefill
$editType = $editRoom = null;
if ($act==='edit_type' && $id) $editType = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM room_types WHERE room_type_id=$id"));
if ($act==='edit_room' && $id) $editRoom = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM rooms WHERE room_id=$id"));

$types = mysqli_query($conn,"SELECT * FROM room_types ORDER BY base_price");
$rooms = mysqli_query($conn,
    "SELECT r.*,rt.type_name,rt.base_price FROM rooms r
     LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id
     ORDER BY r.floor_number, r.room_number");
$typesForSelect = mysqli_query($conn,"SELECT * FROM room_types ORDER BY type_name");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='Rooms & Types';
include 'layout_head.php';
?>

<div class="row g-3">
  <!-- Left: Add/Edit Form -->
  <div class="col-lg-4">
    <!-- Room Type Form -->
    <div class="form-card">
      <h5><i class="fas fa-layer-group me-2" style="color:#C9A84C;"></i>
        <?= $editType ? 'Edit Room Type' : 'Add Room Type' ?>
      </h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editType ? 'edit_type' : 'add_type' ?>">
        <?php if ($editType): ?><input type="hidden" name="id" value="<?= $editType['room_type_id'] ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Type Name *</label>
          <input type="text" class="form-control" name="type_name" required value="<?= htmlspecialchars($editType['type_name'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($editType['description'] ?? '') ?></textarea>
        </div>
        <div class="row g-2 mb-2">
          <div class="col">
            <label class="form-label">Base Price (₹) *</label>
            <input type="number" class="form-control" name="base_price" step="0.01" required value="<?= $editType['base_price'] ?? '' ?>">
          </div>
          <div class="col">
            <label class="form-label">Max Occupancy *</label>
            <input type="number" class="form-control" name="max_occupancy" min="1" required value="<?= $editType['max_occupancy'] ?? 2 ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Amenities (comma separated)</label>
          <input type="text" class="form-control" name="amenities" placeholder="AC,TV,WiFi,Minibar" value="<?= htmlspecialchars($editType['amenities'] ?? '') ?>">
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editType ? 'Update Type' : 'Add Room Type' ?></button>
        <?php if ($editType): ?><a href="rooms.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel Edit</a><?php endif; ?>
      </form>
    </div>

    <!-- Add Room Form -->
    <div class="form-card">
      <h5><i class="fas fa-door-open me-2" style="color:#C9A84C;"></i>
        <?= $editRoom ? 'Edit Room' : 'Add Room' ?>
      </h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editRoom ? 'edit_room' : 'add_room' ?>">
        <?php if ($editRoom): ?><input type="hidden" name="id" value="<?= $editRoom['room_id'] ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Room Number *</label>
          <input type="text" class="form-control" name="room_number" required value="<?= htmlspecialchars($editRoom['room_number'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Room Type *</label>
          <select class="form-select" name="room_type_id" required>
            <?php $t2 = mysqli_query($conn,"SELECT * FROM room_types"); while($t=mysqli_fetch_assoc($t2)): ?>
            <option value="<?=$t['room_type_id']?>" <?=($editRoom['room_type_id']??0)==$t['room_type_id']?'selected':''?>><?= htmlspecialchars($t['type_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label">Floor Number</label>
            <input type="number" class="form-control" name="floor_number" min="1" value="<?= $editRoom['floor_number'] ?? 1 ?>">
          </div>
          <div class="col">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
              <?php foreach(['available','occupied','maintenance'] as $s): ?>
              <option value="<?=$s?>" <?=($editRoom['status']??'available')===$s?'selected':''?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editRoom ? 'Update Room' : 'Add Room' ?></button>
        <?php if ($editRoom): ?><a href="rooms.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel Edit</a><?php endif; ?>
      </form>
    </div>
  </div>

  <!-- Right: Tables -->
  <div class="col-lg-8">
    <!-- Room Types Table -->
    <div class="tcard mb-3">
      <div class="tc-head">
        <h4><i class="fas fa-layer-group me-2" style="color:#C9A84C;"></i>Room Types</h4>
        <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($types) ?> types</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Type</th><th>Price/Night</th><th>Max Occ.</th><th>Amenities</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($t = mysqli_fetch_assoc($types)): ?>
          <tr>
            <td><strong><?= htmlspecialchars($t['type_name']) ?></strong><br><small style="color:#999;"><?= htmlspecialchars($t['description']) ?></small></td>
            <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($t['base_price'],0) ?></td>
            <td style="text-align:center;"><?= $t['max_occupancy'] ?></td>
            <td><small><?= htmlspecialchars($t['amenities']) ?></small></td>
            <td>
              <a href="?act=edit_type&id=<?=$t['room_type_id']?>" class="act-btn act-edit">Edit</a>
              <a href="?act=del_type&id=<?=$t['room_type_id']?>" class="act-btn act-del ms-1" onclick="return confirm('Delete this room type? All linked rooms will be removed.')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Rooms Table -->
    <div class="tcard">
      <div class="tc-head">
        <h4><i class="fas fa-door-open me-2" style="color:#C9A84C;"></i>All Rooms</h4>
        <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($rooms) ?> rooms</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Room #</th><th>Type</th><th>Floor</th><th>Price/Night</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($r = mysqli_fetch_assoc($rooms)): ?>
          <tr>
            <td><strong><?= htmlspecialchars($r['room_number']) ?></strong></td>
            <td><?= htmlspecialchars($r['type_name'] ?? '—') ?></td>
            <td style="text-align:center;"><?= $r['floor_number'] ?></td>
            <td style="color:#C9A84C;font-weight:700;">&#8377;<?= number_format($r['base_price'] ?? 0,0) ?></td>
            <td><span class="bs s-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
            <td>
              <a href="?act=edit_room&id=<?=$r['room_id']?>" class="act-btn act-edit">Edit</a>
              <a href="?act=del_room&id=<?=$r['room_id']?>" class="act-btn act-del ms-1" onclick="return confirm('Delete room <?= $r['room_number'] ?>?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
