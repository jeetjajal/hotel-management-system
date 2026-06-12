<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$act = $_GET['act'] ?? '';
$id  = (int)($_GET['id'] ?? 0);

if ($act==='delete' && $id) {
    mysqli_query($conn,"DELETE FROM users WHERE user_id=$id");
    $_SESSION['alert']=['msg'=>'User deleted.','type'=>'warning'];
    header('Location: users.php'); exit();
}

$filterSearch = sanitize($_GET['search'] ?? '');
$where = $filterSearch ? "WHERE full_name LIKE '%$filterSearch%' OR email LIKE '%$filterSearch%' OR phone LIKE '%$filterSearch%'" : "";
$users = mysqli_query($conn,"SELECT u.*,
    (SELECT COUNT(*) FROM room_bookings rb WHERE rb.user_id=u.user_id) AS room_count,
    (SELECT COUNT(*) FROM food_orders fo WHERE fo.user_id=u.user_id) AS food_count,
    (SELECT COUNT(*) FROM event_bookings eb WHERE eb.user_id=u.user_id) AS event_count
    FROM users u $where ORDER BY u.created_at DESC");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='Users';
include 'layout_head.php';
?>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;align-items:center;">
    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" name="search" placeholder="Search by name, email or phone…" value="<?= htmlspecialchars($filterSearch) ?>" style="min-width:280px;">
    </div>
    <button type="submit" class="btn-gold"><i class="fas fa-filter me-1"></i>Search</button>
    <a href="users.php" class="btn-navy text-decoration-none" style="padding:9px 16px;border-radius:10px;font-size:.88rem;">Reset</a>
  </form>
  <span style="margin-left:auto;color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($users) ?> users found</span>
</div>

<div class="tcard">
  <div class="tc-head">
    <h4><i class="fas fa-users me-2" style="color:#C9A84C;"></i>Registered Users</h4>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Address</th>
        <th>Room Bkg</th><th>Food</th><th>Events</th><th>Joined</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while ($u = mysqli_fetch_assoc($users)): ?>
      <tr>
        <td><?= $u['user_id'] ?></td>
        <td>
          <strong><?= htmlspecialchars($u['full_name']) ?></strong>
          <?php if ($u['id_proof_type']): ?>
          <br><small style="color:#aaa;font-size:.7rem;"><?= htmlspecialchars($u['id_proof_type']) ?>: <?= htmlspecialchars($u['id_proof_number']) ?></small>
          <?php endif; ?>
        </td>
        <td style="font-size:.83rem;"><?= htmlspecialchars($u['email']) ?></td>
        <td><?= htmlspecialchars($u['phone']) ?></td>
        <td style="font-size:.8rem;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($u['address'] ?? '—') ?></td>
        <td style="text-align:center;"><span class="bs s-<?= $u['room_count']>0 ? 'confirmed' : 'pending' ?>"><?= $u['room_count'] ?></span></td>
        <td style="text-align:center;"><?= $u['food_count'] ?></td>
        <td style="text-align:center;"><?= $u['event_count'] ?></td>
        <td style="font-size:.78rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        <td>
          <a href="?act=delete&id=<?=$u['user_id']?>" class="act-btn act-del" onclick="return confirm('Delete user <?= htmlspecialchars($u['full_name'],ENT_QUOTES) ?>? This will remove all their data.')">Delete</a>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
