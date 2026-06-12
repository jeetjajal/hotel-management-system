<?php
// ============================================================
// rooms.php — Browse rooms + Book Now form (All-in-one)
// URL: http://localhost/hotel/rooms.php
// Fields: Name, Email, Phone, Room Type, Check-in, Check-out, Guests
// After booking → room_bill.php?booking_id=X
// ============================================================
require_once 'config.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

$error = '';

// ── POST: Handle booking form ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    requireLogin();
    $uid = (int)$_SESSION['user_id'];

    // Collect form fields (Customer Name, Email, Phone stored in users table)
    $full_name  = sanitize($_POST['full_name']  ?? '');
    $email      = sanitize($_POST['email']      ?? '');
    $phone      = sanitize($_POST['phone']      ?? '');
    $room_type  = sanitize($_POST['room_type']  ?? '');
    $check_in   = sanitize($_POST['check_in']   ?? '');
    $check_out  = sanitize($_POST['check_out']  ?? '');
    $guests     = max(1, intval($_POST['guests'] ?? 1));
    $special    = sanitize($_POST['special']    ?? '');

    // Validate
    if (!$full_name || !$email || !$phone || !$room_type || !$check_in || !$check_out) {
        $error = 'All fields are required. Please fill in the complete form.';
    } elseif ($check_out <= $check_in) {
        $error = 'Check-out date must be after check-in date.';
    } elseif (strtotime($check_in) < strtotime(date('Y-m-d'))) {
        $error = 'Check-in date cannot be in the past.';
    } else {
        // Update user profile with submitted name/phone if changed
        mysqli_query($conn,
            "UPDATE users SET full_name='$full_name', phone='$phone'
             WHERE user_id = $uid");

        // Find the matching room_type record
        $rt = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM room_types WHERE type_name = '$room_type' LIMIT 1"));

        if (!$rt) {
            $error = 'Room type not found. Please import database.sql first.';
        } else {
            $rtid = (int)$rt['room_type_id'];

            // Find an available room for these dates
            $avail = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT r.* FROM rooms r
                 WHERE r.room_type_id = $rtid
                   AND r.status = 'available'
                   AND r.room_id NOT IN (
                       SELECT DISTINCT room_id FROM room_bookings
                       WHERE room_id IS NOT NULL
                         AND booking_status NOT IN ('cancelled','checked_out')
                         AND NOT (check_out_date <= '$check_in'
                               OR check_in_date  >= '$check_out')
                   )
                 LIMIT 1"));

            if (!$avail) {
                $error = 'No rooms available for those dates. Please try different dates or a different room type.';
            } else {
                $rid         = (int)$avail['room_id'];
                $nights      = calculateNights($check_in, $check_out);
                $room_charge = round($nights * (float)$rt['base_price'], 2);
                $gst         = round($room_charge * GST_ROOM, 2);
                $grand_total = round($room_charge + $gst, 2);

                // 1. Save booking
                $r1 = mysqli_query($conn,
                    "INSERT INTO room_bookings
                     (user_id, room_id, check_in_date, check_out_date,
                      adults, children, total_amount, special_requests)
                     VALUES ($uid, $rid, '$check_in', '$check_out',
                             $guests, 0, $grand_total, '$special')");

                if (!$r1) {
                    $error = 'Booking failed: ' . mysqli_error($conn);
                } else {
                    $booking_id = (int)mysqli_insert_id($conn);

                    // 2. Mark room occupied
                    mysqli_query($conn,
                        "UPDATE rooms SET status = 'occupied' WHERE room_id = $rid");

                    // 3. Generate + save bill in bills table
                    $bill_no = generateBillNumber();
                    $r2 = mysqli_query($conn,
                        "INSERT INTO bills
                         (user_id, bill_number, room_booking_id,
                          room_charges, food_charges, event_charges,
                          subtotal, tax_amount, total_amount)
                         VALUES ($uid, '$bill_no', $booking_id,
                                 $room_charge, 0, 0,
                                 $room_charge, $gst, $grand_total)");

                    if (!$r2) {
                        $error = 'Bill creation failed: ' . mysqli_error($conn);
                    } else {
                        // 4. Redirect to room_bill.php with booking_id
                        setAlert("Booking #{$booking_id} confirmed! Bill #{$bill_no} generated.", 'success');
                        header("Location: room_bill.php?booking_id=$booking_id");
                        exit();
                    }
                }
            }
        }
    }
}

// Load room types for display + dropdown
$room_types_res = mysqli_query($conn,
    "SELECT rt.*,
       (SELECT COUNT(*) FROM rooms r
        WHERE r.room_type_id = rt.room_type_id
          AND r.status = 'available') AS avail_count
     FROM room_types rt ORDER BY rt.base_price ASC");
$rt_arr = [];
while ($r = mysqli_fetch_assoc($room_types_res)) $rt_arr[] = $r;

// Pre-fill user info if logged in
$user_info = [];
if (isLoggedIn()) {
    $u = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT full_name, email, phone FROM users WHERE user_id = " . (int)$_SESSION['user_id']));
    if ($u) $user_info = $u;
}

$room_images = [
    'Standard Single' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=900',
    'Deluxe Double'   => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=900',
    'Premium Suite'   => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=900',
    'Royal Suite'     => 'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=900',
];
$default_img = 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=900';
$today       = date('Y-m-d');
$tomorrow    = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rooms &amp; Booking — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--light:#F4F1EA;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}
a{text-decoration:none;}

/* ── Navbar ── */
.navbar{background:rgba(13,27,42,.97)!important;backdrop-filter:blur(14px);
        padding:16px 0;position:sticky;top:0;z-index:999;}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.75rem;
              font-weight:700;color:var(--gold)!important;}
.nav-link{color:rgba(255,255,255,.82)!important;font-size:.82rem;font-weight:500;
          letter-spacing:1.2px;text-transform:uppercase;margin:0 8px;}
.nav-link:hover,.nav-link.active{color:var(--gold)!important;}
.btn-nav-gold{background:var(--gold);color:#fff!important;padding:9px 22px;
              border-radius:25px;font-weight:600;font-size:.82rem;display:inline-block;}
.btn-nav-outline{border:2px solid var(--gold);color:var(--gold)!important;background:transparent;
                 padding:8px 22px;border-radius:25px;font-weight:600;font-size:.82rem;display:inline-block;}

/* ── Hero ── */
.hero{height:50vh;min-height:300px;display:flex;align-items:center;justify-content:center;
      background:linear-gradient(rgba(7,14,22,.62),rgba(7,14,22,.62)),
      url('https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=1920') center/cover;
      color:#fff;text-align:center;}
.section-lbl{font-size:.7rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:var(--gold);}
.gold-bar{width:60px;height:3px;background:linear-gradient(90deg,var(--gold),#A8872E);margin:14px auto;}

/* ── Booking Form ── */
.booking-section{background:var(--navy);padding:36px 0;}
.form-card{background:#fff;border-radius:18px;padding:30px 32px;
           box-shadow:0 10px 40px rgba(0,0,0,.18);}
.form-card h3{font-size:1.9rem;color:var(--navy);border-bottom:3px solid var(--gold);
              padding-bottom:12px;margin-bottom:24px;}
.form-label{font-size:.72rem;font-weight:700;text-transform:uppercase;
            letter-spacing:.8px;color:var(--muted);margin-bottom:5px;}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;
                            padding:11px 14px;font-family:'Jost',sans-serif;font-size:.9rem;}
.form-control:focus,.form-select:focus{border-color:var(--gold);box-shadow:none;}
.price-preview{background:var(--navy);border-radius:12px;padding:18px 20px;
               color:#fff;margin-top:4px;}
.pr-row{display:flex;justify-content:space-between;padding:6px 0;
        font-size:.86rem;border-bottom:1px solid rgba(255,255,255,.08);}
.pr-total{display:flex;justify-content:space-between;padding-top:12px;font-weight:700;}
.pr-total-val{font-family:'Cormorant Garamond',serif;font-size:2rem;color:var(--gold);}
.btn-book{background:var(--gold);color:#fff;border:none;padding:14px 36px;
          border-radius:12px;font-family:'Jost',sans-serif;font-size:1rem;
          font-weight:700;cursor:pointer;transition:all .3s;width:100%;margin-top:18px;}
.btn-book:hover{background:#A8872E;transform:translateY(-2px);}
.login-prompt{background:rgba(255,255,255,.08);border-radius:12px;padding:16px;
              text-align:center;color:rgba(255,255,255,.75);font-size:.9rem;}
.login-prompt a{color:var(--gold);font-weight:700;}
.err{background:#f8d7da;border-left:4px solid #721c24;color:#721c24;
     border-radius:10px;padding:12px 18px;margin-bottom:20px;font-size:.88rem;}

/* ── Room Cards ── */
.room-card{background:#fff;border-radius:20px;overflow:hidden;
           box-shadow:0 6px 28px rgba(0,0,0,.09);transition:all .35s;margin-bottom:30px;}
.room-card:hover{transform:translateY(-8px);box-shadow:0 18px 50px rgba(0,0,0,.16);}
.room-img{position:relative;height:230px;overflow:hidden;}
.room-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s;}
.room-card:hover .room-img img{transform:scale(1.06);}
.room-overlay{position:absolute;inset:0;background:linear-gradient(transparent 50%,rgba(0,0,0,.72));}
.price-chip{position:absolute;top:14px;right:14px;background:rgba(13,27,42,.92);
            color:var(--gold);padding:7px 15px;border-radius:22px;
            font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:700;}
.price-chip small{font-family:'Jost',sans-serif;font-size:.63rem;
                  color:rgba(255,255,255,.55);display:block;text-align:right;}
.type-chip{position:absolute;top:14px;left:14px;background:rgba(201,168,76,.92);
           color:#fff;padding:4px 13px;border-radius:18px;font-size:.7rem;
           font-weight:700;text-transform:uppercase;}
.avail-chip{position:absolute;bottom:12px;left:14px;padding:4px 13px;
            border-radius:18px;font-size:.73rem;font-weight:700;}
.av-yes{background:#d4edda;color:#155724;}
.av-no{background:#f8d7da;color:#721c24;}
.room-body{padding:22px 24px;}
.room-name{font-size:1.65rem;color:var(--navy);margin-bottom:8px;}
.room-desc{color:var(--muted);font-size:.87rem;line-height:1.65;margin-bottom:14px;}
.amenities{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:18px;}
.amen{background:var(--light);padding:4px 12px;border-radius:18px;
      font-size:.74rem;font-weight:600;display:flex;align-items:center;gap:5px;}
.amen i{color:var(--gold);font-size:.7rem;}
.room-footer{display:flex;align-items:center;justify-content:space-between;
             border-top:2px solid #f0ebe0;padding-top:16px;flex-wrap:wrap;gap:10px;}
.big-price{font-family:'Cormorant Garamond',serif;font-size:2.1rem;font-weight:700;color:var(--gold);}
.btn-select{background:var(--navy);color:var(--gold)!important;border:none;
            padding:11px 22px;border-radius:25px;font-family:'Jost',sans-serif;
            font-size:.88rem;font-weight:700;cursor:pointer;transition:all .3s;}
.btn-select:hover{background:#1E3A5C;}
footer{background:#070E16;color:#fff;padding:28px 0;margin-top:50px;}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
      style="border-color:rgba(255,255,255,.3);"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto">
        <li><a class="nav-link" href="index.php">Home</a></li>
        <li><a class="nav-link active" href="rooms.php">Rooms</a></li>
        <li><a class="nav-link" href="dining.php">Dining</a></li>
        <li><a class="nav-link" href="events.php">Events</a></li>
      </ul>
      <ul class="navbar-nav align-items-center gap-2">
        <?php if (isLoggedIn() || isAdmin()): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"
             style="color:var(--gold)!important;font-weight:600;">
            <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars(getDisplayName()) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end"
              style="border:none;box-shadow:0 8px 32px rgba(0,0,0,.12);border-radius:12px;padding:8px;">
            <?php if (isLoggedIn()): ?>
            <li><a class="dropdown-item" style="border-radius:8px;" href="mybookings.php">
              <i class="fas fa-list me-2 text-primary"></i>My Bookings</a></li>
            <li><a class="dropdown-item" style="border-radius:8px;" href="mybills.php">
              <i class="fas fa-receipt me-2 text-success"></i>My Bills</a></li>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <li><a class="dropdown-item" style="border-radius:8px;" href="admin/dashboard.php">
              <i class="fas fa-tachometer-alt me-2 text-warning"></i>Admin Panel</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" style="border-radius:8px;" href="logout.php">
              <i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
        <li><a class="btn-nav-outline me-1" href="login.php">Login</a></li>
        <li><a class="btn-nav-gold" href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<div class="hero">
  <div>
    <div class="section-lbl mb-3">&#9670; &nbsp; Luxury Accommodations &nbsp; &#9670;</div>
    <h1 style="font-size:clamp(2.2rem,5vw,4rem);">Rooms &amp; Suites</h1>
    <div class="gold-bar"></div>
    <p style="color:rgba(255,255,255,.7);font-size:1rem;">
      <?= count($rt_arr) ?> Room Types &nbsp;·&nbsp; Instant Booking &nbsp;·&nbsp; Auto Bill Generation
    </p>
  </div>
</div>

<!-- BOOKING FORM -->
<div class="booking-section">
  <div class="container">
    <?php if ($error): ?>
    <div class="err"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?= showAlert() ?>

    <div class="form-card">
      <h3><i class="fas fa-calendar-check me-2" style="color:var(--gold);font-size:1.4rem;"></i>Book a Room</h3>

      <?php if (!isLoggedIn()): ?>
      <div class="login-prompt mb-4">
        <i class="fas fa-lock fa-2x mb-2 d-block" style="color:var(--gold);"></i>
        <strong>Login required to book a room.</strong><br>
        <a href="login.php">Sign in</a> or <a href="register.php">create an account</a> to continue.
      </div>
      <?php else: ?>
      <form method="POST" id="bookForm">
        <input type="hidden" name="book_now" value="1">
        <div class="row g-3">
          <!-- Customer Name -->
          <div class="col-md-4">
            <label class="form-label"><i class="fas fa-user me-1"></i>Customer Name *</label>
            <input type="text" class="form-control" name="full_name"
                   value="<?= htmlspecialchars($_POST['full_name'] ?? $user_info['full_name'] ?? '') ?>"
                   placeholder="Your full name" required>
          </div>
          <!-- Email -->
          <div class="col-md-4">
            <label class="form-label"><i class="fas fa-envelope me-1"></i>Email *</label>
            <input type="email" class="form-control" name="email"
                   value="<?= htmlspecialchars($_POST['email'] ?? $user_info['email'] ?? '') ?>"
                   placeholder="email@example.com" required>
          </div>
          <!-- Phone -->
          <div class="col-md-4">
            <label class="form-label"><i class="fas fa-phone me-1"></i>Phone *</label>
            <input type="tel" class="form-control" name="phone"
                   value="<?= htmlspecialchars($_POST['phone'] ?? $user_info['phone'] ?? '') ?>"
                   placeholder="+91 XXXXX XXXXX" required>
          </div>
          <!-- Room Type -->
          <div class="col-md-4">
            <label class="form-label"><i class="fas fa-bed me-1"></i>Room Type *</label>
            <select class="form-select" name="room_type" id="roomTypeSelect" required onchange="calcPrice()">
              <option value="">— Select Room Type —</option>
              <?php foreach ($rt_arr as $rt): ?>
              <option value="<?= htmlspecialchars($rt['type_name']) ?>"
                      data-price="<?= $rt['base_price'] ?>"
                      data-avail="<?= $rt['avail_count'] ?>"
                      <?= (isset($_POST['room_type']) && $_POST['room_type'] === $rt['type_name']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($rt['type_name']) ?>
                (&#8377;<?= number_format($rt['base_price'], 0) ?>/night)
                <?= $rt['avail_count'] > 0 ? '✓' : '✗ Full' ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <!-- Check-in -->
          <div class="col-md-3">
            <label class="form-label"><i class="fas fa-calendar-check me-1"></i>Check-in Date *</label>
            <input type="date" class="form-control" name="check_in" id="checkIn"
                   value="<?= htmlspecialchars($_POST['check_in'] ?? '') ?>"
                   min="<?= $today ?>" required onchange="setMinCheckout(); calcPrice();">
          </div>
          <!-- Check-out -->
          <div class="col-md-3">
            <label class="form-label"><i class="fas fa-calendar-times me-1"></i>Check-out Date *</label>
            <input type="date" class="form-control" name="check_out" id="checkOut"
                   value="<?= htmlspecialchars($_POST['check_out'] ?? '') ?>"
                   min="<?= $tomorrow ?>" required onchange="calcPrice()">
          </div>
          <!-- Guests -->
          <div class="col-md-2">
            <label class="form-label"><i class="fas fa-users me-1"></i>Guests *</label>
            <select class="form-select" name="guests">
              <?php for ($g = 1; $g <= 6; $g++): ?>
              <option value="<?= $g ?>"
                      <?= (isset($_POST['guests']) && (int)$_POST['guests'] === $g) ? 'selected' : ($g===1?'selected':'') ?>>
                <?= $g ?> Guest<?= $g > 1 ? 's' : '' ?>
              </option>
              <?php endfor; ?>
            </select>
          </div>
          <!-- Special Requests -->
          <div class="col-12">
            <label class="form-label"><i class="fas fa-sticky-note me-1"></i>Special Requests</label>
            <input type="text" class="form-control" name="special"
                   value="<?= htmlspecialchars($_POST['special'] ?? '') ?>"
                   placeholder="Early check-in, dietary needs, extra pillows…">
          </div>
        </div>

        <!-- Live price preview -->
        <div class="price-preview mt-4" id="pricePreview" style="display:none;">
          <div class="pr-row"><span>Room Type</span><span id="pType">—</span></div>
          <div class="pr-row"><span>Price per Night</span><span id="pRate">—</span></div>
          <div class="pr-row"><span>Number of Nights</span><span id="pNights">—</span></div>
          <div class="pr-row"><span>Room Charge</span><span id="pSub">—</span></div>
          <div class="pr-row"><span>GST (12%)</span><span id="pGST">—</span></div>
          <div class="pr-total">
            <span>Total Amount</span>
            <span class="pr-total-val" id="pTotal">₹0</span>
          </div>
        </div>

        <button type="submit" class="btn-book" id="btnBook" disabled>
          <i class="fas fa-check-circle me-2"></i>Book Now &amp; Generate Bill
        </button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ROOM CARDS -->
<div class="container py-5">
  <div style="text-align:center;margin-bottom:40px;">
    <div class="section-lbl mb-2">&#9670; Our Rooms &#9670;</div>
    <h2 style="font-size:2.8rem;color:var(--navy);">Available Room Types</h2>
    <div class="gold-bar"></div>
  </div>

  <?php if (empty($rt_arr)): ?>
  <div style="text-align:center;padding:60px 20px;color:var(--muted);">
    <i class="fas fa-database fa-3x" style="color:#e0d8c8;margin-bottom:16px;display:block;"></i>
    <h4>No room data found</h4>
    <p>Import <strong>database.sql</strong> in phpMyAdmin to load room types.</p>
  </div>
  <?php else: ?>
  <div class="row">
    <?php foreach ($rt_arr as $rt):
      $img   = $room_images[$rt['type_name']] ?? $default_img;
      $avail = (int)$rt['avail_count'];
      $amens = array_filter(array_map('trim', explode(',', $rt['amenities'] ?? 'AC, WiFi, TV, Bathroom')));
    ?>
    <div class="col-lg-6">
      <div class="room-card">
        <div class="room-img">
          <img src="<?= $img ?>" alt="<?= htmlspecialchars($rt['type_name']) ?>">
          <div class="room-overlay"></div>
          <span class="type-chip"><?= htmlspecialchars($rt['type_name']) ?></span>
          <div class="price-chip">
            &#8377;<?= number_format($rt['base_price'], 0) ?>
            <small>per night</small>
          </div>
          <span class="avail-chip <?= $avail > 0 ? 'av-yes' : 'av-no' ?>">
            <i class="fas fa-<?= $avail > 0 ? 'check' : 'times' ?>-circle me-1"></i>
            <?= $avail > 0 ? $avail . ' Available' : 'Fully Booked' ?>
          </span>
        </div>
        <div class="room-body">
          <h3 class="room-name"><?= htmlspecialchars($rt['type_name']) ?></h3>
          <p class="room-desc">
            <?= htmlspecialchars($rt['description'] ?? 'Elegant room with premium amenities and modern comforts.') ?>
          </p>
          <div class="amenities">
            <?php foreach ($amens as $a): ?>
            <span class="amen"><i class="fas fa-check"></i><?= htmlspecialchars($a) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="room-footer">
            <div>
              <div class="big-price">&#8377;<?= number_format($rt['base_price'], 0) ?></div>
              <div style="font-size:.78rem;color:var(--muted);">per night + 12% GST</div>
            </div>
            <?php if ($avail > 0): ?>
            <button class="btn-select"
                    onclick="selectRoomType('<?= htmlspecialchars(addslashes($rt['type_name'])) ?>',<?= $rt['base_price'] ?>)">
              <i class="fas fa-calendar-check me-1"></i>Select &amp; Book
            </button>
            <?php else: ?>
            <span style="color:#e74c3c;font-weight:700;font-size:.88rem;">
              <i class="fas fa-times me-1"></i>Not Available
            </span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<footer>
  <div class="container text-center">
    <p style="color:rgba(255,255,255,.4);font-size:.85rem;">
      &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
    </p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Scroll to form + select room type from card
function selectRoomType(name, price) {
    const sel = document.getElementById('roomTypeSelect');
    if (!sel) return;
    for (let o of sel.options) { if (o.value === name) { o.selected = true; break; } }
    document.querySelector('.booking-section').scrollIntoView({behavior:'smooth'});
    setTimeout(() => { sel.focus(); calcPrice(); }, 400);
}

// Live price calculator
function calcPrice() {
    const sel  = document.getElementById('roomTypeSelect');
    const ci   = document.getElementById('checkIn')?.value;
    const co   = document.getElementById('checkOut')?.value;
    const btn  = document.getElementById('btnBook');
    const prev = document.getElementById('pricePreview');
    if (!sel?.value || !ci || !co || co <= ci) {
        if (prev) prev.style.display = 'none';
        if (btn)  btn.disabled = true;
        return;
    }
    const rate   = parseFloat(sel.selectedOptions[0].dataset.price) || 0;
    const avail  = parseInt(sel.selectedOptions[0].dataset.avail) || 0;
    const d1     = new Date(ci), d2 = new Date(co);
    const nights = Math.max(1, Math.round((d2 - d1) / 86400000));
    const sub    = rate * nights;
    const gst    = sub * 0.12;
    const total  = sub + gst;
    const fmt    = v => '₹' + Math.round(v).toLocaleString('en-IN');
    document.getElementById('pType').textContent   = sel.selectedOptions[0].text.split('(')[0].trim();
    document.getElementById('pRate').textContent   = fmt(rate) + '/night';
    document.getElementById('pNights').textContent = nights + ' night' + (nights > 1 ? 's' : '');
    document.getElementById('pSub').textContent    = fmt(sub);
    document.getElementById('pGST').textContent    = fmt(gst);
    document.getElementById('pTotal').textContent  = fmt(total);
    if (prev) prev.style.display = 'block';
    if (btn)  btn.disabled = avail === 0;
    if (btn && avail === 0) btn.textContent = '✗ Room Type Not Available';
    else if (btn) btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>Book Now & Generate Bill — ' + fmt(total);
}

function setMinCheckout() {
    const ci = document.getElementById('checkIn')?.value;
    if (!ci) return;
    const next = new Date(ci);
    next.setDate(next.getDate() + 1);
    const co = document.getElementById('checkOut');
    co.min = next.toISOString().split('T')[0];
    if (co.value && co.value <= ci) co.value = next.toISOString().split('T')[0];
}

// Init on page load
document.addEventListener('DOMContentLoaded', calcPrice);
</script>
</body>
</html>