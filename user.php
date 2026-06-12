<?php
require_once '../config.php';
requireAdmin();
if(isset($_GET['delete'])){ $id=intval($_GET['delete']); mysqli_query($conn,"DELETE FROM users WHERE user_id=$id"); redirect('users.php'); }
$users=mysqli_query($conn,"SELECT u.*,(SELECT COUNT(*) FROM room_bookings WHERE user_id=u.user_id) rb,(SELECT COUNT(*) FROM food_orders WHERE user_id=u.user_id) fo,(SELECT COUNT(*) FROM event_bookings WHERE user_id=u.user_id) eb FROM users u ORDER BY u.created_at DESC");
$page_heading='Users'; include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar"><h2><i class="fas fa-users me-2" style="color:var(--gold)"></i>Registered Users</h2></div>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Room Bookings</th><th>Food Orders</th><th>Events</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php while($u=mysqli_fetch_assoc($users)): ?>
        <tr>
          <td>#<?=$u['user_id']?></td>
          <td style="font-weight:600;"><?=htmlspecialchars($u['full_name'])?></td>
          <td><?=htmlspecialchars($u['email'])?></td>
          <td><?=htmlspecialchars($u['phone'])?></td>
          <td style="text-align:center;"><?=$u['rb']?></td>
          <td style="text-align:center;"><?=$u['fo']?></td>
          <td style="text-align:center;"><?=$u['eb']?></td>
          <td><?=date('d M Y',strtotime($u['created_at']))?></td>
          <td><a href="?delete=<?=$u['user_id']?>" class="btn-action btn-delete" onclick="return confirm('Delete user and all their data?')"><i class="fas fa-trash"></i>Delete</a></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>