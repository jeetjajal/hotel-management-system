<?php
// ============================================================
// admin/bookings.php — All Bookings (Room + Food tabs)
// ============================================================
require_once '../config.php';
requireAdmin();

// Room booking status actions
if (isset($_GET['action'], $_GET['id'])) {
    $id  = intval($_GET['id']);
    $a   = $_GET['action'];
    $map = ['confirm'=>'confirmed','checkin'=>'checked_in','checkout'=>'checked_out','cancel'=>'cancelled'];
    if (isset($map[$a])) {
        mysqli_query($conn, "UPDATE room_bookings SET booking_status='{$map[$a]}' WHERE booking_id=$id");
        if ($a === 'checkin')
            mysqli_query($conn, "UPDATE rooms SET status='occupied'  WHERE room_id=(SELECT room_id FROM room_bookings WHERE booking_id=$id)");
        if ($a === 'checkout')
            mysqli_query($conn, "UPDATE rooms SET status='available' WHERE room_id=(SELECT room_id FROM room_bookings WHERE booking_id=$id)");
    }
    redirect('bookings.php');
}

// Food order status actions
if (isset($_GET['food_action'], $_GET['fid'])) {
    $fid = intval($_GET['fid']);
    $fa  = $_GET['food_action'];
    $fm  = ['prepare'=>'preparing','ready'=>'ready','deliver'=>'delivered','cancel'=>'cancelled'];
    if (isset($fm[$fa]))
        mysqli_query($conn, "UPDATE food_orders SET order_status='{$fm[$fa]}' WHERE order_id=$fid");
    redirect('bookings.php?tab=food');
}

$tab = $_GET['tab'] ?? 'rooms';

// Room bookings
$rb = mysqli_query($conn,
    "SELECT rb.*, u.full_name, u.phone, r.room_number, rt.type_name
     FROM room_bookings rb
     JOIN users u        ON rb.user_id       = u.user_id
     LEFT JOIN rooms r   ON rb.room_id       = r.room_id
     LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
     ORDER BY rb.created_at DESC");

// Food orders with items
$fo = mysqli_query($conn,
    "SELECT fo.*, u.full_name, u.phone
     FROM food_orders fo
     JOIN users u ON fo.user_id = u.user_id
     ORDER BY fo.order_date DESC");

$page_heading = 'All Bookings';
include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <h2><i class="fas fa-calendar-check me-2" style="color:var(--gold)"></i>All Bookings</h2>
    <a href="dashboard.php" style="color:var(--gold);text-decoration:none;font-size:.88rem;">
      <i class="fas fa-arrow-left me-1"></i>Dashboard
    </a>
  </div>

  <!-- Tabs -->
  <div style="display:flex;gap:8px;margin-bottom:20px;">
    <a href="?tab=rooms" style="padding:9px 22px;border-radius:25px;font-size:.85rem;font-weight:700;
       text-decoration:none;<?= $tab==='rooms' ? 'background:var(--gold);color:#fff;' : 'background:#f0f0f0;color:var(--muted);' ?>">
      <i class="fas fa-bed me-1"></i>Room Bookings
    </a>
    <a href="?tab=food" style="padding:9px 22px;border-radius:25px;font-size:.85rem;font-weight:700;
       text-decoration:none;<?= $tab==='food' ? 'background:var(--gold);color:#fff;' : 'background:#f0f0f0;color:var(--muted);' ?>">
      <i class="fas fa-utensils me-1"></i>Food Orders
    </a>
  </div>

  <!-- Room Bookings Tab -->
  <?php if ($tab === 'rooms'): ?>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th><th>Customer</th><th>Room</th>
            <th>Check-in</th><th>Check-out</th><th>Nights</th>
            <th>Amount</th><th>Status</th><th>Bill</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($b = mysqli_fetch_assoc($rb)):
          $nights = calculateNights($b['check_in_date'], $b['check_out_date']);
        ?>
        <tr>
          <td style="font-weight:600;">#<?= $b['booking_id'] ?></td>
          <td>
            <div style="font-weight:600;"><?= htmlspecialchars($b['full_name']) ?></div>
            <small style="color:var(--muted);"><?= htmlspecialchars($b['phone']) ?></small>
          </td>
          <td>
            Room <?= $b['room_number'] ?? 'N/A' ?>
            <br><small style="color:var(--muted);"><?= htmlspecialchars($b['type_name'] ?? '') ?></small>
          </td>
          <td><?= date('d M Y', strtotime($b['check_in_date'])) ?></td>
          <td><?= date('d M Y', strtotime($b['check_out_date'])) ?></td>
          <td><?= $nights ?></td>
          <td style="font-weight:700;color:var(--gold);">
            &#8377;<?= number_format($b['total_amount'], 0) ?>
          </td>
          <td>
            <span class="badge-status s-<?= $b['booking_status'] ?>">
              <?= ucfirst(str_replace('_',' ', $b['booking_status'])) ?>
            </span>
          </td>
          <td>
            <a href="../room_bill.php?booking_id=<?= $b['booking_id'] ?>"
               class="btn-action btn-view" target="_blank">
              <i class="fas fa-file-invoice"></i>Bill
            </a>
          </td>
          <td style="white-space:nowrap;">
            <?php if ($b['booking_status']==='pending'): ?>
            <a href="?action=confirm&id=<?= $b['booking_id'] ?>" class="btn-action btn-confirm">
              <i class="fas fa-check"></i>Confirm
            </a>
            <?php endif; ?>
            <?php if ($b['booking_status']==='confirmed'): ?>
            <a href="?action=checkin&id=<?= $b['booking_id'] ?>" class="btn-action btn-checkin">
              <i class="fas fa-sign-in-alt"></i>Check-in
            </a>
            <?php endif; ?>
            <?php if ($b['booking_status']==='checked_in'): ?>
            <a href="?action=checkout&id=<?= $b['booking_id'] ?>" class="btn-action btn-view">
              <i class="fas fa-sign-out-alt"></i>Check-out
            </a>
            <?php endif; ?>
            <?php if (in_array($b['booking_status'],['pending','confirmed'])): ?>
            <a href="?action=cancel&id=<?= $b['booking_id'] ?>"
               class="btn-action btn-cancel ms-1"
               onclick="return confirm('Cancel this booking?')">
              <i class="fas fa-times"></i>Cancel
            </a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Food Orders Tab -->
  <?php else: ?>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th><th>Customer</th><th>Date</th><th>Items</th>
            <th>Delivery To</th><th>Amount</th><th>Status</th><th>Bill</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($o = mysqli_fetch_assoc($fo)):
          $items_r = mysqli_query($conn,
              "SELECT foi.quantity, rm.item_name
               FROM food_order_items foi
               JOIN restaurant_menu rm ON foi.menu_id = rm.menu_id
               WHERE foi.order_id = {$o['order_id']}");
          $item_list = [];
          while ($it = mysqli_fetch_assoc($items_r))
              $item_list[] = $it['quantity'] . '× ' . $it['item_name'];
        ?>
        <tr>
          <td style="font-weight:600;">#<?= $o['order_id'] ?></td>
          <td>
            <div style="font-weight:600;"><?= htmlspecialchars($o['full_name']) ?></div>
            <small style="color:var(--muted);"><?= htmlspecialchars($o['phone']) ?></small>
          </td>
          <td><?= date('d M Y H:i', strtotime($o['order_date'])) ?></td>
          <td style="font-size:.82rem;">
            <?= htmlspecialchars(implode(', ', array_slice($item_list, 0, 3))) ?>
            <?= count($item_list) > 3 ? ' +' . (count($item_list) - 3) . ' more' : '' ?>
          </td>
          <td style="font-size:.82rem;"><?= htmlspecialchars(substr($o['delivery_address'] ?? '', 0, 25)) ?></td>
          <td style="font-weight:700;color:var(--gold);">&#8377;<?= number_format($o['total_amount'], 0) ?></td>
          <td>
            <span class="badge-status s-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span>
          </td>
          <td>
            <a href="../food_bill.php?order_id=<?= $o['order_id'] ?>"
               class="btn-action btn-view" target="_blank">
              <i class="fas fa-file-invoice"></i>Bill
            </a>
          </td>
          <td style="white-space:nowrap;">
            <?php if ($o['order_status']==='pending'): ?>
            <a href="?tab=food&food_action=prepare&fid=<?= $o['order_id'] ?>"
               class="btn-action btn-confirm"><i class="fas fa-fire"></i>Prepare</a>
            <?php endif; ?>
            <?php if ($o['order_status']==='preparing'): ?>
            <a href="?tab=food&food_action=ready&fid=<?= $o['order_id'] ?>"
               class="btn-action btn-checkin"><i class="fas fa-check"></i>Ready</a>
            <?php endif; ?>
            <?php if ($o['order_status']==='ready'): ?>
            <a href="?tab=food&food_action=deliver&fid=<?= $o['order_id'] ?>"
               class="btn-action btn-confirm"><i class="fas fa-motorcycle"></i>Deliver</a>
            <?php endif; ?>
            <?php if (in_array($o['order_status'],['pending','preparing'])): ?>
            <a href="?tab=food&food_action=cancel&fid=<?= $o['order_id'] ?>"
               class="btn-action btn-cancel ms-1"
               onclick="return confirm('Cancel order?')"><i class="fas fa-times"></i>Cancel</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>