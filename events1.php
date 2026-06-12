<?php
// admin/events.php — Manage Event Bookings
require_once '../config.php';
requireAdmin();

if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $a  = $_GET['action'];
    $map = ['confirm'=>'confirmed','complete'=>'completed','cancel'=>'cancelled'];
    if (isset($map[$a]))
        mysqli_query($conn, "UPDATE event_bookings SET booking_status='{$map[$a]}' WHERE event_booking_id=$id");
    redirect('events.php');
}

$filter = sanitize($_GET['filter'] ?? '');
$where  = $filter ? "WHERE eb.booking_status='$filter'" : '';
$events = mysqli_query($conn,
    "SELECT eb.*, u.full_name, u.phone
     FROM event_bookings eb JOIN users u ON eb.user_id = u.user_id
     $where ORDER BY eb.created_at DESC");

$page_heading = 'Event Bookings'; include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <h2><i class="fas fa-glass-cheers me-2" style="color:var(--gold)"></i>Event Bookings</h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php foreach ([''=>'All','pending'=>'Pending','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled'] as $v => $l): ?>
      <a href="?filter=<?= $v ?>" style="padding:6px 16px;border-radius:20px;font-size:.8rem;font-weight:600;text-decoration:none;<?= $filter===$v ? 'background:var(--gold);color:#fff;' : 'background:#f0f0f0;color:var(--muted);' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>#</th><th>Customer</th><th>Event Type</th><th>Venue</th><th>Date</th><th>Guests</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($e = mysqli_fetch_assoc($events)):
          $vn = ($e['venue_type'] === 'banquet')
              ? (mysqli_fetch_assoc(mysqli_query($conn, "SELECT hall_name n FROM banquet_halls WHERE hall_id={$e['venue_id']}"))['n'] ?? 'N/A')
              : (mysqli_fetch_assoc(mysqli_query($conn, "SELECT lawn_name n FROM party_lawns WHERE lawn_id={$e['venue_id']}"))['n'] ?? 'N/A');
        ?>
        <tr>
          <td>#<?= $e['event_booking_id'] ?></td>
          <td><div style="font-weight:600;"><?= htmlspecialchars($e['full_name']) ?></div><small style="color:var(--muted);"><?= htmlspecialchars($e['phone']) ?></small></td>
          <td><?= htmlspecialchars($e['event_type']) ?></td>
          <td><?= htmlspecialchars($vn) ?> <small style="color:var(--muted);display:block;"><?= ucfirst($e['venue_type']) ?></small></td>
          <td><?= date('d M Y', strtotime($e['event_date'])) ?><br><small style="color:var(--muted);"><?= $e['start_time'] ?> – <?= $e['end_time'] ?></small></td>
          <td><?= $e['number_of_guests'] ?></td>
          <td style="font-weight:700;color:var(--gold);">&#8377;<?= number_format($e['total_amount'], 0) ?><br><small style="color:var(--muted);">Adv: &#8377;<?= number_format($e['advance_payment'], 0) ?></small></td>
          <td><span class="badge-status s-<?= $e['booking_status'] ?>"><?= ucfirst($e['booking_status']) ?></span></td>
          <td style="white-space:nowrap;">
            <?php if ($e['booking_status'] === 'pending'):   ?><a href="?action=confirm&id=<?= $e['event_booking_id'] ?>" class="btn-action btn-confirm"><i class="fas fa-check"></i>Confirm</a><?php endif; ?>
            <?php if ($e['booking_status'] === 'confirmed'): ?><a href="?action=complete&id=<?= $e['event_booking_id'] ?>" class="btn-action btn-checkin"><i class="fas fa-star"></i>Complete</a><?php endif; ?>
            <?php if (in_array($e['booking_status'], ['pending','confirmed'])): ?><a href="?action=cancel&id=<?= $e['event_booking_id'] ?>" class="btn-action btn-cancel" onclick="return confirm('Cancel this event?')"><i class="fas fa-times"></i>Cancel</a><?php endif; ?>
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