<?php
// ============================================================
// events.php — Events & Banquet Hall Booking Page
// URL: http://localhost/hotel/events.php
// ============================================================
require_once 'config.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Handle event booking POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_event'])) {
    requireLogin();
    $user_id     = (int)$_SESSION['user_id'];
    $venue_type  = sanitize($_POST['venue_type'] ?? 'banquet');
    $venue_id    = intval($_POST['venue_id']    ?? 0);
    $event_date  = sanitize($_POST['event_date'] ?? '');
    $start_time  = sanitize($_POST['start_time'] ?? '');
    $end_time    = sanitize($_POST['end_time']   ?? '');
    $event_type  = sanitize($_POST['event_type'] ?? '');
    $num_guests  = intval($_POST['number_of_guests'] ?? 1);
    $catering    = isset($_POST['catering_required'])   ? 1 : 0;
    $decoration  = isset($_POST['decoration_required']) ? 1 : 0;
    $special     = sanitize($_POST['special_requirements'] ?? '');

    if (!$venue_id || !$event_date || !$start_time || !$end_time || !$event_type) {
        setAlert('Please fill in all required fields.', 'error');
    } else {
        // Fetch venue info
        $venue = ($venue_type === 'banquet')
            ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT *, hall_name AS venue_name FROM banquet_halls WHERE hall_id=$venue_id AND status='available'"))
            : mysqli_fetch_assoc(mysqli_query($conn, "SELECT *, lawn_name AS venue_name FROM party_lawns WHERE lawn_id=$venue_id AND status='available'"));

        if (!$venue) {
            setAlert('Selected venue not available.', 'error');
        } else {
            $base_price   = (float)$venue['base_price'];
            $catering_fee = $catering   ? 200 * $num_guests : 0;
            $decor_fee    = $decoration ? 15000 : 0;
            $subtotal     = $base_price + $catering_fee + $decor_fee;
            $tax          = $subtotal * GST_EVENT;
            $grand        = $subtotal + $tax;
            $advance      = $grand * 0.25;

            // Save event booking
            $r1 = mysqli_query($conn,
                "INSERT INTO event_bookings
                 (user_id,venue_type,venue_id,event_date,start_time,end_time,
                  event_type,number_of_guests,catering_required,decoration_required,
                  total_amount,advance_payment,special_requirements)
                 VALUES ($user_id,'$venue_type',$venue_id,'$event_date','$start_time',
                         '$end_time','$event_type',$num_guests,$catering,$decoration,
                         $grand,$advance,'$special')");

            if (!$r1) {
                setAlert('Booking failed: ' . mysqli_error($conn), 'error');
            } else {
                $event_id = (int)mysqli_insert_id($conn);
                // Generate bill
                $bill_no = generateBillNumber();
                mysqli_query($conn,
                    "INSERT INTO bills
                     (user_id,bill_number,event_booking_id,event_charges,subtotal,tax_amount,total_amount)
                     VALUES ($user_id,'$bill_no',$event_id,$subtotal,$subtotal,$tax,$grand)");
                $bill_id = (int)mysqli_insert_id($conn);

                setAlert("Event booked! #{$event_id} — Bill #{$bill_no} generated.", 'success');
                redirect("bill.php?bill_id=$bill_id");
            }
        }
    }
}

// Load venues
$halls = mysqli_query($conn, "SELECT * FROM banquet_halls WHERE status='available' ORDER BY base_price");
$lawns = mysqli_query($conn, "SELECT * FROM party_lawns  WHERE status='available' ORDER BY base_price");
$halls_arr = [];
while ($h = mysqli_fetch_assoc($halls)) $halls_arr[] = $h;
$lawns_arr = [];
while ($l = mysqli_fetch_assoc($lawns)) $lawns_arr[] = $l;

$event_types = ['Wedding','Birthday Party','Corporate Event','Anniversary','Baby Shower',
                'Engagement','Conference','Product Launch','Festival Celebration','Other'];
$hall_img  = 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=800';
$lawn_img  = 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?w=800';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Events &amp; Banquets — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--cream:#FAF8F3;--light:#F4F1EA;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--cream);}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}
a{text-decoration:none;}
/* Navbar */
.navbar{background:rgba(13,27,42,.97)!important;backdrop-filter:blur(14px);padding:15px 0;position:sticky;top:0;z-index:999;}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.75rem;font-weight:700;color:#C9A84C!important;}
.nav-link{color:rgba(255,255,255,.82)!important;font-size:.82rem;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;margin:0 8px;transition:color .3s;}
.nav-link:hover,.nav-link.active{color:#C9A84C!important;}
.btn-gold{background:#C9A84C;color:#fff!important;padding:9px 22px;border-radius:25px;font-weight:600;font-size:.82rem;display:inline-block;transition:all .3s;}
.btn-gold:hover{background:#A8872E;}
.btn-outline-gold{border:2px solid #C9A84C;color:#C9A84C!important;background:transparent;padding:8px 22px;border-radius:25px;font-weight:600;font-size:.82rem;display:inline-block;transition:all .3s;}
.btn-outline-gold:hover{background:#C9A84C;color:#fff!important;}
/* Hero */
.hero{height:55vh;min-height:320px;display:flex;align-items:center;justify-content:center;
      background:linear-gradient(rgba(7,14,22,.65),rgba(7,14,22,.65)),
      url('https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=1920') center/cover;
      color:#fff;text-align:center;}
.hero h1{font-size:clamp(2.2rem,5vw,4rem);}
.section-lbl{font-size:.7rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:#C9A84C;}
.gold-bar{width:60px;height:3px;background:linear-gradient(90deg,#C9A84C,#A8872E);margin:14px auto;}
/* Venue Cards */
.vc{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 6px 28px rgba(0,0,0,.09);margin-bottom:28px;transition:all .3s;}
.vc:hover{transform:translateY(-6px);box-shadow:0 16px 48px rgba(0,0,0,.14);}
.vc-img{height:220px;overflow:hidden;position:relative;}
.vc-img img{width:100%;height:100%;object-fit:cover;transition:transform .4s;}
.vc:hover .vc-img img{transform:scale(1.06);}
.vc-overlay{position:absolute;inset:0;background:linear-gradient(transparent 40%,rgba(0,0,0,.7));}
.vc-price{position:absolute;top:14px;right:14px;background:rgba(13,27,42,.9);color:#C9A84C;
          padding:6px 14px;border-radius:22px;font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:700;}
.vc-type{position:absolute;top:14px;left:14px;background:rgba(201,168,76,.9);color:#fff;
         padding:4px 12px;border-radius:18px;font-size:.7rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase;}
.vc-body{padding:22px 24px;}
.vc-name{font-size:1.7rem;color:var(--navy);margin-bottom:8px;}
.vc-desc{color:var(--muted);font-size:.87rem;line-height:1.65;margin-bottom:14px;}
.vc-specs{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:18px;}
.spec{display:flex;align-items:center;gap:6px;background:var(--light);padding:6px 12px;border-radius:18px;font-size:.78rem;font-weight:600;}
.spec i{color:#C9A84C;font-size:.75rem;}
.vc-amens{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:18px;}
.amen{background:var(--light);padding:4px 10px;border-radius:14px;font-size:.74rem;font-weight:600;color:var(--navy);}
.btn-book{background:var(--navy);color:#C9A84C!important;border:none;padding:12px 28px;border-radius:25px;
          font-family:'Jost',sans-serif;font-size:.88rem;font-weight:700;cursor:pointer;transition:all .3s;display:inline-block;}
.btn-book:hover{background:#1E3A5C;}
/* Modal */
.modal-content{border-radius:18px;border:none;overflow:hidden;}
.modal-header{background:var(--navy);color:#fff;padding:20px 26px;}
.modal-title{font-family:'Cormorant Garamond',serif;color:#C9A84C;font-size:1.6rem;}
.modal-header .btn-close{filter:invert(1);}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;padding:11px 14px;font-family:'Jost',sans-serif;font-size:.9rem;}
.form-control:focus,.form-select:focus{border-color:#C9A84C;box-shadow:none;}
.form-label{font-size:.72rem;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--muted);margin-bottom:5px;}
.price-preview{background:linear-gradient(135deg,var(--navy),#1E3A5C);border-radius:14px;padding:20px;color:#fff;margin-top:14px;}
.price-row{display:flex;justify-content:space-between;padding:6px 0;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.1);}
.price-total{display:flex;justify-content:space-between;padding-top:12px;font-weight:700;}
.price-total span:last-child{color:#C9A84C;font-family:'Cormorant Garamond',serif;font-size:1.6rem;}
.btn-submit{background:#C9A84C;color:#fff;border:none;padding:13px;border-radius:12px;font-size:1rem;font-weight:700;width:100%;cursor:pointer;transition:all .3s;}
.btn-submit:hover{background:#A8872E;}
.login-notice{background:linear-gradient(90deg,#fff8e6,#fffde9);border:2px solid #C9A84C;border-radius:14px;padding:16px 22px;margin-bottom:28px;display:flex;align-items:center;gap:14px;font-size:.88rem;}
/* Section heading */
.sec-head{text-align:center;margin-bottom:36px;padding-top:20px;}
.sec-head h2{font-size:2.8rem;color:var(--navy);}
/* No venues */
.no-venue{text-align:center;padding:50px 20px;color:var(--muted);}
.no-venue i{font-size:3rem;color:#e0d8c8;margin-bottom:14px;display:block;}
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
        <li><a class="nav-link" href="rooms.php">Rooms</a></li>
        <li><a class="nav-link" href="dining.php">Dining</a></li>
        <li><a class="nav-link active" href="events.php">Events</a></li>
      </ul>
      <ul class="navbar-nav align-items-center gap-2">
        <?php if (isLoggedIn() || isAdmin()): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" style="color:#C9A84C!important;font-weight:600;">
            <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars(getDisplayName()) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" style="border:none;box-shadow:0 8px 32px rgba(0,0,0,.12);border-radius:12px;padding:8px;">
            <?php if (isLoggedIn()): ?>
            <li><a class="dropdown-item" style="border-radius:8px;" href="mybookings.php"><i class="fas fa-list me-2 text-primary"></i>My Bookings</a></li>
            <li><a class="dropdown-item" style="border-radius:8px;" href="mybills.php"><i class="fas fa-receipt me-2 text-success"></i>My Bills</a></li>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <li><a class="dropdown-item" style="border-radius:8px;" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2 text-warning"></i>Admin Panel</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" style="border-radius:8px;" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
        <li><a class="btn-outline-gold" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
        <li><a class="btn-gold ms-1" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<div class="hero">
  <div>
    <div class="section-lbl mb-3">&#9670; &nbsp; Events &amp; Celebrations &nbsp; &#9670;</div>
    <h1>Banquets &amp; Events</h1>
    <div class="gold-bar"></div>
    <p style="font-size:1rem;color:rgba(255,255,255,.72);">
      Weddings · Corporate Events · Birthday Parties · Anniversaries
    </p>
  </div>
</div>

<div class="container py-5">
  <?= showAlert() ?>

  <?php if (!isLoggedIn()): ?>
  <div class="login-notice">
    <i class="fas fa-info-circle fa-lg" style="color:#C9A84C;flex-shrink:0;"></i>
    <div>
      <strong>Login required to book a venue.</strong>
      <a href="login.php" style="color:#0D1B2A;font-weight:700;margin-left:6px;">Sign in</a> or
      <a href="register.php" style="color:#0D1B2A;font-weight:700;">register</a> to proceed.
    </div>
  </div>
  <?php endif; ?>

  <!-- Banquet Halls -->
  <?php if (!empty($halls_arr)): ?>
  <div class="sec-head">
    <div class="section-lbl mb-2">&#9670; Indoor Venues &#9670;</div>
    <h2>Banquet Halls</h2>
    <div class="gold-bar"></div>
  </div>
  <div class="row g-4">
    <?php foreach ($halls_arr as $h):
      $amens = array_map('trim', explode(',', $h['amenities'] ?? ''));
    ?>
    <div class="col-lg-6">
      <div class="vc">
        <div class="vc-img">
          <img src="<?= $hall_img ?>" alt="<?= htmlspecialchars($h['hall_name']) ?>">
          <div class="vc-overlay"></div>
          <span class="vc-type">Banquet Hall</span>
          <div class="vc-price">&#8377;<?= number_format($h['base_price'], 0) ?>/event</div>
        </div>
        <div class="vc-body">
          <h3 class="vc-name"><?= htmlspecialchars($h['hall_name']) ?></h3>
          <p class="vc-desc"><?= htmlspecialchars($h['description'] ?? '') ?></p>
          <div class="vc-specs">
            <span class="spec"><i class="fas fa-users"></i>Up to <?= $h['capacity'] ?> guests</span>
            <?php if ($h['area_sqft']): ?><span class="spec"><i class="fas fa-ruler-combined"></i><?= $h['area_sqft'] ?> sq.ft</span><?php endif; ?>
            <span class="spec"><i class="fas fa-rupee-sign"></i>&#8377;<?= number_format($h['base_price'], 0) ?></span>
          </div>
          <div class="vc-amens">
            <?php foreach ($amens as $a): if (!trim($a)) continue; ?>
            <span class="amen"><?= htmlspecialchars(trim($a)) ?></span>
            <?php endforeach; ?>
          </div>
          <?php if (isLoggedIn()): ?>
          <button class="btn-book" data-bs-toggle="modal" data-bs-target="#bookModal"
                  onclick="openBookModal('banquet',<?= $h['hall_id'] ?>,'<?= addslashes($h['hall_name']) ?>',<?= $h['base_price'] ?>,<?= $h['capacity'] ?>)">
            <i class="fas fa-calendar-check me-2"></i>Book This Hall
          </button>
          <?php else: ?>
          <a href="login.php" class="btn-book"><i class="fas fa-lock me-2"></i>Login to Book</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Party Lawns -->
  <?php if (!empty($lawns_arr)): ?>
  <div class="sec-head" style="margin-top:30px;">
    <div class="section-lbl mb-2">&#9670; Outdoor Venues &#9670;</div>
    <h2>Party Lawns</h2>
    <div class="gold-bar"></div>
  </div>
  <div class="row g-4">
    <?php foreach ($lawns_arr as $l):
      $amens = array_map('trim', explode(',', $l['amenities'] ?? ''));
    ?>
    <div class="col-lg-6">
      <div class="vc">
        <div class="vc-img">
          <img src="<?= $lawn_img ?>" alt="<?= htmlspecialchars($l['lawn_name']) ?>">
          <div class="vc-overlay"></div>
          <span class="vc-type" style="background:rgba(39,174,96,.9);">Party Lawn</span>
          <div class="vc-price">&#8377;<?= number_format($l['base_price'], 0) ?>/event</div>
        </div>
        <div class="vc-body">
          <h3 class="vc-name"><?= htmlspecialchars($l['lawn_name']) ?></h3>
          <p class="vc-desc"><?= htmlspecialchars($l['description'] ?? '') ?></p>
          <div class="vc-specs">
            <span class="spec"><i class="fas fa-users"></i>Up to <?= $l['capacity'] ?> guests</span>
            <?php if ($l['area_sqft']): ?><span class="spec"><i class="fas fa-ruler-combined"></i><?= $l['area_sqft'] ?> sq.ft</span><?php endif; ?>
            <span class="spec"><i class="fas fa-rupee-sign"></i>&#8377;<?= number_format($l['base_price'], 0) ?></span>
          </div>
          <div class="vc-amens">
            <?php foreach ($amens as $a): if (!trim($a)) continue; ?>
            <span class="amen"><?= htmlspecialchars(trim($a)) ?></span>
            <?php endforeach; ?>
          </div>
          <?php if (isLoggedIn()): ?>
          <button class="btn-book" data-bs-toggle="modal" data-bs-target="#bookModal"
                  onclick="openBookModal('lawn',<?= $l['lawn_id'] ?>,'<?= addslashes($l['lawn_name']) ?>',<?= $l['base_price'] ?>,<?= $l['capacity'] ?>)">
            <i class="fas fa-calendar-check me-2"></i>Book This Lawn
          </button>
          <?php else: ?>
          <a href="login.php" class="btn-book"><i class="fas fa-lock me-2"></i>Login to Book</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (empty($halls_arr) && empty($lawns_arr)): ?>
  <div class="no-venue">
    <i class="fas fa-building"></i>
    <h4>No Venues Available</h4>
    <p>Please import database.sql to load venue data.</p>
  </div>
  <?php endif; ?>
</div>

<!-- BOOKING MODAL -->
<?php if (isLoggedIn()): ?>
<div class="modal fade" id="bookModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-calendar-check me-2"></i>Book <span id="mVenueName">Venue</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:28px;">
        <form method="POST" id="bookForm">
          <input type="hidden" name="book_event" value="1">
          <input type="hidden" name="venue_type" id="mVenueType">
          <input type="hidden" name="venue_id"   id="mVenueId">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Event Type *</label>
              <select class="form-select" name="event_type" required>
                <option value="">Select event type…</option>
                <?php foreach ($event_types as $et): ?>
                <option value="<?= $et ?>"><?= $et ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Number of Guests *</label>
              <input type="number" class="form-control" name="number_of_guests"
                     id="mGuests" min="1" max="500" value="50" required
                     oninput="calcPrice()">
            </div>
            <div class="col-md-4">
              <label class="form-label">Event Date *</label>
              <input type="date" class="form-control" name="event_date"
                     min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Start Time *</label>
              <input type="time" class="form-control" name="start_time" value="10:00" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">End Time *</label>
              <input type="time" class="form-control" name="end_time" value="22:00" required>
            </div>
            <div class="col-12">
              <label class="form-label" style="margin-bottom:8px;">Add-ons</label>
              <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.88rem;font-weight:600;">
                  <input type="checkbox" name="catering_required" id="mCatering" onchange="calcPrice()">
                  <span>Catering (&#8377;200/guest)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.88rem;font-weight:600;">
                  <input type="checkbox" name="decoration_required" id="mDecoration" onchange="calcPrice()">
                  <span>Decoration (&#8377;15,000)</span>
                </label>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Special Requirements</label>
              <textarea class="form-control" name="special_requirements" rows="2"
                        placeholder="Any special needs or requests…"></textarea>
            </div>
          </div>

          <!-- Live price preview -->
          <div class="price-preview">
            <div class="price-row"><span>Venue Base Price</span><span id="pBase">&#8377;0</span></div>
            <div class="price-row"><span id="cateringRow" style="display:none;">Catering</span><span id="pCatering" style="display:none;"></span></div>
            <div class="price-row"><span id="decorRow" style="display:none;">Decoration</span><span id="pDecor" style="display:none;">&#8377;15,000</span></div>
            <div class="price-row"><span>Tax (18% GST)</span><span id="pTax">&#8377;0</span></div>
            <div class="price-total">
              <span>Total Payable</span>
              <span id="pTotal">&#8377;0</span>
            </div>
            <div style="text-align:center;margin-top:8px;font-size:.8rem;color:rgba(255,255,255,.6);">
              Advance payment (25%): <strong id="pAdvance" style="color:#C9A84C;">&#8377;0</strong>
            </div>
          </div>

          <button type="submit" class="btn-submit mt-4">
            <i class="fas fa-check-circle me-2"></i>Confirm Booking &amp; Generate Bill
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<footer>
  <div class="container text-center">
    <p style="color:rgba(255,255,255,.4);font-size:.85rem;">
      &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
    </p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let mBase = 0;
function openBookModal(type, id, name, base, cap) {
    document.getElementById('mVenueType').value = type;
    document.getElementById('mVenueId').value   = id;
    document.getElementById('mVenueName').textContent = name;
    document.getElementById('mGuests').max = cap;
    mBase = base;
    calcPrice();
}
function calcPrice() {
    const guests  = parseInt(document.getElementById('mGuests').value) || 1;
    const cat     = document.getElementById('mCatering')?.checked   ? guests * 200 : 0;
    const dec     = document.getElementById('mDecoration')?.checked ? 15000 : 0;
    const sub     = mBase + cat + dec;
    const tax     = sub * 0.18;
    const total   = sub + tax;
    const advance = total * 0.25;

    document.getElementById('pBase').textContent    = '₹' + mBase.toLocaleString('en-IN');
    document.getElementById('pTax').textContent     = '₹' + Math.round(tax).toLocaleString('en-IN');
    document.getElementById('pTotal').textContent   = '₹' + Math.round(total).toLocaleString('en-IN');
    document.getElementById('pAdvance').textContent = '₹' + Math.round(advance).toLocaleString('en-IN');

    const catRow = document.getElementById('cateringRow');
    const pCat   = document.getElementById('pCatering');
    if (cat > 0) {
        catRow.style.display = pCat.style.display = 'block';
        catRow.textContent = `Catering (${guests} guests)`;
        pCat.textContent   = '₹' + cat.toLocaleString('en-IN');
    } else {
        catRow.style.display = pCat.style.display = 'none';
    }
    const decRow = document.getElementById('decorRow');
    const pDec   = document.getElementById('pDecor');
    decRow.style.display = pDec.style.display = dec > 0 ? 'block' : 'none';
}
</script>
</body>
</html>