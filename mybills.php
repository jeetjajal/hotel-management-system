<?php
// ============================================================
// mybills.php — My Bills: shows all bills for logged-in user
// URL: http://localhost/hotel/mybills.php
// ============================================================
require_once 'config.php';
requireLogin();
$uid = (int)$_SESSION['user_id'];

$bills_res = mysqli_query($conn,
    "SELECT b.*, u.full_name, u.email, u.phone
     FROM bills b JOIN users u ON u.user_id = b.user_id
     WHERE b.user_id = $uid
     ORDER BY b.bill_date DESC");

$all = []; $paid = 0.0; $pending = 0.0;
while ($r = mysqli_fetch_assoc($bills_res)) {
    $all[] = $r;
    if ($r['payment_status'] === 'paid') $paid    += $r['total_amount'];
    else                                  $pending += $r['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Bills — <?= SITE_NAME ?></title>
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
.hero{background:linear-gradient(135deg,var(--navy),#1E3A5C);color:#fff;padding:36px 0 24px;}
.hero h2{font-size:2.4rem;}
/* Stat cards */
.sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:26px;}
.sc{background:#fff;border-radius:14px;padding:20px;box-shadow:0 4px 18px rgba(0,0,0,.07);
    border-top:3px solid var(--gold);text-align:center;}
.sc.green{border-top-color:#27AE60;} .sc.red{border-top-color:#E74C3C;}
.sv{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:700;color:var(--gold);}
.sv.green{color:#27AE60;} .sv.red{color:#E74C3C;}
.sl{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-top:5px;}
/* Bill cards */
.bcard{background:#fff;border-radius:16px;box-shadow:0 4px 18px rgba(0,0,0,.07);
       margin-bottom:14px;overflow:hidden;transition:transform .25s,box-shadow .25s;}
.bcard:hover{transform:translateY(-3px);box-shadow:0 10px 30px rgba(0,0,0,.12);}
.binner{display:flex;flex-wrap:wrap;gap:14px;align-items:center;padding:18px 22px;}
.bno{font-weight:700;color:var(--navy);font-size:.95rem;}
.bdate{font-size:.8rem;color:var(--muted);margin-top:3px;}
.btypes{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px;}
.btype-tag{background:var(--light);border-radius:14px;padding:3px 10px;font-size:.75rem;font-weight:600;color:var(--navy);}
.bamt{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:700;color:var(--gold);margin-left:auto;}
.bbreak{font-size:.8rem;color:var(--muted);display:flex;flex-wrap:wrap;gap:14px;margin-top:5px;}
.sbadge{display:inline-block;padding:4px 13px;border-radius:20px;font-size:.73rem;font-weight:700;text-transform:uppercase;}
.s-pending  {background:#fff3cd;color:#856404;}
.s-paid     {background:#d4edda;color:#155724;}
.s-cancelled{background:#f8d7da;color:#721c24;}
/* View buttons */
.btn-view-bill{background:var(--gold);color:#fff;padding:8px 18px;border-radius:20px;
               text-decoration:none;font-size:.82rem;font-weight:700;white-space:nowrap;}
.btn-view-bill:hover{background:#A8872E;color:#fff;}
.btn-view-room{background:var(--navy);color:#fff;padding:7px 14px;border-radius:18px;
               text-decoration:none;font-size:.78rem;font-weight:600;white-space:nowrap;margin-left:4px;}
.btn-view-room:hover{background:#1E3A5C;color:#fff;}
/* Empty */
.empty-state{text-align:center;padding:60px 20px;color:var(--muted);}
.empty-state i{font-size:3.5rem;color:#e0d8c8;margin-bottom:16px;display:block;}
.cta-btn{background:var(--gold);color:#fff;padding:10px 22px;border-radius:25px;
         text-decoration:none;display:inline-block;font-weight:700;font-size:.88rem;margin:5px;}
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
        <li><a class="nav-link" href="mybookings.php">My Bookings</a></li>
        <li><a class="nav-link" href="rooms.php">Rooms</a></li>
        <li><a class="nav-link" href="dining.php">Dining</a></li>
        <li><a class="nav-link" style="color:#e74c3c!important;" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="hero">
  <div class="container">
    <h2><i class="fas fa-file-invoice-dollar me-2" style="color:var(--gold);"></i>My Bills</h2>
    <p style="color:rgba(255,255,255,.6);margin-top:4px;">
      All invoices for <?= htmlspecialchars(getUserName()) ?>
    </p>
  </div>
</div>

<div class="container py-4">
  <?= showAlert() ?>

  <!-- Summary cards -->
  <div class="sgrid">
    <div class="sc">
      <div class="sv"><?= count($all) ?></div>
      <div class="sl">Total Bills</div>
    </div>
    <div class="sc green">
      <div class="sv green">&#8377;<?= number_format($paid, 0) ?></div>
      <div class="sl">Total Paid</div>
    </div>
    <div class="sc red">
      <div class="sv red">&#8377;<?= number_format($pending, 0) ?></div>
      <div class="sl">Pending</div>
    </div>
  </div>

  <?php if (empty($all)): ?>
  <div class="empty-state">
    <i class="fas fa-receipt"></i>
    <h4>No Bills Yet</h4>
    <p>Bills are generated automatically after each booking or food order.</p>
    <a href="rooms.php"  class="cta-btn"><i class="fas fa-bed me-1"></i>Book a Room</a>
    <a href="dining.php" class="cta-btn"><i class="fas fa-utensils me-1"></i>Order Food</a>
    <a href="events.php" class="cta-btn"><i class="fas fa-glass-cheers me-1"></i>Book Event</a>
  </div>

  <?php else: foreach ($all as $b):
    $types = [];
    if ($b['room_booking_id'])  $types[] = '<span class="btype-tag"><i class="fas fa-bed me-1"></i>Room</span>';
    if ($b['food_order_id'])    $types[] = '<span class="btype-tag"><i class="fas fa-utensils me-1"></i>Food</span>';
    if ($b['event_booking_id']) $types[] = '<span class="btype-tag"><i class="fas fa-glass-cheers me-1"></i>Event</span>';
  ?>
  <div class="bcard">
    <div class="binner">
      <!-- Bill info -->
      <div style="flex:1;min-width:200px;">
        <div class="bno"><?= htmlspecialchars($b['bill_number']) ?></div>
        <div class="bdate"><i class="fas fa-calendar me-1"></i><?= date('d M Y, H:i', strtotime($b['bill_date'])) ?></div>
        <div class="btypes"><?= implode('', $types) ?></div>
      </div>
      <!-- Charge breakdown -->
      <div style="min-width:160px;">
        <div class="bbreak">
          <?php if ($b['room_charges']  > 0) echo '<span><i class="fas fa-bed me-1"></i>&#8377;'.number_format($b['room_charges'],0).'</span>'; ?>
          <?php if ($b['food_charges']  > 0) echo '<span><i class="fas fa-utensils me-1"></i>&#8377;'.number_format($b['food_charges'],0).'</span>'; ?>
          <?php if ($b['event_charges'] > 0) echo '<span><i class="fas fa-star me-1"></i>&#8377;'.number_format($b['event_charges'],0).'</span>'; ?>
          <?php if ($b['tax_amount']    > 0) echo '<span style="color:var(--muted);">GST: &#8377;'.number_format($b['tax_amount'],0).'</span>'; ?>
        </div>
        <div style="margin-top:8px;">
          <span class="sbadge s-<?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span>
        </div>
      </div>
      <!-- Total -->
      <div style="text-align:right;min-width:120px;">
        <div class="bamt">&#8377;<?= number_format($b['total_amount'], 2) ?></div>
        <div style="font-size:.7rem;color:var(--muted);">Total Amount</div>
      </div>
      <!-- View buttons -->
      <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end;">
        <?php if ($b['room_booking_id']): ?>
        <a href="room_bill.php?booking_id=<?= $b['room_booking_id'] ?>" class="btn-view-bill">
          <i class="fas fa-bed me-1"></i>Room Bill
        </a>
        <?php endif; ?>
        <?php if ($b['food_order_id']): ?>
        <a href="bill.php?bill_id=<?= $b['bill_id'] ?>" class="btn-view-bill" style="background:#E67E22;">
          <i class="fas fa-utensils me-1"></i>Food Bill
        </a>
        <?php endif; ?>
        <?php if ($b['event_booking_id']): ?>
        <a href="bill.php?bill_id=<?= $b['bill_id'] ?>" class="btn-view-bill" style="background:#8E44AD;">
          <i class="fas fa-star me-1"></i>Event Bill
        </a>
        <?php endif; ?>
        <?php if (!$b['room_booking_id'] && !$b['food_order_id'] && !$b['event_booking_id']): ?>
        <a href="bill.php?bill_id=<?= $b['bill_id'] ?>" class="btn-view-bill">
          <i class="fas fa-file-invoice me-1"></i>View Bill
        </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>