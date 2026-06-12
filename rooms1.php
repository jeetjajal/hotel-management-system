<?php
require_once '../config.php';
requireAdmin();

// Delete
if (isset($_GET['delete'])) { $id=intval($_GET['delete']); mysqli_query($conn,"DELETE FROM rooms WHERE room_id=$id"); redirect('rooms.php'); }
// Toggle status
if (isset($_GET['toggle'])) { $id=intval($_GET['toggle']); $r=mysqli_fetch_assoc(mysqli_query($conn,"SELECT status FROM rooms WHERE room_id=$id")); $ns=['available'=>'maintenance','occupied'=>'maintenance','maintenance'=>'available'][$r['status']]??'available'; mysqli_query($conn,"UPDATE rooms SET status='$ns' WHERE room_id=$id"); redirect('rooms.php'); }

$msg='';
// Save room (add/edit)
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=intval($_POST['room_id']??0);
    $rnum=sanitize($_POST['room_number']);
    $rtid=intval($_POST['room_type_id']);
    $floor=intval($_POST['floor_number']);
    $status=sanitize($_POST['status']);
    if ($id) {
        mysqli_query($conn,"UPDATE rooms SET room_number='$rnum',room_type_id=$rtid,floor_number=$floor,status='$status' WHERE room_id=$id");
        $msg='Room updated.';
    } else {
        $r=mysqli_query($conn,"INSERT INTO rooms(room_number,room_type_id,floor_number) VALUES('$rnum',$rtid,$floor)");
        if(!$r) $msg='Error: '.mysqli_error($conn); else $msg='Room added.';
    }
    redirect('rooms.php');
}

$rooms = mysqli_query($conn,"SELECT r.*,rt.type_name,rt.base_price FROM rooms r LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id ORDER BY r.floor_number,r.room_number");
$room_types = mysqli_query($conn,"SELECT * FROM room_types");
$rts=[]; while($rt=mysqli_fetch_assoc($room_types)) $rts[]=$rt;
$page_heading='Rooms Management'; include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <h2><i class="fas fa-door-open me-2" style="color:var(--gold)"></i>Rooms Management</h2>
    <button class="btn-save" data-bs-toggle="modal" data-bs-target="#roomModal" onclick="clearForm()">
      <i class="fas fa-plus me-1"></i>Add Room
    </button>
  </div>
  <?php if($msg) echo "<div class='admin-alert success'><i class='fas fa-check-circle'></i>$msg</div>"; ?>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Room No.</th><th>Type</th><th>Floor</th><th>Base Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while($r=mysqli_fetch_assoc($rooms)): ?>
        <tr>
          <td style="font-weight:700;">Room <?=$r['room_number']?></td>
          <td><?=htmlspecialchars($r['type_name']??'')?></td>
          <td>Floor <?=$r['floor_number']?></td>
          <td style="color:var(--gold);font-weight:600;">&#8377;<?=number_format($r['base_price']??0,0)?>/night</td>
          <td><span class="badge-status s-<?=$r['status']?>"><?=ucfirst($r['status'])?></span></td>
          <td style="white-space:nowrap;">
            <button class="btn-action btn-edit" onclick='editRoom(<?=json_encode($r)?>)'><i class="fas fa-edit"></i>Edit</button>
            <a href="?toggle=<?=$r['room_id']?>" class="btn-action btn-view ms-1"><i class="fas fa-sync"></i>Toggle</a>
            <a href="?delete=<?=$r['room_id']?>" class="btn-action btn-delete ms-1" onclick="return confirm('Delete room?')"><i class="fas fa-trash"></i>Delete</a>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Room Modal -->
<div class="modal fade" id="roomModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h4 class="modal-title" id="modalTitle">Add Room</h4><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body p-4">
        <form method="POST">
          <input type="hidden" name="room_id" id="f-id" value="0">
          <div class="mb-3"><label class="form-label">Room Number *</label><input type="text" class="form-control" name="room_number" id="f-num" required></div>
          <div class="mb-3"><label class="form-label">Room Type *</label>
            <select class="form-select" name="room_type_id" id="f-type" required>
              <option value="">Select Type</option>
              <?php foreach($rts as $rt): ?><option value="<?=$rt['room_type_id']?>"><?=htmlspecialchars($rt['type_name'])?> (&#8377;<?=number_format($rt['base_price'],0)?>/night)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label">Floor Number</label><input type="number" class="form-control" name="floor_number" id="f-floor" min="1" value="1"></div>
          <div class="mb-3" id="status-group" style="display:none;"><label class="form-label">Status</label>
            <select class="form-select" name="status" id="f-status"><option value="available">Available</option><option value="occupied">Occupied</option><option value="maintenance">Maintenance</option></select></div>
          <button type="submit" class="btn-save w-100"><i class="fas fa-save me-2"></i>Save Room</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modal = new bootstrap.Modal(document.getElementById('roomModal'));
function clearForm() {
  document.getElementById('f-id').value='0';
  document.getElementById('f-num').value='';
  document.getElementById('f-type').value='';
  document.getElementById('f-floor').value='1';
  document.getElementById('modalTitle').textContent='Add Room';
  document.getElementById('status-group').style.display='none';
}
function editRoom(r) {
  document.getElementById('f-id').value=r.room_id;
  document.getElementById('f-num').value=r.room_number;
  document.getElementById('f-type').value=r.room_type_id;
  document.getElementById('f-floor').value=r.floor_number;
  document.getElementById('f-status').value=r.status;
  document.getElementById('status-group').style.display='block';
  document.getElementById('modalTitle').textContent='Edit Room '+r.room_number;
  modal.show();
}
</script>
</body></html>