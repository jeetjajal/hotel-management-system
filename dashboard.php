<?php
// ============================================================
// admin/dashboard.php — Live stats dashboard
// ============================================================
require_once 'config.php';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--navy2:#162032;--sb:260px;--bg:#F4F6FB;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--bg);color:#1a1a2e;}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}

/* Sidebar */
.sb{position:fixed;top:0;left:0;width:var(--sb);height:100vh;background:var(--navy);
    color:#fff;z-index:1000;overflow-y:auto;display:flex;flex-direction:column;}
.sb::-webkit-scrollbar{width:4px;}
.sb::-webkit-scrollbar-thumb{background:#C9A84C;border-radius:10px;}
.sb-logo{padding:24px 22px 18px;background:var(--navy2);border-bottom:1px solid rgba(201,168,76,.2);}
.sb-logo h3{font-family:'Cormorant Garamond',serif;color:#C9A84C;font-size:1.4rem;}
.sb-logo span{color:rgba(255,255,255,.4);font-size:.73rem;display:block;margin-top:3px;}
.sb-sec{padding:14px 20px 4px;color:#C9A84C;font-size:.64rem;text-transform:uppercase;letter-spacing:1.5px;font-weight:700;}
.sb-link{display:flex;align-items:center;gap:11px;padding:11px 22px;
         color:rgba(255,255,255,.68);font-size:.86rem;font-weight:500;text-decoration:none;
         border-left:3px solid transparent;transition:all .2s;}
.sb-link:hover{background:rgba(255,255,255,.05);color:#fff;border-left-color:#C9A84C;}
.sb-link.active{background:linear-gradient(90deg,rgba(201,168,76,.16),transparent);
                color:#E8C97A;border-left-color:#C9A84C;font-weight:600;}
.sb-link i{width:18px;text-align:center;font-size:.9rem;}
.sb-badge{margin-left:auto;background:#e74c3c;color:#fff;font-size:.65rem;
          font-weight:700;padding:2px 7px;border-radius:20px;}

/* Main */
.main{margin-left:var(--sb);padding:24px 28px;min-height:100vh;}

/* Topbar */
.topbar{background:#fff;border-radius:14px;padding:16px 24px;margin-bottom:22px;
        display:flex;justify-content:space-between;align-items:center;
        box-shadow:0 4px 20px rgba(0,0,0,.07);}
.topbar h2{font-size:1.8rem;color:var(--navy);}
.date-chip{background:linear-gradient(135deg,#C9A84C,#a8872e);color:#fff;
           padding:7px 18px;border-radius:30px;font-size:.8rem;font-weight:600;}
.admin-chip{background:var(--navy);color:#C9A84C;padding:7px 16px;border-radius:25px;
            font-size:.8rem;font-weight:600;}

/* Stats grid */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-bottom:22px;}
.sc{background:#fff;border-radius:14px;padding:20px;box-shadow:0 4px 18px rgba(0,0,0,.07);
    border-top:3px solid #C9A84C;cursor:pointer;transition:transform .25s,box-shadow .25s;}
.sc:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(0,0,0,.11);}
.sc.blue{border-top-color:#2980B9;}
.sc.green{border-top-color:#27AE60;}
.sc.purple{border-top-color:#8E44AD;}
.sc.orange{border-top-color:#E67E22;}
.sc-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;
         justify-content:center;font-size:1.1rem;color:#fff;margin-bottom:12px;}
.ic-gold  {background:linear-gradient(135deg,#C9A84C,#a8872e);}
.ic-blue  {background:linear-gradient(135deg,#2980B9,#1a5c87);}
.ic-green {background:linear-gradient(135deg,#27AE60,#1a7a41);}
.ic-purple{background:linear-gradient(135deg,#8E44AD,#6c2f8a);}
.ic-orange{background:linear-gradient(135deg,#E67E22,#b35f0d);}
.sc-val{font-size:2.1rem;font-weight:700;color:var(--navy);font-family:'Cormorant Garamond',serif;line-height:1;}
.sc-lbl{color:#5a5a7a;font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.8px;margin:4px 0 8px;}
.sc-sub{padding-top:8px;border-top:1px solid #eef0f6;font-size:.77rem;color:#7a7a7a;}

/* Revenue */
.rev-panel{background:linear-gradient(135deg,var(--navy),var(--navy2));border-radius:14px;
           padding:24px 28px;margin-bottom:22px;color:#fff;box-shadow:0 8px 30px rgba(13,27,42,.25);}
.rev-panel h3{color:#E8C97A;font-size:1.5rem;margin-bottom:18px;}
.rev-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:14px;}
.rev-item{text-align:center;padding:14px 10px;background:rgba(255,255,255,.07);border-radius:10px;}
.rev-amt{font-size:1.4rem;font-weight:700;color:#E8C97A;font-family:'Cormorant Garamond',serif;}
.rev-lbl{font-size:.72rem;color:rgba(255,255,255,.5);margin-top:4px;}
.rev-total{text-align:center;padding:18px;background:linear-gradient(135deg,#C9A84C,#a8872e);border-radius:10px;}
.rev-total-amt{font-size:2rem;font-weight:700;color:#fff;font-family:'Cormorant Garamond',serif;}

/* Tables */
.tcard{background:#fff;border-radius:14px;padding:20px;margin-bottom:20px;box-shadow:0 4px 18px rgba(0,0,0,.07);}
.tc-head{display:flex;justify-content:space-between;align-items:center;
         margin-bottom:14px;padding-bottom:10px;border-bottom:2px solid rgba(201,168,76,.12);}
.tc-head h4{font-size:1.3rem;color:var(--navy);}
.tc-head a{color:#C9A84C;font-size:.83rem;font-weight:600;text-decoration:none;}
.table th{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#7a7a7a;background:#fafaf8;border-bottom:2px solid #eee;}
.table td{font-size:.86rem;vertical-align:middle;border-color:#f5f5f5;}
.table tbody tr:hover{background:#fafaf8;}
.bs{padding:4px 11px;border-radius:18px;font-size:.7rem;font-weight:700;text-transform:uppercase;}
.s-pending   {background:#fff3cd;color:#856404;}
.s-confirmed {background:#cce5ff;color:#004085;}
.s-checked_in{background:#d4edda;color:#155724;}
.s-cancelled {background:#f8d7da;color:#721c24;}
.s-preparing {background:#fff3cd;color:#856404;}
.s-delivered {background:#d4edda;color:#155724;}
.s-paid      {background:#d4edda;color:#155724;}
.act-btn{padding:4px 12px;border-radius:18px;font-size:.72rem;font-weight:600;
         border:none;cursor:pointer;text-decoration:none;display:inline-block;}
.act-confirm{background:#cce5ff;color:#004085;}
.act-confirm:hover{background:#004085;color:#fff;}
</style>
</head>
<body>

<!-- Sidebar -->
<?php
function sbLink($url, $icon, $label, $badge = 0) {
    $pg = basename($_SERVER['PHP_SELF']);
    $active = (basename($url) === $pg) ? ' active' : '';
    $bd = $badge ? "<span class='sb-badge'>$badge</span>" : '';
    return "<a href='$url' class='sb-link$active'><i class='$icon'></i>$label$bd</a>";
}
?>
<div class="sb">
  <div class="sb-logo">
    <h3><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></h3>
    <span>Admin Control Panel</span>
  </div>
  <div class="sb-sec">Main</div>
  <?= sbLink('dashboard.php','fas fa-tachometer-alt','Dashboard') ?>
  <div class="sb-sec">Bookings</div>
  <?= sbLink('room_bookings.php','fas fa-bed','Room Bookings',$pb) ?>
  <?= sbLink('food_orders.php','fas fa-utensils','Food Orders',$pf) ?>
  <?= sbLink('event_bookings.php','fas fa-glass-cheers','Events',$pe) ?>
  <div class="sb-sec">Manage</div>
  <?= sbLink('rooms.php','fas fa-door-open','Rooms') ?>
  <?= sbLink('menu.php','fas fa-hamburger','Food Menu') ?>
  <?= sbLink('venues.php','fas fa-building','Venues') ?>
  <?= sbLink('users.php','fas fa-users','Users') ?>
  <?= sbLink('bills.php','fas fa-file-invoice','All Bills') ?>
  <div class="sb-sec">Account</div>
  <a href="logout.php" class="sb-link"><i class="fas fa-sign-out-alt"></i>Logout</a>
  <a href="../index.php" class="sb-link" target="_blank"><i class="fas fa-external-link-alt"></i>View Website</a>
</div>

<div class="main">
  <!-- Topbar -->
  <div class="topbar">
    <h2><i class="fas fa-tachometer-alt me-2" style="color:#C9A84C;font-size:1.3rem;"></i>Dashboard</h2>
    <div style="display:flex;gap:10px;align-items:center;">
      <span class="date-chip"><i class="fas fa-calendar me-1"></i><?= date('D, d M Y') ?></span>
      <span class="admin-chip"><i class="fas fa-user-shield me-1"></i><?= htmlspecialchars(getAdminName()) ?></span>
    </div>
  </div>

  <!-- Stats Grid — Live from MySQL -->
  <div class="stats-grid">
    <div class="sc" onclick="location='rooms.php'">
      <div class="sc-icon ic-gold"><i class="fas fa-bed"></i></div>
      <div class="sc-val"><?= $stats['total_rooms'] ?></div>
      <div class="sc-lbl">Total Rooms</div>
      <div class="sc-sub"><span style="color:#27ae60">●</span> <?= $stats['avail_rooms'] ?> Available &nbsp;<span style="color:#2980b9">●</span> <?= $stats['occupied_rooms'] ?> Occupied</div>
    </div>
    <div class="sc blue" onclick="location='bookings.php'">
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
      <a href="bookings.php">View All <i class="fas fa-arrow-right ms-1"></i></a>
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
            <?php elseif ($b['booking_status']==='confirmed'): ?>
            <a href="room_bookings.php?action=checkin&id=<?= $b['booking_id'] ?>" class="act-btn" style="background:#fff3cd;color:#856404;">Check-in</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Food + Events + Bills row -->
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

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>