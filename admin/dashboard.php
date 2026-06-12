<?php
require_once '../config.php';
requireAdmin();

function q($conn, $sql) {
    $r = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    return $r ? array_values($r)[0] : 0;
}

$stats = [
    'total_rooms'      => q($conn, "SELECT COUNT(*) FROM rooms"),
    'avail_rooms'      => q($conn, "SELECT COUNT(*) FROM rooms WHERE status='available'"),
    'occupied_rooms'   => q($conn, "SELECT COUNT(*) FROM rooms WHERE status='occupied'"),
    'total_bookings'   => q($conn, "SELECT COUNT(*) FROM room_bookings"),
    'pending_bookings' => q($conn, "SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'"),
    'total_food'       => q($conn, "SELECT COUNT(*) FROM food_orders"),
    'pending_food'     => q($conn, "SELECT COUNT(*) FROM food_orders WHERE order_status='pending'"),
    'total_events'     => q($conn, "SELECT COUNT(*) FROM event_bookings"),
    'pending_events'   => q($conn, "SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'"),
    'total_users'      => q($conn, "SELECT COUNT(*) FROM users"),
    'today_users'      => q($conn, "SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()"),
    'total_bills'      => q($conn, "SELECT COUNT(*) FROM bills"),
    'paid_bills'       => q($conn, "SELECT COUNT(*) FROM bills WHERE payment_status='paid'"),
    'pending_bills'    => q($conn, "SELECT COUNT(*) FROM bills WHERE payment_status='pending'"),
    'room_revenue'     => q($conn, "SELECT COALESCE(SUM(total_amount),0) FROM room_bookings WHERE booking_status NOT IN('cancelled')"),
    'food_revenue'     => q($conn, "SELECT COALESCE(SUM(total_amount),0) FROM food_orders WHERE order_status NOT IN('cancelled')"),
    'event_revenue'    => q($conn, "SELECT COALESCE(SUM(total_amount),0) FROM event_bookings WHERE booking_status NOT IN('cancelled')"),
    'total_menu_items' => q($conn, "SELECT COUNT(*) FROM restaurant_menu WHERE is_available=1"),
];
$stats['grand_revenue'] = $stats['room_revenue'] + $stats['food_revenue'] + $stats['event_revenue'];

$recent_bookings = mysqli_query($conn,
    "SELECT rb.*, u.full_name, u.phone, r.room_number, rt.type_name
     FROM room_bookings rb
     JOIN users u ON rb.user_id = u.user_id
     LEFT JOIN rooms r ON rb.room_id = r.room_id
     LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
     ORDER BY rb.created_at DESC LIMIT 6");

$recent_orders = mysqli_query($conn,
    "SELECT fo.*, u.full_name FROM food_orders fo
     JOIN users u ON fo.user_id = u.user_id
     ORDER BY fo.order_date DESC LIMIT 5");

$recent_events = mysqli_query($conn,
    "SELECT eb.*, u.full_name FROM event_bookings eb
     JOIN users u ON eb.user_id = u.user_id
     ORDER BY eb.created_at DESC LIMIT 5");

$recent_bills = mysqli_query($conn,
    "SELECT b.*, u.full_name FROM bills b
     JOIN users u ON b.user_id = u.user_id
     ORDER BY b.bill_date DESC LIMIT 5");

$pb = (int)q($conn, "SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf = (int)q($conn, "SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe = (int)q($conn, "SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle = 'Dashboard';
include 'layout_head.php';
?>

  <!-- Stats Grid -->
  <div class="stats-grid">
    <div class="sc" onclick="location='rooms.php'">
      <div class="sc-icon ic-gold"><i class="fas fa-bed"></i></div>
      <div class="sc-val"><?= $stats['total_rooms'] ?></div>
      <div class="sc-lbl">Total Rooms</div>
      <div class="sc-sub"><span style="color:#27ae60">●</span> <?= $stats['avail_rooms'] ?> Available &nbsp;<span style="color:#2980b9">●</span> <?= $stats['occupied_rooms'] ?> Occupied</div>
    </div>
    <div class="sc blue" onclick="location='room_bookings.php'">
      <div class="sc-icon ic-blue"><i class="fas fa-calendar-check"></i></div>
      <div class="sc-val"><?= $stats['total_bookings'] ?></div>
      <div class="sc-lbl">Room Bookings</div>
      <div class="sc-sub"><?= $stats['pending_bookings'] ?> pending approval</div>
    </div>
    <div class="sc orange" onclick="location='food_orders.php'">
      <div class="sc-icon ic-orange"><i class="fas fa-utensils"></i></div>
      <div class="sc-val"><?= $stats['total_food'] ?></div>
      <div class="sc-lbl">Food Orders</div>
      <div class="sc-sub"><?= $stats['pending_food'] ?> pending</div>
    </div>
    <div class="sc purple" onclick="location='event_bookings.php'">
      <div class="sc-icon ic-purple"><i class="fas fa-glass-cheers"></i></div>
      <div class="sc-val"><?= $stats['total_events'] ?></div>
      <div class="sc-lbl">Event Bookings</div>
      <div class="sc-sub"><?= $stats['pending_events'] ?> pending</div>
    </div>
    <div class="sc green" onclick="location='users.php'">
      <div class="sc-icon ic-green"><i class="fas fa-users"></i></div>
      <div class="sc-val"><?= $stats['total_users'] ?></div>
      <div class="sc-lbl">Total Users</div>
      <div class="sc-sub"><?= $stats['today_users'] ?> joined today</div>
    </div>
    <div class="sc" onclick="location='bills.php'">
      <div class="sc-icon ic-gold"><i class="fas fa-file-invoice-dollar"></i></div>
      <div class="sc-val"><?= $stats['total_bills'] ?></div>
      <div class="sc-lbl">Total Bills</div>
      <div class="sc-sub"><?= $stats['paid_bills'] ?> paid · <?= $stats['pending_bills'] ?> pending</div>
    </div>
  </div>

  <!-- Revenue Panel -->
  <div class="rev-panel">
    <h3><i class="fas fa-chart-line me-2"></i>Revenue Overview — Live from Database</h3>
    <div class="rev-grid">
      <div class="rev-item"><div class="rev-amt">&#8377;<?= number_format($stats['room_revenue'],0) ?></div><div class="rev-lbl">Room Revenue</div></div>
      <div class="rev-item"><div class="rev-amt">&#8377;<?= number_format($stats['food_revenue'],0) ?></div><div class="rev-lbl">Food Revenue</div></div>
      <div class="rev-item"><div class="rev-amt">&#8377;<?= number_format($stats['event_revenue'],0) ?></div><div class="rev-lbl">Event Revenue</div></div>
      <div class="rev-item"><div class="rev-amt"><?= $stats['total_menu_items'] ?></div><div class="rev-lbl">Menu Items</div></div>
      <div class="rev-total"><div class="rev-total-amt">&#8377;<?= number_format($stats['grand_revenue'],0) ?></div><div style="color:rgba(255,255,255,.8);font-size:.74rem;text-transform:uppercase;letter-spacing:1px;margin-top:4px;">Grand Revenue</div></div>
    </div>
  </div>

  <!-- Recent Room Bookings -->
  <div class="tcard">
    <div class="tc-head">
      <h4><i class="fas fa-bed me-2" style="color:#C9A84C;"></i>Recent Room Bookings</h4>
      <a href="room_bookings.php">View All <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php while ($b = mysqli_fetch_assoc($recent_bookings)): ?>
        <tr>
          <td>#<?= $b['booking_id'] ?></td>
          <td><strong><?= htmlspecialchars($b['full_name']) ?></strong><br><small style="color:#999"><?= htmlspecialchars($b['phone']) ?></small></td>
          <td><?= $b['room_number'] ?? 'N/A' ?> — <?= htmlspecialchars($b['type_name'] ?? '') ?></td>
          <td><?= date('d M Y', strtotime($b['check_in_date'])) ?></td>
          <td><?= date('d M Y', strtotime($b['check_out_date'])) ?></td>
          <td style="font-weight:700;color:#C9A84C">&#8377;<?= number_format($b['total_amount'],0) ?></td>
          <td><span class="bs s-<?= $b['booking_status'] ?>"><?= ucfirst(str_replace('_',' ',$b['booking_status'])) ?></span></td>
          <td>
            <?php if ($b['booking_status']==='pending'): ?>
            <a href="room_bookings.php?action=confirm&id=<?= $b['booking_id'] ?>" class="act-btn act-confirm">Confirm</a>
            <a href="room_bookings.php?action=cancel&id=<?= $b['booking_id'] ?>" class="act-btn act-cancel ms-1">Cancel</a>
            <?php elseif ($b['booking_status']==='confirmed'): ?>
            <a href="room_bookings.php?action=checkin&id=<?= $b['booking_id'] ?>" class="act-btn act-checkin">Check-in</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Food + Events + Bills -->
  <div class="row g-3">
    <div class="col-lg-4">
      <div class="tcard" style="height:100%;">
        <div class="tc-head"><h4><i class="fas fa-utensils me-2" style="color:#C9A84C;"></i>Food Orders</h4><a href="food_orders.php">All</a></div>
        <table class="table table-hover mb-0">
          <thead><tr><th>Guest</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
          <?php while ($o = mysqli_fetch_assoc($recent_orders)): ?>
          <tr>
            <td><?= htmlspecialchars($o['full_name']) ?></td>
            <td style="color:#C9A84C;font-weight:700">&#8377;<?= number_format($o['total_amount'],0) ?></td>
            <td><span class="bs s-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="tcard" style="height:100%;">
        <div class="tc-head"><h4><i class="fas fa-glass-cheers me-2" style="color:#C9A84C;"></i>Events</h4><a href="event_bookings.php">All</a></div>
        <table class="table table-hover mb-0">
          <thead><tr><th>Guest</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
          <?php while ($e = mysqli_fetch_assoc($recent_events)): ?>
          <tr>
            <td><?= htmlspecialchars($e['full_name']) ?></td>
            <td><?= date('d M', strtotime($e['event_date'])) ?></td>
            <td><span class="bs s-<?= $e['booking_status'] ?>"><?= ucfirst($e['booking_status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="tcard" style="height:100%;">
        <div class="tc-head"><h4><i class="fas fa-file-invoice me-2" style="color:#C9A84C;"></i>All Bills</h4><a href="bills.php">All</a></div>
        <table class="table table-hover mb-0">
          <thead><tr><th>Guest</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
          <?php while ($bi = mysqli_fetch_assoc($recent_bills)): ?>
          <tr>
            <td><?= htmlspecialchars($bi['full_name']) ?><br><small style="color:#999;font-size:.72rem;"><?= htmlspecialchars($bi['bill_number']) ?></small></td>
            <td style="color:#C9A84C;font-weight:700">&#8377;<?= number_format($bi['total_amount'],0) ?></td>
            <td><span class="bs s-<?= $bi['payment_status'] ?>"><?= ucfirst($bi['payment_status']) ?></span></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php include 'layout_foot.php'; ?>
