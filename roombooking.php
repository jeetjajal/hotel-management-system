<?php
// ============================================================
// room_booking_form.php
// Flow: GET → show form → POST → room_bookings + bill → bill.php
// ============================================================
require_once 'config.php';
requireLogin();

$room_type_id = intval($_GET['room_type'] ?? 0);
$check_in     = sanitize($_GET['check_in']  ?? '');
$check_out    = sanitize($_GET['check_out'] ?? '');
$guests       = intval($_GET['guests'] ?? 1);

if (!$room_type_id || !$check_in || !$check_out) {
    setAlert('Please select dates and room type first.', 'warning');
    redirect('book_room.php');
}

$rt = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM room_types WHERE room_type_id = $room_type_id"));
if (!$rt) redirect('book_room.php');

// Find available room (not booked for these dates)
$avail = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT r.* FROM rooms r
     WHERE r.room_type_id = $room_type_id
       AND r.status = 'available'
       AND r.room_id NOT IN (
           SELECT DISTINCT room_id FROM room_bookings
           WHERE room_id IS NOT NULL
             AND booking_status NOT IN('cancelled','checked_out')
             AND NOT (check_out_date <= '$check_in' OR check_in_date >= '$check_out')
       )
     LIMIT 1"));

if (!$avail) {
    setAlert('No rooms available for those dates. Please try different dates.', 'error');
    redirect('book_room.php');
}

$nights      = calculateNights($check_in, $check_out);
$room_charge = $nights * (float)$rt['base_price'];
$gst         = round($room_charge * GST_ROOM, 2);
$grand_total = round($room_charge + $gst, 2);
$error       = '';

// ── Handle POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid      = (int)$_SESSION['user_id'];
    $adults   = intval($_POST['adults']   ?? 1);
    $children = intval($_POST['children'] ?? 0);
    $id_type  = sanitize($_POST['id_proof_type']   ?? '');
    $id_num   = sanitize($_POST['id_proof_number'] ?? '');
    $special  = sanitize($_POST['special_requests'] ?? '');

    // Save ID proof
    if ($id_type && $id_num)
        mysqli_query($conn,
            "UPDATE users SET id_proof_type='$id_type', id_proof_number='$id_num'
             WHERE user_id = $uid");

    $rid = (int)$avail['room_id'];

    // 1. Save room booking
    $r1 = mysqli_query($conn,
        "INSERT INTO room_bookings
         (user_id, room_id, check_in_date, check_out_date,
          adults, children, total_amount, special_requests)
         VALUES ($uid, $rid, '$check_in', '$check_out',
                 $adults, $children, $grand_total, '$special')");

    if (!$r1) {
        $error = 'Booking failed: ' . mysqli_error($conn);
    } else {
        $booking_id = (int)mysqli_insert_id($conn);

        // 2. Mark room occupied
        mysqli_query($conn, "UPDATE rooms SET status='occupied' WHERE room_id = $rid");

        // 3. Generate bill
        $bill_no = generateBillNumber();
        $r2 = mysqli_query($conn,
            "INSERT INTO bills
             (user_id, bill_number, room_booking_id,
              room_charges, subtotal, tax_amount, total_amount)
             VALUES ($uid, '$bill_no', $booking_id,
                     $room_charge, $room_charge, $gst, $grand_total)");

        if (!$r2) {
            $error = 'Bill failed: ' . mysqli_error($conn);
        } else {
            $bill_id = (int)mysqli_insert_id($conn);
            setAlert("Room booked! Booking #{$booking_id} confirmed. Bill #{$bill_no} generated.", 'success');
            redirect("room_bill.php?booking_id=$booking_id");
        }
    }
}

$user = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM users WHERE user_id = " . (int)$_SESSION['user_id']));
$room_imgs = [
    'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=900',
    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=900',
    'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=900',
    'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=900',
];
$hero = $room_imgs[$room_type_id % 4];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Room — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);padding-top:74px;}
h1,h2,h3,h4{font-family:'Cormorant Garamond',serif;}
.navbar{background:var(--navy)!important;padding:15px 0;}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.7rem;color:#C9A84C!important;text-decoration:none;}
.panel{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.1);}
.hero{position:relative;height:280px;}
.hero img{width:100%;height:100%;object-fit:cover;}
.hero-ov{position:absolute;inset:0;background:linear-gradient(transparent 40%,rgba(0,0,0,.8));
         display:flex;align-items:flex-end;padding:22px;}
.form-body{padding:28px 30px;}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;padding:11px 14px;font-family:'Jost',sans-serif;}
.form-control:focus,.form-select:focus{border-color:#C9A84C;box-shadow:none;}
.lbl{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:5px;display:block;}
.scard{background:#fff;border-radius:18px;padding:26px;box-shadow:0 6px 28px rgba(0,0,0,.08);position:sticky;top:90px;}
.srow{display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f0ebe0;font-size:.9rem;}
.srow:last-child{border:none;}
.tbox{background:var(--navy);color:#fff;border-radius:12px;padding:18px;text-align:center;margin-top:14px;}
.tamt{font-family:'Cormorant Garamond',serif;font-size:2.4rem;font-weight:700;color:#C9A84C;}
.btn-confirm{background:#C9A84C;color:#fff;border:none;padding:14px;border-radius:12px;
             font-size:1rem;font-weight:700;width:100%;cursor:pointer;transition:all .3s;margin-top:14px;}
.btn-confirm:hover{background:#A8872E;transform:translateY(-2px);}
.err{background:#f8d7da;color:#721c24;border-radius:10px;padding:12px 16px;
     margin-bottom:16px;font-size:.88rem;border-left:4px solid #721c24;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></a>
    <a href="rooms.php" style="color:#C9A84C;font-size:.88rem;text-decoration:none;">
      <i class="fas fa-arrow-left me-1"></i>Back to Rooms
    </a>
  </div>
</nav>

<div class="container py-4">
  <?php if ($error): ?>
  <div class="err"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?= showAlert() ?>

  <h2 class="mb-4" style="color:var(--navy);font-size:2.2rem;">
    <i class="fas fa-calendar-check me-2" style="color:#C9A84C;"></i>Complete Your Booking
  </h2>

  <div class="row g-4">
    <!-- ── Form ── -->
    <div class="col-lg-8">
      <div class="panel">
        <div class="hero">
          <img src="<?= $hero ?>" alt="<?= htmlspecialchars($rt['type_name']) ?>">
          <div class="hero-ov">
            <div>
              <h3 style="color:#fff;font-size:2rem;margin-bottom:5px;"><?= htmlspecialchars($rt['type_name']) ?></h3>
              <p style="color:rgba(255,255,255,.75);font-size:.87rem;"><?= htmlspecialchars($rt['description'] ?? '') ?></p>
            </div>
          </div>
        </div>
        <div class="form-body">
          <h4 style="font-size:1.7rem;color:var(--navy);border-bottom:2px solid #C9A84C;
                     padding-bottom:10px;margin-bottom:20px;">Guest Details</h4>
          <form method="POST">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="lbl">Full Name</label>
                <input class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" readonly style="background:#f8f7f4;">
              </div>
              <div class="col-md-6">
                <label class="lbl">Email</label>
                <input class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background:#f8f7f4;">
              </div>
              <div class="col-md-4">
                <label class="lbl">Adults *</label>
                <input type="number" class="form-control" name="adults"
                  value="<?= max(1,$guests) ?>" min="1" max="<?= $rt['max_occupancy'] ?>" required>
              </div>
              <div class="col-md-4">
                <label class="lbl">Children</label>
                <input type="number" class="form-control" name="children" value="0" min="0">
              </div>
              <div class="col-md-4">
                <label class="lbl">Room</label>
                <input class="form-control" value="Room <?= $avail['room_number'] ?>" readonly style="background:#f8f7f4;">
              </div>
              <div class="col-md-5">
                <label class="lbl">ID Proof Type *</label>
                <select class="form-select" name="id_proof_type" required>
                  <option value="">Select…</option>
                  <?php foreach (['Aadhar Card','Passport','Driving License','Voter ID','PAN Card'] as $id): ?>
                  <option value="<?= $id ?>" <?= ($user['id_proof_type'] ?? '') === $id ? 'selected' : '' ?>><?= $id ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-7">
                <label class="lbl">ID Number *</label>
                <input type="text" class="form-control" name="id_proof_number"
                  value="<?= htmlspecialchars($user['id_proof_number'] ?? '') ?>" required>
              </div>
              <div class="col-12">
                <label class="lbl">Special Requests</label>
                <textarea class="form-control" name="special_requests" rows="2"
                  placeholder="Early check-in, dietary requirements…"></textarea>
              </div>
            </div>
            <div style="background:#fffdf0;border-left:4px solid #C9A84C;border-radius:8px;
                        padding:13px 16px;margin-top:18px;font-size:.84rem;color:#856404;">
              <strong><i class="fas fa-info-circle me-1"></i>Policy:</strong>
              Check-in 2 PM · Check-out 11 AM · Free cancellation 24h before · 12% GST applicable
            </div>
            <button type="submit" class="btn-confirm">
              <i class="fas fa-check-circle me-2"></i>Confirm Booking — <?= formatPrice($grand_total) ?>
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- ── Summary ── -->
    <div class="col-lg-4">
      <div class="scard">
        <h4 style="font-size:1.7rem;color:var(--navy);border-bottom:2px solid #C9A84C;
                   padding-bottom:10px;margin-bottom:16px;">Booking Summary</h4>
        <?php $rows = [
            ['Room Type',  $rt['type_name']],
            ['Room No.',   'Room ' . $avail['room_number']],
            ['Floor',      'Floor ' . $avail['floor_number']],
            ['Check-in',   date('D, d M Y', strtotime($check_in))],
            ['Check-out',  date('D, d M Y', strtotime($check_out))],
            ['Nights',     $nights . ' Night' . ($nights > 1 ? 's' : '')],
            ['Guests',     $guests],
            ['Per Night',  formatPrice($rt['base_price'])],
            ['Room Charge',formatPrice($room_charge)],
            ['GST (12%)',  formatPrice($gst)],
        ];
        foreach ($rows as $r): ?>
        <div class="srow">
          <span style="color:var(--muted);"><?= $r[0] ?></span>
          <span style="font-weight:600;"><?= $r[1] ?></span>
        </div>
        <?php endforeach; ?>
        <div class="tbox">
          <div style="font-size:.7rem;letter-spacing:1.5px;text-transform:uppercase;
                      color:rgba(255,255,255,.5);margin-bottom:6px;">Total Payable</div>
          <div class="tamt"><?= formatPrice($grand_total) ?></div>
          <div style="font-size:.72rem;color:rgba(255,255,255,.4);margin-top:4px;">All taxes included</div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>