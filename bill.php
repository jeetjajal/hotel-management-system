<?php
// ============================================================
// bill.php — Bill & Invoice page (shown after every booking)
// ============================================================
require_once 'config.php';

// Allow access if user just booked (session might be fresh)
// Require login for viewing saved bills
$bill_id = intval($_GET['bill_id'] ?? 0);

// If no bill_id at all, show helpful page
if (!$bill_id) { ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>No Bill — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Jost',sans-serif;background:#FAF8F3;min-height:100vh;
     display:flex;align-items:center;justify-content:center;padding:20px;}
.card{background:#fff;border-radius:20px;padding:50px 40px;max-width:500px;
      box-shadow:0 10px 40px rgba(0,0,0,.1);text-align:center;}
h3{font-family:'Cormorant Garamond',serif;color:#0D1B2A;font-size:1.9rem;}
.btn-go{padding:11px 24px;border-radius:25px;text-decoration:none;font-weight:700;
        display:inline-block;margin:4px;}
</style>
</head>
<body>
<div class="card">
  <i class="fas fa-receipt" style="font-size:3.5rem;color:#e0d8c8;margin-bottom:20px;display:block;"></i>
  <h3>No Bill Available</h3>
  <p style="color:#7a7a7a;margin:14px 0 26px;line-height:1.7;">
    No bill found for this booking.<br>
    Please complete a booking first.
  </p>
  <a href="mybills.php"    class="btn-go" style="background:#C9A84C;color:#fff;">View My Bills</a>
  <a href="mybookings.php" class="btn-go" style="background:#0D1B2A;color:#fff;">My Bookings</a>
  <a href="index.php"       class="btn-go" style="background:#f4f1ea;color:#0D1B2A;">Home</a>
</div>
</body></html>
<?php exit; }

// Fetch bill — try logged-in user first, then allow if bill exists (just booked)
if (isLoggedIn()) {
    $uid_check = "AND b.user_id = " . (int)$_SESSION['user_id'];
} else {
    $uid_check = ""; // Allow viewing without login right after booking
}

$bill = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT b.*, u.full_name, u.email, u.phone
     FROM bills b
     JOIN users u ON u.user_id = b.user_id
     WHERE b.bill_id = $bill_id $uid_check
     LIMIT 1"));

if (!$bill) {
    // If not logged in and bill not found, redirect to login
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = "bill.php?bill_id=$bill_id";
        redirect('login.php');
    }
    setAlert('Bill not found or access denied.', 'error');
    redirect('my_bills.php');
}

// ── Room Booking ─────────────────────────────────────────────
$room_booking = null;
if ($bill['room_booking_id']) {
    $room_booking = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT rb.*, r.room_number, rt.type_name, rt.base_price
         FROM room_bookings rb
         LEFT JOIN rooms      r  ON rb.room_id     = r.room_id
         LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
         WHERE rb.booking_id = {$bill['room_booking_id']}"));
}

// ── Food Order + Items ────────────────────────────────────────
$food_order = null;
$food_items = [];
if ($bill['food_order_id']) {
    $food_order = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM food_orders WHERE order_id = {$bill['food_order_id']}"));
    $ri = mysqli_query($conn,
        "SELECT foi.quantity, foi.unit_price, rm.item_name
         FROM food_order_items foi
         JOIN restaurant_menu rm ON rm.menu_id = foi.menu_id
         WHERE foi.order_id = {$bill['food_order_id']}");
    while ($r = mysqli_fetch_assoc($ri)) $food_items[] = $r;
}

// ── Event Booking ─────────────────────────────────────────────
$event_booking = null;
if ($bill['event_booking_id']) {
    $event_booking = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM event_bookings WHERE event_booking_id = {$bill['event_booking_id']}"));
    if ($event_booking) {
        $vr = ($event_booking['venue_type'] === 'banquet')
            ? mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT hall_name AS n FROM banquet_halls WHERE hall_id = {$event_booking['venue_id']}"))
            : mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT lawn_name AS n FROM party_lawns WHERE lawn_id = {$event_booking['venue_id']}"));
        $event_booking['venue_name'] = $vr['n'] ?? 'N/A';
    }
}

// Build booking type string
$bts = [];
if ($room_booking)  $bts[] = 'Room Booking';
if ($food_items)    $bts[] = 'Food Order';
if ($event_booking) $bts[] = 'Event Booking';
$btype = implode(' + ', $bts) ?: 'General';

// Was this just created? (redirected here fresh from booking)
$just_booked = isset($_SESSION['alert']) && $_SESSION['alert']['type'] === 'success';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bill <?= htmlspecialchars($bill['bill_number']) ?> — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);padding-top:20px;padding-bottom:40px;}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}

/* ── Success Banner ── */
.success-banner{
    background:linear-gradient(135deg,#0D1B2A,#1a3a5c);
    border-radius:18px;padding:32px 36px;text-align:center;
    margin-bottom:26px;color:#fff;
    box-shadow:0 8px 36px rgba(13,27,42,.3);}
.success-icon{
    width:72px;height:72px;background:linear-gradient(135deg,#27AE60,#1e8a4d);
    border-radius:50%;display:inline-flex;align-items:center;justify-content:center;
    font-size:2rem;color:#fff;margin-bottom:16px;
    box-shadow:0 4px 18px rgba(39,174,96,.4);}
.success-banner h2{font-size:2.2rem;color:#C9A84C;margin-bottom:8px;}
.success-banner p{color:rgba(255,255,255,.7);font-size:.9rem;margin-bottom:4px;}
.bill-ref{background:rgba(201,168,76,.15);border:1px solid rgba(201,168,76,.4);
          color:#C9A84C;padding:8px 22px;border-radius:25px;display:inline-block;
          font-family:Consolas,monospace;font-size:.92rem;font-weight:700;margin-top:10px;}

/* ── Bill Card ── */
.bwrap{background:#fff;border-radius:22px;box-shadow:0 8px 40px rgba(0,0,0,.1);
       overflow:hidden;max-width:860px;margin:0 auto;}
.bhdr{background:var(--navy);padding:30px 36px;color:#fff;
      display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;}
.blogo{font-family:'Cormorant Garamond',serif;font-size:1.85rem;font-weight:700;color:#C9A84C;}
.bnum{background:rgba(201,168,76,.18);border:1px solid #C9A84C;color:#C9A84C;
      padding:5px 16px;border-radius:20px;font-size:.8rem;font-weight:700;}
.btype-strip{background:rgba(201,168,76,.08);padding:12px 36px;border-bottom:1px solid #f0ebe0;}

/* ── Sections ── */
.bsec{padding:20px 36px;border-bottom:1px solid #f0ebe0;}
.bsec:last-child{border:none;}
.bsec h5{font-size:1.1rem;color:var(--navy);margin-bottom:14px;
         padding-bottom:8px;border-bottom:2px solid #f0ebe0;
         display:flex;align-items:center;gap:8px;}
.bsec h5 i{color:#C9A84C;}
.irow{display:flex;justify-content:space-between;padding:8px 0;
      font-size:.9rem;border-bottom:1px solid #fafaf7;}
.irow span:first-child{color:var(--muted);}
.irow span:last-child{font-weight:600;}

/* ── Highlight box for Room/Event details ── */
.detail-box{background:#fafaf8;border-radius:12px;padding:16px 18px;margin-top:10px;
            display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;}
.ditem span:first-child{display:block;font-size:.68rem;font-weight:700;
                        text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-bottom:3px;}
.ditem span:last-child{font-weight:700;font-size:.92rem;color:var(--navy);}

/* ── Food table ── */
.ftbl{width:100%;border-collapse:collapse;font-size:.88rem;margin-top:10px;}
.ftbl th{background:#f8f7f4;padding:9px 12px;text-align:left;
         font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);}
.ftbl td{padding:9px 12px;border-bottom:1px solid #f5f5f5;}
.ftbl .subtotal{text-align:right;font-weight:700;color:#C9A84C;}

/* ── Totals ── */
.tsec{padding:20px 36px;background:#fafaf8;}
.trow{display:flex;justify-content:space-between;padding:7px 0;font-size:.9rem;}
.grand{display:flex;justify-content:space-between;padding:16px 0;
       border-top:3px solid #C9A84C;margin-top:10px;font-weight:700;}
.grand span:last-child{font-family:'Cormorant Garamond',serif;font-size:2.3rem;color:#C9A84C;}

/* ── Status badge ── */
.sbadge{display:inline-block;padding:5px 14px;border-radius:20px;
        font-size:.75rem;font-weight:700;text-transform:uppercase;}
.s-pending  {background:#fff3cd;color:#856404;}
.s-paid     {background:#d4edda;color:#155724;}
.s-confirmed{background:#cce5ff;color:#004085;}
.s-cancelled{background:#f8d7da;color:#721c24;}

/* ── Actions ── */
.acts{padding:20px 36px;display:flex;gap:12px;flex-wrap:wrap;
      border-top:1px solid #f0ebe0;}
.btn-pr{background:#C9A84C;color:#fff;border:none;padding:11px 24px;
        border-radius:25px;font-weight:700;font-size:.88rem;cursor:pointer;transition:all .3s;}
.btn-pr:hover{background:#A8872E;}
.btn-go{background:var(--navy);color:#fff;padding:11px 24px;border-radius:25px;
        font-weight:700;font-size:.88rem;text-decoration:none;display:inline-block;transition:all .3s;}
.btn-go:hover{opacity:.85;color:#fff;}

@media print{
    .no-print{display:none!important;}
    body{background:#fff;padding:0;}
    .bwrap{box-shadow:none;border-radius:0;max-width:100%;}
    .success-banner{display:none!important;}
}
</style>
</head>
<body>
<div class="container py-3">

  <!-- ── SUCCESS BANNER (shown after every booking) ── -->
  <div class="success-banner no-print">
    <div class="success-icon">
      <i class="fas fa-check"></i>
    </div>
    <h2>Booking Successful!</h2>
    <p>Your bill has been generated and saved to your account.</p>
    <p style="font-size:.82rem;">Booking type: <strong style="color:#fff;"><?= $btype ?></strong></p>
    <div class="bill-ref"><?= htmlspecialchars($bill['bill_number']) ?></div>
  </div>

  <?= showAlert() ?>

  <!-- ── BILL CARD ── -->
  <div class="bwrap">

    <!-- Header -->
    <div class="bhdr">
      <div>
        <div class="blogo"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></div>
        <div style="color:rgba(255,255,255,.45);font-size:.76rem;margin-top:4px;">
          123 Palace Road &nbsp;|&nbsp; +91 98765 43210 &nbsp;|&nbsp; stay@royalpalace.com
        </div>
      </div>
      <div style="text-align:right;">
        <div class="bnum"><?= htmlspecialchars($bill['bill_number']) ?></div>
        <div style="color:rgba(255,255,255,.5);font-size:.75rem;margin-top:7px;">
          <?= date('d M Y, H:i', strtotime($bill['bill_date'])) ?>
        </div>
        <span class="sbadge s-<?= $bill['payment_status'] ?>" style="margin-top:6px;display:inline-block;">
          <?= ucfirst($bill['payment_status']) ?>
        </span>
      </div>
    </div>

    <!-- Booking Type Strip -->
    <div class="btype-strip">
      <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--muted);">Booking Type</span>
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.2rem;color:var(--navy);font-weight:600;"><?= $btype ?></div>
    </div>

    <!-- Customer Info -->
    <div class="bsec">
      <h5><i class="fas fa-user"></i>Customer Information</h5>
      <div class="row">
        <div class="col-md-6">
          <div class="irow"><span>Customer Name</span><span><?= htmlspecialchars($bill['full_name']) ?></span></div>
          <div class="irow"><span>Email</span><span><?= htmlspecialchars($bill['email']) ?></span></div>
        </div>
        <div class="col-md-6">
          <div class="irow"><span>Phone</span><span><?= htmlspecialchars($bill['phone']) ?></span></div>
          <div class="irow"><span>Booking Date</span><span><?= date('d M Y', strtotime($bill['bill_date'])) ?></span></div>
        </div>
      </div>
    </div>

    <!-- Room Booking Details -->
    <?php if ($room_booking): ?>
    <div class="bsec">
      <h5><i class="fas fa-bed"></i>Room Booking</h5>
      <?php $nights = calculateNights($room_booking['check_in_date'], $room_booking['check_out_date']); ?>
      <div class="detail-box">
        <div class="ditem"><span>Room Type</span><span><?= htmlspecialchars($room_booking['type_name'] ?? 'N/A') ?></span></div>
        <div class="ditem"><span>Room Number</span><span>Room <?= htmlspecialchars($room_booking['room_number'] ?? 'N/A') ?></span></div>
        <div class="ditem"><span>Check-in</span><span><?= date('d M Y', strtotime($room_booking['check_in_date'])) ?></span></div>
        <div class="ditem"><span>Check-out</span><span><?= date('d M Y', strtotime($room_booking['check_out_date'])) ?></span></div>
        <div class="ditem"><span>Number of Days</span><span><?= $nights ?> Night<?= $nights > 1 ? 's' : '' ?></span></div>
        <div class="ditem"><span>Guests</span><span><?= $room_booking['adults'] ?> Adults, <?= $room_booking['children'] ?> Kids</span></div>
        <div class="ditem"><span>Room Rate</span><span>&#8377;<?= number_format($room_booking['base_price'] ?? 0, 0) ?>/night</span></div>
        <div class="ditem"><span>Booking Status</span><span><?= ucfirst(str_replace('_',' ',$room_booking['booking_status'])) ?></span></div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Food Order -->
    <?php if (!empty($food_items)): ?>
    <div class="bsec">
      <h5><i class="fas fa-utensils"></i>Food Ordered</h5>
      <?php if ($food_order && $food_order['delivery_address']): ?>
      <p style="font-size:.84rem;color:var(--muted);margin-bottom:10px;">
        <i class="fas fa-map-marker-alt me-1" style="color:#C9A84C;"></i>
        Delivery: <?= htmlspecialchars($food_order['delivery_address']) ?>
      </p>
      <?php endif; ?>
      <table class="ftbl">
        <thead><tr><th>Food Item</th><th>Quantity</th><th>Price</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($food_items as $fi): ?>
        <tr>
          <td><?= htmlspecialchars($fi['item_name']) ?></td>
          <td><?= $fi['quantity'] ?></td>
          <td>&#8377;<?= number_format($fi['unit_price'], 2) ?></td>
          <td class="subtotal">&#8377;<?= number_format($fi['unit_price'] * $fi['quantity'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- Event Booking -->
    <?php if ($event_booking): ?>
    <div class="bsec">
      <h5><i class="fas fa-glass-cheers"></i>Event Booking</h5>
      <div class="detail-box">
        <div class="ditem"><span>Venue</span><span><?= htmlspecialchars($event_booking['venue_name']) ?></span></div>
        <div class="ditem"><span>Event Type</span><span><?= htmlspecialchars($event_booking['event_type']) ?></span></div>
        <div class="ditem"><span>Event Date</span><span><?= date('d M Y', strtotime($event_booking['event_date'])) ?></span></div>
        <div class="ditem"><span>Time</span><span><?= $event_booking['start_time'] ?> – <?= $event_booking['end_time'] ?></span></div>
        <div class="ditem"><span>Number of Guests</span><span><?= $event_booking['number_of_guests'] ?></span></div>
        <div class="ditem"><span>Advance Paid</span><span>&#8377;<?= number_format($event_booking['advance_payment'], 2) ?></span></div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Individual Charges + Total -->
    <div class="tsec">
      <?php if ($bill['room_charges']  > 0): ?>
      <div class="trow"><span style="color:var(--muted);">Room Charges</span><span>&#8377;<?= number_format($bill['room_charges'],  2) ?></span></div>
      <?php endif; ?>
      <?php if ($bill['food_charges']  > 0): ?>
      <div class="trow"><span style="color:var(--muted);">Food Charges</span><span>&#8377;<?= number_format($bill['food_charges'],  2) ?></span></div>
      <?php endif; ?>
      <?php if ($bill['event_charges'] > 0): ?>
      <div class="trow"><span style="color:var(--muted);">Event Charges</span><span>&#8377;<?= number_format($bill['event_charges'], 2) ?></span></div>
      <?php endif; ?>
      <div class="trow"><span style="color:var(--muted);">Subtotal</span><span>&#8377;<?= number_format($bill['subtotal'], 2) ?></span></div>
      <?php if ($bill['tax_amount'] > 0): ?>
      <div class="trow"><span style="color:var(--muted);">Tax / GST</span><span>&#8377;<?= number_format($bill['tax_amount'], 2) ?></span></div>
      <?php endif; ?>
      <?php if (($bill['discount_amount'] ?? 0) > 0): ?>
      <div class="trow" style="color:#27AE60;"><span>Discount</span><span>-&#8377;<?= number_format($bill['discount_amount'], 2) ?></span></div>
      <?php endif; ?>
      <div class="grand">
        <span>TOTAL AMOUNT</span>
        <span>&#8377;<?= number_format($bill['total_amount'], 2) ?></span>
      </div>
    </div>

    <!-- Actions -->
    <div class="acts no-print">
      <button class="btn-pr" onclick="window.print()">
        <i class="fas fa-print me-1"></i>Print Bill
      </button>
      <a href="mybills.php"    class="btn-go"><i class="fas fa-list me-1"></i>All Bills</a>
      <a href="mybookings.php" class="btn-go" style="background:#27AE60;"><i class="fas fa-calendar me-1"></i>My Bookings</a>
      <a href="index.php"       class="btn-go" style="background:#C9A84C;"><i class="fas fa-home me-1"></i>Home</a>
    </div>

  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>