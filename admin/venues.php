<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$act = $_POST['act'] ?? $_GET['act'] ?? '';
$id  = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$type= $_POST['vtype'] ?? $_GET['vtype'] ?? 'banquet';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $vtype = sanitize($_POST['vtype'] ?? 'banquet');
    $table = $vtype==='banquet' ? 'banquet_halls' : 'party_lawns';
    $nameField = $vtype==='banquet' ? 'hall_name' : 'lawn_name';
    $name  = sanitize($_POST['venue_name']);
    $cap   = (int)$_POST['capacity'];
    $area  = (int)($_POST['area_sqft'] ?? 0);
    $price = (float)$_POST['base_price'];
    $desc  = sanitize($_POST['description'] ?? '');
    $am    = sanitize($_POST['amenities'] ?? '');
    $stat  = sanitize($_POST['status'] ?? 'available');
    if ($act==='add_venue') {
        mysqli_query($conn,"INSERT INTO $table ($nameField,capacity,area_sqft,base_price,description,amenities,status)
            VALUES ('$name',$cap,$area,$price,'$desc','$am','$stat')");
        $_SESSION['alert']=['msg'=>ucfirst($vtype).' venue added!','type'=>'success'];
    } elseif ($act==='edit_venue') {
        $idField = $vtype==='banquet' ? 'hall_id' : 'lawn_id';
        mysqli_query($conn,"UPDATE $table SET $nameField='$name',capacity=$cap,area_sqft=$area,
            base_price=$price,description='$desc',amenities='$am',status='$stat' WHERE $idField=$id");
        $_SESSION['alert']=['msg'=>'Venue updated!','type'=>'success'];
    }
    header('Location: venues.php'); exit();
}

if ($act==='del_venue' && $id) {
    $vtype = $_GET['vtype'] ?? 'banquet';
    $table = $vtype==='banquet' ? 'banquet_halls' : 'party_lawns';
    $idField = $vtype==='banquet' ? 'hall_id' : 'lawn_id';
    mysqli_query($conn,"DELETE FROM $table WHERE $idField=$id");
    $_SESSION['alert']=['msg'=>'Venue deleted.','type'=>'warning'];
    header('Location: venues.php'); exit();
}

$editVenue = null;
if ($act==='edit_venue' && $id) {
    $vtype = $_GET['vtype'] ?? 'banquet';
    $table = $vtype==='banquet' ? 'banquet_halls' : 'party_lawns';
    $idField = $vtype==='banquet' ? 'hall_id' : 'lawn_id';
    $nameField = $vtype==='banquet' ? 'hall_name' : 'lawn_name';
    $row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT *, $nameField AS venue_name FROM $table WHERE $idField=$id"));
    $editVenue = $row;
    $type = $vtype;
}

$halls = mysqli_query($conn,"SELECT *,'hall_name' AS nf FROM banquet_halls ORDER BY hall_name");
$lawns = mysqli_query($conn,"SELECT *,'lawn_name' AS nf FROM party_lawns ORDER BY lawn_name");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='Venues';
include 'layout_head.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="form-card">
      <h5><i class="fas fa-building me-2" style="color:#C9A84C;"></i><?= $editVenue ? 'Edit Venue' : 'Add Venue' ?></h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editVenue ? 'edit_venue' : 'add_venue' ?>">
        <?php if ($editVenue): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Venue Type *</label>
          <select class="form-select" name="vtype">
            <option value="banquet" <?= $type==='banquet'?'selected':'' ?>>🏛️ Banquet Hall</option>
            <option value="lawn"    <?= $type==='lawn'?'selected':'' ?>>🌿 Party Lawn</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Venue Name *</label>
          <input type="text" class="form-control" name="venue_name" required value="<?= htmlspecialchars($editVenue['venue_name'] ?? '') ?>">
        </div>
        <div class="row g-2 mb-2">
          <div class="col">
            <label class="form-label">Capacity *</label>
            <input type="number" class="form-control" name="capacity" min="1" required value="<?= $editVenue['capacity'] ?? '' ?>">
          </div>
          <div class="col">
            <label class="form-label">Area (sq ft)</label>
            <input type="number" class="form-control" name="area_sqft" value="<?= $editVenue['area_sqft'] ?? '' ?>">
          </div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col">
            <label class="form-label">Base Price (₹) *</label>
            <input type="number" class="form-control" name="base_price" step="0.01" required value="<?= $editVenue['base_price'] ?? '' ?>">
          </div>
          <div class="col">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
              <option value="available" <?= ($editVenue['status']??'available')==='available'?'selected':'' ?>>Available</option>
              <option value="maintenance" <?= ($editVenue['status']??'')==='maintenance'?'selected':'' ?>>Maintenance</option>
            </select>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($editVenue['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Amenities (comma separated)</label>
          <input type="text" class="form-control" name="amenities" value="<?= htmlspecialchars($editVenue['amenities'] ?? '') ?>" placeholder="AC,WiFi,Stage,Sound">
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editVenue ? 'Update Venue' : 'Add Venue' ?></button>
        <?php if ($editVenue): ?><a href="venues.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="tcard mb-3">
      <div class="tc-head"><h4><i class="fas fa-dungeon me-2" style="color:#C9A84C;"></i>Banquet Halls</h4></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Name</th><th>Capacity</th><th>Area</th><th>Price/Day</th><th>Status</th><th>Amenities</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($h = mysqli_fetch_assoc($halls)): ?>
          <tr>
            <td><strong><?= htmlspecialchars($h['hall_name']) ?></strong><br><small style="color:#999;"><?= htmlspecialchars($h['description']) ?></small></td>
            <td><?= $h['capacity'] ?> pax</td>
            <td><?= number_format($h['area_sqft']) ?> sq ft</td>
            <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($h['base_price'],0) ?></td>
            <td><span class="bs s-<?= $h['status'] ?>"><?= ucfirst($h['status']) ?></span></td>
            <td style="font-size:.78rem;"><?= htmlspecialchars($h['amenities']) ?></td>
            <td>
              <a href="?act=edit_venue&id=<?=$h['hall_id']?>&vtype=banquet" class="act-btn act-edit">Edit</a>
              <a href="?act=del_venue&id=<?=$h['hall_id']?>&vtype=banquet" class="act-btn act-del ms-1" onclick="return confirm('Delete this hall?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="tcard">
      <div class="tc-head"><h4><i class="fas fa-leaf me-2" style="color:#C9A84C;"></i>Party Lawns</h4></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Name</th><th>Capacity</th><th>Area</th><th>Price/Day</th><th>Status</th><th>Amenities</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($l = mysqli_fetch_assoc($lawns)): ?>
          <tr>
            <td><strong><?= htmlspecialchars($l['lawn_name']) ?></strong><br><small style="color:#999;"><?= htmlspecialchars($l['description']) ?></small></td>
            <td><?= $l['capacity'] ?> pax</td>
            <td><?= number_format($l['area_sqft']) ?> sq ft</td>
            <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($l['base_price'],0) ?></td>
            <td><span class="bs s-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
            <td style="font-size:.78rem;"><?= htmlspecialchars($l['amenities']) ?></td>
            <td>
              <a href="?act=edit_venue&id=<?=$l['lawn_id']?>&vtype=lawn" class="act-btn act-edit">Edit</a>
              <a href="?act=del_venue&id=<?=$l['lawn_id']?>&vtype=lawn" class="act-btn act-del ms-1" onclick="return confirm('Delete this lawn?')">Delete</a>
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
