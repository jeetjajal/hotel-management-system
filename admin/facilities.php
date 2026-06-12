<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

// Facilities stored as hotel amenities in room_types amenities field
// We'll use a dedicated facilities table — create if not exists
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS hotel_facilities (
    facility_id INT PRIMARY KEY AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    icon        VARCHAR(50) DEFAULT 'fa-star',
    description TEXT,
    category    VARCHAR(50) DEFAULT 'General',
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$act = $_POST['act'] ?? $_GET['act'] ?? '';
$id  = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name = sanitize($_POST['name']);
    $icon = sanitize($_POST['icon']);
    $desc = sanitize($_POST['description'] ?? '');
    $cat  = sanitize($_POST['category'] ?? 'General');
    $actv = isset($_POST['is_active']) ? 1 : 0;
    if ($act==='add') {
        mysqli_query($conn,"INSERT INTO hotel_facilities (name,icon,description,category,is_active)
            VALUES ('$name','$icon','$desc','$cat',$actv)");
        $_SESSION['alert']=['msg'=>'Facility added!','type'=>'success'];
    } elseif ($act==='edit') {
        mysqli_query($conn,"UPDATE hotel_facilities SET name='$name',icon='$icon',description='$desc',
            category='$cat',is_active=$actv WHERE facility_id=$id");
        $_SESSION['alert']=['msg'=>'Facility updated!','type'=>'success'];
    }
    header('Location: facilities.php'); exit();
}
if ($act==='del' && $id) {
    mysqli_query($conn,"DELETE FROM hotel_facilities WHERE facility_id=$id");
    $_SESSION['alert']=['msg'=>'Facility removed.','type'=>'warning'];
    header('Location: facilities.php'); exit();
}
if ($act==='toggle' && $id) {
    mysqli_query($conn,"UPDATE hotel_facilities SET is_active = NOT is_active WHERE facility_id=$id");
    header('Location: facilities.php'); exit();
}

$editRow = ($act==='edit' && $id) ? mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM hotel_facilities WHERE facility_id=$id")) : null;
$facils  = mysqli_query($conn,"SELECT * FROM hotel_facilities ORDER BY category, name");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='Facilities';
include 'layout_head.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="form-card">
      <h5><i class="fas fa-concierge-bell me-2" style="color:#C9A84C;"></i><?= $editRow ? 'Edit Facility' : 'Add Facility' ?></h5>
      <form method="POST">
        <input type="hidden" name="act" value="<?= $editRow ? 'edit' : 'add' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['facility_id'] ?>"><?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Facility Name *</label>
          <input type="text" class="form-control" name="name" required value="<?= htmlspecialchars($editRow['name'] ?? '') ?>" placeholder="e.g. Swimming Pool">
        </div>
        <div class="mb-2">
          <label class="form-label">Category</label>
          <select class="form-select" name="category">
            <?php foreach(['General','Recreation','Dining','Business','Health & Wellness','Services','Transport'] as $c): ?>
            <option value="<?=$c?>" <?=($editRow['category']??'General')===$c?'selected':''?>><?=$c?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Font Awesome Icon class</label>
          <div class="input-group">
            <span class="input-group-text"><i id="iconPreview" class="fas fa-<?= htmlspecialchars($editRow['icon'] ?? 'star') ?>"></i></span>
            <input type="text" class="form-control" name="icon" id="iconInp" placeholder="e.g. swimming-pool" value="<?= htmlspecialchars($editRow['icon'] ?? 'star') ?>" oninput="document.getElementById('iconPreview').className='fas fa-'+this.value">
          </div>
          <small style="color:#aaa;">fa- prefix not needed. Example: wifi, swimmer, spa</small>
        </div>
        <div class="mb-2">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($editRow['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-3 form-check">
          <input class="form-check-input" type="checkbox" name="is_active" id="actv" <?= !$editRow || $editRow['is_active'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="actv">Active (visible to guests)</label>
        </div>
        <button type="submit" class="btn-gold w-100"><i class="fas fa-save me-2"></i><?= $editRow ? 'Update Facility' : 'Add Facility' ?></button>
        <?php if ($editRow): ?><a href="facilities.php" class="btn-navy d-block text-center text-decoration-none mt-2" style="padding:9px;border-radius:10px;">Cancel</a><?php endif; ?>
      </form>

      <!-- Quick-add preset buttons -->
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid #eee;">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;margin-bottom:10px;">Quick Add Common Facilities</div>
        <?php
        $presets = [
            ['Swimming Pool','swimmer','Recreation'],
            ['Free WiFi','wifi','Services'],
            ['Gym / Fitness Center','dumbbell','Health & Wellness'],
            ['Spa & Massage','spa','Health & Wellness'],
            ['24/7 Room Service','bell','Services'],
            ['Restaurant','utensils','Dining'],
            ['Bar & Lounge','glass-martini-alt','Dining'],
            ['Airport Shuttle','shuttle-van','Transport'],
            ['Parking','parking','Transport'],
            ['Conference Room','chalkboard','Business'],
            ['Kids Play Area','child','Recreation'],
            ['Laundry Service','tshirt','Services'],
        ];
        foreach ($presets as $p):
        ?>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="act" value="add">
          <input type="hidden" name="name" value="<?= $p[0] ?>">
          <input type="hidden" name="icon" value="<?= $p[1] ?>">
          <input type="hidden" name="category" value="<?= $p[2] ?>">
          <input type="hidden" name="description" value="">
          <input type="hidden" name="is_active" value="1">
          <button type="submit" style="background:#f4f6fb;border:1px solid #eee;border-radius:8px;padding:5px 10px;font-size:.78rem;cursor:pointer;margin:3px;transition:all .2s;" onmouseover="this.style.background='#C9A84C';this.style.color='#fff'" onmouseout="this.style.background='#f4f6fb';this.style.color='inherit'">
            <i class="fas fa-<?= $p[1] ?> me-1"></i><?= $p[0] ?>
          </button>
        </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="tcard">
      <div class="tc-head">
        <h4><i class="fas fa-concierge-bell me-2" style="color:#C9A84C;"></i>Hotel Facilities</h4>
        <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($facils) ?> facilities</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Icon</th><th>Facility</th><th>Category</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php 
          mysqli_data_seek($facils, 0);
          while ($f = mysqli_fetch_assoc($facils)): ?>
          <tr>
            <td style="text-align:center;"><i class="fas fa-<?= htmlspecialchars($f['icon']) ?>" style="font-size:1.3rem;color:#C9A84C;"></i></td>
            <td><strong><?= htmlspecialchars($f['name']) ?></strong></td>
            <td><span style="background:#f4f6fb;padding:3px 10px;border-radius:8px;font-size:.75rem;"><?= htmlspecialchars($f['category']) ?></span></td>
            <td style="font-size:.82rem;color:#7a7a7a;"><?= htmlspecialchars($f['description']) ?></td>
            <td>
              <a href="?act=toggle&id=<?=$f['facility_id']?>" class="bs <?= $f['is_active'] ? 's-available' : 's-cancelled' ?>" style="text-decoration:none;cursor:pointer;">
                <?= $f['is_active'] ? 'Active' : 'Hidden' ?>
              </a>
            </td>
            <td>
              <a href="?act=edit&id=<?=$f['facility_id']?>" class="act-btn act-edit">Edit</a>
              <a href="?act=del&id=<?=$f['facility_id']?>" class="act-btn act-del ms-1" onclick="return confirm('Remove this facility?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
          <?php if (mysqli_num_rows($facils) === 0): ?>
          <tr><td colspan="6" style="text-align:center;color:#bbb;padding:30px;">No facilities added yet. Use the form or quick-add buttons on the left.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
