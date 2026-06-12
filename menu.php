<?php
// admin/bookings.php — All bookings overview (Room + Food + Events)
require_once '../config.php';
requireAdmin();

// Handle room booking actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']); $a = $_GET['action'];
    $map = ['confirm'=>'confirmed','checkin'=>'checked_in','checkout'=>'checked_out','cancel'=>'cancelled'];
    if (isset($map[$a])) {
        mysqli_query($conn, "UPDATE room_bookings SET booking_status='{$map[$a]}' WHERE booking_id=$id");
        if ($a === 'checkin')  mysqli_query($conn, "UPDATE rooms SET status='occupied' WHERE room_id=(SELECT room_id FROM room_bookings WHERE booking_id=$id)");
        if ($a === 'checkout') mysqli_query($conn, "UPDATE rooms SET status='available' WHERE room_id=(SELECT room_id FROM room_bookings WHERE booking_id=$id)");
    }
    redirect('bookings.php');
}

$rb = mysqli_query($conn,
    "SELECT rb.*, u.full_name, u.phone, r.room_number, rt.type_name
     FROM room_bookings rb JOIN users u ON rb.user_id=u.user_id
     LEFT JOIN rooms r ON rb.room_id=r.room_id
     LEFT JOIN room_types rt ON r.room_type_id=rt.room_type_id
     ORDER BY rb.created_at DESC LIMIT 30");

$page_heading = 'All Bookings'; include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <h2><i class="fas fa-calendar-check me-2" style="color:var(--gold)"></i>Room Bookings</h2>
    <a href="dashboard.php" style="color:var(--gold);font-size:.85rem;text-decoration:none;"><i class="fas fa-arrow-left me-1"></i>Dashboard</a>
  </div>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Guests</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($b = mysqli_fetch_assoc($rb)): ?>
        <tr>
          <td>#<?= $b['booking_id'] ?></td>
          <td><div style="font-weight:600;"><?= htmlspecialchars($b['full_name']) ?></div><small style="color:var(--muted);"><?= htmlspecialchars($b['phone']) ?></small></td>
          <td>Room <?= $b['room_number'] ?? 'N/A' ?><br><small style="color:var(--muted);"><?= htmlspecialchars($b['type_name'] ?? '') ?></small></td>
          <td><?= date('d M Y', strtotime($b['check_in_date'])) ?></td>
          <td><?= date('d M Y', strtotime($b['check_out_date'])) ?></td>
          <td><?= $b['adults'] + $b['children'] ?></td>
          <td style="font-weight:700;color:var(--gold);">&#8377;<?= number_format($b['total_amount'], 0) ?></td>
          <td><span class="badge-status s-<?= $b['booking_status'] ?>"><?= ucfirst(str_replace('_',' ',$b['booking_status'])) ?></span></td>
          <td style="white-space:nowrap;">
            <?php if ($b['booking_status']==='pending'):    ?><a href="?action=confirm&id=<?= $b['booking_id'] ?>" class="btn-action btn-confirm"><i class="fas fa-check"></i>Confirm</a><?php endif; ?>
            <?php if ($b['booking_status']==='confirmed'):  ?><a href="?action=checkin&id=<?= $b['booking_id'] ?>" class="btn-action btn-checkin"><i class="fas fa-sign-in-alt"></i>Check-in</a><?php endif; ?>
            <?php if ($b['booking_status']==='checked_in'): ?><a href="?action=checkout&id=<?= $b['booking_id'] ?>" class="btn-action btn-view"><i class="fas fa-sign-out-alt"></i>Check-out</a><?php endif; ?>
            <?php if (in_array($b['booking_status'],['pending','confirmed'])): ?><a href="?action=cancel&id=<?= $b['booking_id'] ?>" class="btn-action btn-cancel" onclick="return confirm('Cancel booking?')"><i class="fas fa-times"></i>Cancel</a><?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>