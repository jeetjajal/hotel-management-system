<?php
// ============================================================
// room_bill.php — Room Booking Bill Page
// URL: http://localhost/hotel/room_bill.php?booking_id=X
// ============================================================
require_once 'config.php';

$booking_id = intval($_GET['booking_id'] ?? 0);

if (!$booking_id) {
    redirect('mybills.php');
}

// Fetch booking + bill + user info
$booking = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT rb.*,
            u.full_name, u.email, u.phone,
            r.room_number, r.floor_number,
            rt.type_name, rt.base_price, rt.amenities
     FROM room_bookings rb
     JOIN users u        ON rb.user_id    = u.user_id
     LEFT JOIN rooms r   ON rb.room_id    = r.room_id
     LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
     WHERE rb.booking_id = $booking_id
     LIMIT 1"));

if (!$booking) {
    setAlert('Booking not found.', 'error');
    redirect('mybills.php');
}

// Security: only the booking owner or admin can view
if (isLoggedIn() && (int)$_SESSION['user_id'] !== (int)$booking['user_id']) {
    if (!isAdmin()) {
        setAlert('Access denied.', 'error');
        redirect('mybills.php');
    }
}

// Fetch linked bill
$bill = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM bills WHERE room_booking_id = $booking_id LIMIT 1"));

$nights = calculateNights($booking['check_in_date'], $booking['check_out_date']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Room Booking Bill #<?= $booking_id ?> — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);padding:24px 0 50px;}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}

/* Success Banner */
.success-banner{
    background:linear-gradient(135deg,#0D1B2A,#1E3A5C);
    border-radius:18px;padding:30px 36px;text-align:center;
    margin-bottom:26px;color:#fff;box-shadow:0 8px 36px rgba(13,27,42,.3);}
.success-icon{width:70px;height:70px;background:linear-gradient(135deg,#27AE60,#1e8a4d);
              border-radius:50%;display:inline-flex;align-items:center;justify-content:center;
              font-size:1.9rem;color:#fff;margin-bottom:14px;}
.success-banner h2{font-size:2.2rem;color:var(--gold);margin-bottom:6px;}
.bill-ref{background:rgba(201,168,76,.15);border:1px solid rgba(201,168,76,.4);
          color:var(--gold);padding:6px 20px;border-radius:25px;
          font-family:Consolas,monospace;font-size:.9rem;font-weight:700;
          display:inline-block;margin-top:8px;}

/* Bill Card */
.bill-wrap{background:#fff;border-radius:22px;box-shadow:0 8px 40px rgba(0,0,0,.1);
           overflow:hidden;max-width:860px;margin:0 auto;}
.bill-header{background:var(--navy);padding:30px 36px;color:#fff;
             display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;}
.bill-logo{font-family:'Cormorant Garamond',serif;font-size:1.85rem;font-weight:700;color:var(--gold);}
.bill-num{background:rgba(201,168,76,.18);border:1px solid var(--gold);color:var(--gold);
          padding:5px 16px;border-radius:20px;font-size:.8rem;font-weight:700;}

/* Sections */
.bill-sec{padding:22px 36px;border-bottom:1px solid #f0ebe0;}
.bill-sec:last-child{border:none;}
.bill-sec h5{font-size:1.1rem;color:var(--navy);margin-bottom:14px;
             padding-bottom:8px;border-bottom:2px solid #f0ebe0;
             display:flex;align-items:center;gap:8px;}
.bill-sec h5 i{color:var(--gold);}
.info-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;}
.info-item{background:#fafaf8;border-radius:10px;padding:12px 16px;}
.info-item .label{font-size:.68rem;font-weight:700;text-transform:uppercase;
                  letter-spacing:.8px;color:var(--muted);margin-bottom:4px;}
.info-item .value{font-weight:700;font-size:.95rem;color:var(--navy);}

/* Charges table */
.charge-table{width:100%;border-collapse:collapse;}
.charge-table th{background:#fafaf8;padding:10px 14px;text-align:left;
                 font-size:.72rem;font-weight:700;text-transform:uppercase;
                 letter-spacing:.8px;color:var(--muted);}
.charge-table td{padding:10px 14px;border-bottom:1px solid #f5f5f5;font-size:.9rem;}
.charge-table .total-row td{font-weight:700;border-top:2px solid var(--gold);
                             font-family:'Cormorant Garamond',serif;font-size:1.3rem;color:var(--gold);}
.total-amount-box{background:linear-gradient(135deg,var(--navy),#1E3A5C);
                  border-radius:12px;padding:22px 28px;text-align:center;margin-top:14px;}
.total-label{font-size:.72rem;letter-spacing:1.5px;text-transform:uppercase;
             color:rgba(255,255,255,.55);margin-bottom:6px;}
.total-value{font-family:'Cormorant Garamond',serif;font-size:2.8rem;
             font-weight:700;color:var(--gold);}

/* Status badge */
.sbadge{display:inline-block;padding:5px 14px;border-radius:20px;font-size:.75rem;font-weight:700;text-transform:uppercase;}
.s-pending  {background:#fff3cd;color:#856404;}
.s-confirmed{background:#cce5ff;color:#004085;}
.s-paid     {background:#d4edda;color:#155724;}
.s-cancelled{background:#f8d7da;color:#721c24;}

/* Actions */
.bill-actions{padding:20px 36px;display:flex;gap:12px;flex-wrap:wrap;border-top:1px solid #f0ebe0;}
.btn-pr{background:var(--gold);color:#fff;border:none;padding:11px 24px;
        border-radius:25px;font-weight:700;font-size:.88rem;cursor:pointer;transition:all .3s;}
.btn-pr:hover{background:#A8872E;}
.btn-nav{background:var(--navy);color:#fff;padding:11px 24px;border-radius:25px;
         font-weight:700;font-size:.88rem;text-decoration:none;display:inline-block;transition:all .3s;}
.btn-nav:hover{opacity:.85;color:#fff;}

@media print{
    .no-print{display:none!important;}
    body{background:#fff;padding:0;}
    .success-banner{display:none!important;}
    .bill-wrap{box-shadow:none;border-radius:0;max-width:100%;}
}
</style>
</head>
<body>
<div class="container py-3">

  <!-- SUCCESS BANNER -->
  <div class="success-banner no-print">
    <div class="success-icon"><i class="fas fa-check"></i></div>
    <h2>Booking Successful!</h2>
    <p style="color:rgba(255,255,255,.7);margin-bottom:4px;">Your room has been reserved and bill generated.</p>
    <?php if ($bill): ?>
    <div class="bill-ref"><?= htmlspecialchars($bill['bill_number']) ?></div>
    <?php endif; ?>
  </div>

  <?= showAlert() ?>

  <!-- BILL CARD -->
  <div class="bill-wrap">

    <!-- Header -->
    <div class="bill-header">
      <div>
        <div class="bill-logo"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></div>
        <div style="color:rgba(255,255,255,.45);font-size:.76rem;margin-top:4px;">
          123 Palace Road &nbsp;|&nbsp; +91 98765 43210 &nbsp;|&nbsp; stay@royalpalace.com
        </div>
      </div>
      <div style="text-align:right;">
        <?php if ($bill): ?>
        <div class="bill-num"><?= htmlspecialchars($bill['bill_number']) ?></div>
        <?php endif; ?>
        <div style="color:rgba(255,255,255,.5);font-size:.75rem;margin-top:7px;">
          Booking Date: <?= date('d M Y', strtotime($booking['created_at'])) ?>
        </div>
        <span class="sbadge s-<?= $booking['booking_status'] ?>" style="margin-top:6px;display:inline-block;">
          <?= ucfirst(str_replace('_',' ',$booking['booking_status'])) ?>
        </span>
      </div>
    </div>

    <!-- Bill Type -->
    <div style="background:rgba(201,168,76,.07);padding:12px 36px;border-bottom:1px solid #f0ebe0;">
      <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--muted);">Booking Type</span>
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.25rem;color:var(--navy);font-weight:600;">
        🛏 Room Booking
      </div>
    </div>

    <!-- Customer Info -->
    <div class="bill-sec">
      <h5><i class="fas fa-user"></i>Customer Information</h5>
      <div class="info-grid">
        <div class="info-item">
          <div class="label">Customer Name</div>
          <div class="value"><?= htmlspecialchars($booking['full_name']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Email</div>
          <div class="value"><?= htmlspecialchars($booking['email']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Phone</div>
          <div class="value"><?= htmlspecialchars($booking['phone']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Booking Date</div>
          <div class="value"><?= date('d M Y', strtotime($booking['created_at'])) ?></div>
        </div>
      </div>
    </div>

    <!-- Room Details -->
    <div class="bill-sec">
      <h5><i class="fas fa-bed"></i>Room Details</h5>
      <div class="info-grid">
        <div class="info-item">
          <div class="label">Room Type</div>
          <div class="value"><?= htmlspecialchars($booking['type_name'] ?? 'N/A') ?></div>
        </div>
        <div class="info-item">
          <div class="label">Room Number</div>
          <div class="value">Room <?= htmlspecialchars($booking['room_number'] ?? 'N/A') ?></div>
        </div>
        <div class="info-item">
          <div class="label">Check-in Date</div>
          <div class="value"><?= date('D, d M Y', strtotime($booking['check_in_date'])) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Check-out Date</div>
          <div class="value"><?= date('D, d M Y', strtotime($booking['check_out_date'])) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Total Days</div>
          <div class="value" style="color:var(--gold);"><?= $nights ?> Night<?= $nights > 1 ? 's' : '' ?></div>
        </div>
        <div class="info-item">
          <div class="label">Number of Guests</div>
          <div class="value"><?= $booking['adults'] ?> Adults, <?= $booking['children'] ?> Kids</div>
        </div>
        <?php if ($booking['special_requests']): ?>
        <div class="info-item" style="grid-column:1/-1;">
          <div class="label">Special Requests</div>
          <div class="value"><?= htmlspecialchars($booking['special_requests']) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Charges -->
    <div class="bill-sec">
      <h5><i class="fas fa-rupee-sign"></i>Charges Breakdown</h5>
      <?php
      $base_price  = (float)($booking['base_price'] ?? 0);
      $room_charge = $base_price * $nights;
      $gst         = $bill ? (float)$bill['tax_amount'] : round($room_charge * 0.12, 2);
      $total       = $bill ? (float)$bill['total_amount'] : $room_charge + $gst;
      ?>
      <table class="charge-table">
        <thead>
          <tr>
            <th>Description</th>
            <th>Rate</th>
            <th>Nights</th>
            <th style="text-align:right;">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><?= htmlspecialchars($booking['type_name'] ?? 'Room') ?> — Room Charge</td>
            <td>&#8377;<?= number_format($base_price, 2) ?>/night</td>
            <td><?= $nights ?></td>
            <td style="text-align:right;">&#8377;<?= number_format($room_charge, 2) ?></td>
          </tr>
          <tr>
            <td>GST (12%)</td>
            <td colspan="2"></td>
            <td style="text-align:right;">&#8377;<?= number_format($gst, 2) ?></td>
          </tr>
          <tr class="total-row">
            <td colspan="3"><strong>TOTAL AMOUNT</strong></td>
            <td style="text-align:right;"><strong>&#8377;<?= number_format($total, 2) ?></strong></td>
          </tr>
        </tbody>
      </table>
      <div class="total-amount-box">
        <div class="total-label">Total Payable</div>
        <div class="total-value">&#8377;<?= number_format($total, 2) ?></div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.4);margin-top:4px;">All taxes included</div>
      </div>
    </div>

    <!-- Bill Status -->
    <?php if ($bill): ?>
    <div class="bill-sec">
      <h5><i class="fas fa-file-invoice"></i>Payment Information</h5>
      <div class="info-grid">
        <div class="info-item">
          <div class="label">Bill Number</div>
          <div class="value"><?= htmlspecialchars($bill['bill_number']) ?></div>
        </div>
        <div class="info-item">
          <div class="label">Payment Status</div>
          <div class="value">
            <span class="sbadge s-<?= $bill['payment_status'] ?>"><?= ucfirst($bill['payment_status']) ?></span>
          </div>
        </div>
        <div class="info-item">
          <div class="label">Bill Date</div>
          <div class="value"><?= date('d M Y, H:i', strtotime($bill['bill_date'])) ?></div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="bill-actions no-print">
      <button class="btn-pr" onclick="window.print()">
        <i class="fas fa-print me-1"></i>Print Bill
      </button>
      <a href="mybookings.php" class="btn-nav">
        <i class="fas fa-list me-1"></i>My Bookings
      </a>
      <a href="mybills.php" class="btn-nav" style="background:#27AE60;">
        <i class="fas fa-receipt me-1"></i>My Bills
      </a>
      <a href="rooms.php" class="btn-nav" style="background:var(--gold);">
        <i class="fas fa-bed me-1"></i>Book Again
      </a>
      <a href="index.php" class="btn-nav" style="background:#7a7a7a;">
        <i class="fas fa-home me-1"></i>Home
      </a>
    </div>

  </div><!-- /.bill-wrap -->
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>