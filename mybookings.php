<?php
// ============================================================
// mybookings.php — My Bookings page
// URL: http://localhost/hotel/mybookings.php
// ============================================================
require_once 'config.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

$room_res = mysqli_query($conn,
    "SELECT rb.*, r.room_number, rt.type_name
     FROM room_bookings rb
     LEFT JOIN rooms      r  ON rb.room_id      = r.room_id
     LEFT JOIN room_types rt ON r.room_type_id  = rt.room_type_id
     WHERE rb.user_id = $uid ORDER BY rb.created_at DESC");

$food_res = mysqli_query($conn,
    "SELECT fo.*, COUNT(foi.order_item_id) AS item_count
     FROM food_orders fo
     LEFT JOIN food_order_items foi ON foi.order_id = fo.order_id
     WHERE fo.user_id = $uid
     GROUP BY fo.order_id ORDER BY fo.order_date DESC");

$event_res = mysqli_query($conn,
    "SELECT * FROM event_bookings WHERE user_id = $uid ORDER BY created_at DESC");

$room_cnt  = $room_res  ? mysqli_num_rows($room_res)  : 0;
$food_cnt  = $food_res  ? mysqli_num_rows($food_res)  : 0;
$event_cnt = $event_res ? mysqli_num_rows($event_res) : 0;

function foodItems($conn, $oid) {
    $r = mysqli_query($conn,
        "SELECT foi.quantity, foi.unit_price, rm.item_name
         FROM food_order_items foi
         JOIN restaurant_menu rm ON rm.menu_id = foi.menu_id
         WHERE foi.order_id = $oid");
    $a = []; while ($row = mysqli_fetch_assoc($r)) $a[] = $row; return $a;
}
function venueName($conn, $type, $id) {
    if ($type === 'banquet') {
        $r = mysqli_fetch_assoc(mysqli_query($conn,"SELECT hall_name AS n FROM banquet_halls WHERE hall_id=$id"));
    } else {
        $r = mysqli_fetch_assoc(mysqli_query($conn,"SELECT lawn_name AS n FROM party_lawns WHERE lawn_id=$id"));
    }
    return $r['n'] ?? 'N/A';
}
function billLink($conn, $col, $id) {
    $r = mysqli_fetch_assoc(mysqli_query($conn,"SELECT bill_id FROM bills WHERE $col=$id LIMIT 1"));
    if (!$r) return '';
    return '<a href="bill.php?bill_id='.$r['bill_id'].'"
               style="color:#C9A84C;font-weight:700;font-size:.84rem;text-decoration:none;margin-top:12px;display:inline-block;">
               <i class="fas fa-file-invoice me-1"></i>View Bill</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Bookings — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--light:#F4F1EA;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);padding-top:74px;}
h1,h2,h3,h4{font-family:'Cormorant Garamond',serif;}
.navbar{background:var(--navy)!important;padding:15px 0;position:fixed;top:0;width:100%;z-index:999;}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.7rem;color:#C9A84C!important;text-decoration:none;}
.nav-link{color:rgba(255,255,255,.82)!important;font-size:.82rem;font-weight:500;letter-spacing:1px;text-transform:uppercase;margin:0 8px;}
.nav-link:hover{color:#C9A84C!important;}
.hero{background:linear-gradient(135deg,var(--navy),#1E3A5C);color:#fff;padding:40px 0 26px;}
.hero h2{font-size:2.4rem;}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:24px;}
.tbtn{padding:10px 22px;border-radius:25px;border:2px solid #e0d8c8;background:transparent;
      font-family:'Jost',sans-serif;font-size:.84rem;font-weight:600;color:var(--muted);cursor:pointer;transition:all .25s;}
.tbtn:hover{border-color:#C9A84C;color:#C9A84C;}
.tbtn.on{background:#C9A84C;border-color:#C9A84C;color:#fff;}
.bcard{background:#fff;border-radius:16px;box-shadow:0 4px 18px rgba(0,0,0,.07);overflow:hidden;margin-bottom:18px;}
.bhead{background:var(--light);padding:13px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}
.bbody{padding:20px;}
.igrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(155px,1fr));gap:12px;}
.ii span:first-child{display:block;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-bottom:3px;}
.ii span:last-child{font-weight:600;font-size:.9rem;}
.ftbl{width:100%;border-collapse:collapse;margin-top:14px;font-size:.87rem;}
.ftbl th{background:#f8f7f4;padding:8px 12px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);}
.ftbl td{padding:9px 12px;border-bottom:1px solid #f0ebe0;}
.sb{display:inline-block;padding:4px 13px;border-radius:20px;font-size:.73rem;font-weight:700;text-transform:uppercase;}
.s-pending    {background:#fff3cd;color:#856404;}
.s-confirmed  {background:#cce5ff;color:#004085;}
.s-checked_in {background:#d4edda;color:#155724;}
.s-checked_out{background:#e2e3e5;color:#383d41;}
.s-cancelled  {background:#f8d7da;color:#721c24;}
.s-preparing  {background:#fff3cd;color:#856404;}
.s-ready      {background:#d1ecf1;color:#0c5460;}
.s-delivered  {background:#d4edda;color:#155724;}
.empty{text-align:center;padding:55px 20px;color:var(--muted);}
.empty i{font-size:3rem;color:#e0d8c8;margin-bottom:14px;display:block;}
.cta{background:#C9A84C;color:#fff;padding:10px 24px;border-radius:25px;text-decoration:none;display:inline-block;font-weight:700;font-size:.88rem;margin-top:14px;}
.pv{font-weight:700;color:#C9A84C;font-family:'Cormorant Garamond',serif;font-size:1.15rem;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
      style="border-color:rgba(255,255,255,.3);"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">
        <li><a class="nav-link" href="index.php">Home</a></li>
        <li><a class="nav-link" href="mybills.php">My Bills</a></li>
        <li><a class="nav-link" href="dining.php">Dining</a></li>
        <li><a class="nav-link" style="color:#e74c3c!important;" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
<div class="hero"><div class="container">
  <h2><i class="fas fa-list me-2" style="color:#C9A84C;"></i>My Bookings</h2>
  <p style="color:rgba(255,255,255,.6);margin-top:4px;">Hello, <?= htmlspecialchars(getUserName()) ?></p>
</div></div>
<div class="container py-4">
  <?= showAlert() ?>
  <div class="tabs">
    <button class="tbtn on" id="btn-rooms" onclick="switchTab('rooms',this)">
      <i class="fas fa-bed me-1"></i>Room Bookings <span style="font-size:.72rem;opacity:.65;">(<?= $room_cnt ?>)</span>
    </button>
    <button class="tbtn" id="btn-food" onclick="switchTab('food',this)">
      <i class="fas fa-utensils me-1"></i>Food Orders <span style="font-size:.72rem;opacity:.65;">(<?= $food_cnt ?>)</span>
    </button>
    <button class="tbtn" id="btn-events" onclick="switchTab('events',this)">
      <i class="fas fa-glass-cheers me-1"></i>Event Bookings <span style="font-size:.72rem;opacity:.65;">(<?= $event_cnt ?>)</span>
    </button>
  </div>

  <!-- ROOM BOOKINGS -->
  <div id="tab-rooms">
    <?php if ($room_cnt === 0): ?>
    <div class="empty"><i class="fas fa-bed"></i><h5>No Room Bookings Yet</h5><a href="rooms.php" class="cta">Browse Rooms</a></div>
    <?php else: while ($b = mysqli_fetch_assoc($room_res)): ?>
    <div class="bcard">
      <div class="bhead">
        <div><strong style="color:var(--navy);">Booking #<?= $b['booking_id'] ?></strong>
        <small style="color:var(--muted);display:block;"><?= date('d M Y H:i', strtotime($b['created_at'])) ?></small></div>
        <span class="sb s-<?= $b['booking_status'] ?>"><?= ucfirst(str_replace('_',' ',$b['booking_status'])) ?></span>
      </div>
      <div class="bbody">
        <div class="igrid">
          <div class="ii"><span>Room Type</span><span><?= htmlspecialchars($b['type_name'] ?? 'N/A') ?></span></div>
          <div class="ii"><span>Room No.</span><span>Room <?= htmlspecialchars($b['room_number'] ?? 'N/A') ?></span></div>
          <div class="ii"><span>Check-in</span><span><?= date('d M Y', strtotime($b['check_in_date'])) ?></span></div>
          <div class="ii"><span>Check-out</span><span><?= date('d M Y', strtotime($b['check_out_date'])) ?></span></div>
          <div class="ii"><span>Guests</span><span><?= $b['adults'] ?> Adults, <?= $b['children'] ?> Kids</span></div>
          <div class="ii"><span>Total Price</span><span class="pv">&#8377;<?= number_format($b['total_amount'], 2) ?></span></div>
        </div>
        <?= billLink($conn, 'room_booking_id', $b['booking_id']) ?>
      </div>
    </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- FOOD ORDERS -->
  <div id="tab-food" style="display:none;">
    <?php if ($food_cnt === 0): ?>
    <div class="empty"><i class="fas fa-utensils"></i><h5>No Food Orders Yet</h5><a href="dining.php" class="cta">Browse Menu</a></div>
    <?php else:
      $food_res2 = mysqli_query($conn,
          "SELECT fo.*, COUNT(foi.order_item_id) AS item_count
           FROM food_orders fo LEFT JOIN food_order_items foi ON foi.order_id=fo.order_id
           WHERE fo.user_id=$uid GROUP BY fo.order_id ORDER BY fo.order_date DESC");
      while ($o = mysqli_fetch_assoc($food_res2)):
        $items = foodItems($conn, $o['order_id']);
    ?>
    <div class="bcard">
      <div class="bhead">
        <div><strong style="color:var(--navy);">Order #<?= $o['order_id'] ?></strong>
        <small style="color:var(--muted);display:block;"><?= date('d M Y H:i', strtotime($o['order_date'])) ?></small></div>
        <span class="sb s-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span>
      </div>
      <div class="bbody">
        <div class="igrid">
          <div class="ii"><span>Delivery To</span><span><?= htmlspecialchars(substr($o['delivery_address'] ?? 'N/A', 0, 28)) ?></span></div>
          <div class="ii"><span>Items</span><span><?= $o['item_count'] ?> item<?= $o['item_count'] != 1 ? 's' : '' ?></span></div>
          <div class="ii"><span>Total Amount</span><span class="pv">&#8377;<?= number_format($o['total_amount'], 2) ?></span></div>
          <div class="ii"><span>Payment</span><span><?= ucfirst($o['payment_status']) ?></span></div>
        </div>
        <?php if (!empty($items)): ?>
        <table class="ftbl">
          <thead><tr><th>Food Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $fi): ?>
          <tr>
            <td><?= htmlspecialchars($fi['item_name']) ?></td>
            <td><?= $fi['quantity'] ?></td>
            <td>&#8377;<?= number_format($fi['unit_price'], 2) ?></td>
            <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($fi['unit_price'] * $fi['quantity'], 2) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
        <?= billLink($conn, 'food_order_id', $o['order_id']) ?>
      </div>
    </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- EVENT BOOKINGS -->
  <div id="tab-events" style="display:none;">
    <?php if ($event_cnt === 0): ?>
    <div class="empty"><i class="fas fa-glass-cheers"></i><h5>No Event Bookings Yet</h5><a href="events.php" class="cta">View Venues</a></div>
    <?php else: while ($e = mysqli_fetch_assoc($event_res)):
      $vn = venueName($conn, $e['venue_type'], $e['venue_id']);
    ?>
    <div class="bcard">
      <div class="bhead">
        <div><strong style="color:var(--navy);">Event #<?= $e['event_booking_id'] ?> — <?= htmlspecialchars($e['event_type']) ?></strong>
        <small style="color:var(--muted);display:block;"><?= date('d M Y H:i', strtotime($e['created_at'])) ?></small></div>
        <span class="sb s-<?= $e['booking_status'] ?>"><?= ucfirst($e['booking_status']) ?></span>
      </div>
      <div class="bbody">
        <div class="igrid">
          <div class="ii"><span>Venue</span><span><?= htmlspecialchars($vn) ?></span></div>
          <div class="ii"><span>Venue Type</span><span><?= ucfirst($e['venue_type']) ?></span></div>
          <div class="ii"><span>Event Date</span><span><?= date('d M Y', strtotime($e['event_date'])) ?></span></div>
          <div class="ii"><span>Time</span><span><?= $e['start_time'] ?> – <?= $e['end_time'] ?></span></div>
          <div class="ii"><span>Guests</span><span><?= $e['number_of_guests'] ?></span></div>
          <div class="ii"><span>Total Price</span><span class="pv">&#8377;<?= number_format($e['total_amount'], 2) ?></span></div>
        </div>
        <?= billLink($conn, 'event_booking_id', $e['event_booking_id']) ?>
      </div>
    </div>
    <?php endwhile; endif; ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function switchTab(name, btn) {
    ['rooms','food','events'].forEach(t => {
        document.getElementById('tab-'+t).style.display = t===name?'block':'none';
        document.getElementById('btn-'+t).classList.toggle('on', t===name);
    });
}
const ht = new URLSearchParams(window.location.search).get('tab');
if (['rooms','food','events'].includes(ht)) switchTab(ht, document.getElementById('btn-'+ht));
</script>
</body></html>