<?php
// ============================================================
// food_checkout.php — Food Cart Checkout
// Flow: cart POST → food_orders + food_order_items + bills
//       → food_bill.php?order_id=X
// ============================================================
require_once 'config.php';
requireLogin();

if (empty($_SESSION['cart'])) {
    setAlert('Your cart is empty. Add items first.', 'warning');
    redirect('dining.php');
}

$error = '';

// ── Handle POST submission ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid      = (int)$_SESSION['user_id'];
    $delivery = sanitize($_POST['delivery_address']      ?? '');
    $notes    = sanitize($_POST['special_instructions']  ?? '');
    $bid_raw  = intval($_POST['booking_id'] ?? 0);
    $bid      = $bid_raw > 0 ? $bid_raw : null;

    if (empty($delivery)) {
        $error = 'Please enter a room number or delivery address.';
    } else {
        // 1. Calculate totals from session cart
        $sub = 0.0;
        foreach ($_SESSION['cart'] as $item)
            $sub += (float)$item['price'] * (int)$item['quantity'];
        $tax   = round($sub * GST_FOOD, 2);
        $total = round($sub + $tax, 2);

        // 2. Save food order
        $r1 = mysqli_query($conn,
            "INSERT INTO food_orders
             (user_id, booking_id, total_amount, delivery_address, special_instructions)
             VALUES ($uid, " . ($bid ? $bid : 'NULL') . ", $total, '$delivery', '$notes')");

        if (!$r1) {
            $error = 'Order save failed: ' . mysqli_error($conn);
        } else {
            $order_id = (int)mysqli_insert_id($conn);

            // 3. Save each cart item into food_order_items
            $all_ok = true;
            foreach ($_SESSION['cart'] as $mid => $item) {
                $qty   = (int)$item['quantity'];
                $price = (float)$item['price'];
                $ri    = mysqli_query($conn,
                    "INSERT INTO food_order_items (order_id, menu_id, quantity, unit_price)
                     VALUES ($order_id, $mid, $qty, $price)");
                if (!$ri) { $all_ok = false; break; }
            }

            if (!$all_ok) {
                $error = 'Could not save order items: ' . mysqli_error($conn);
            } else {
                // 4. Save bill into bills table
                $bill_no = generateBillNumber();
                $r2 = mysqli_query($conn,
                    "INSERT INTO bills
                     (user_id, bill_number, food_order_id,
                      food_charges, room_charges, event_charges,
                      subtotal, tax_amount, total_amount)
                     VALUES ($uid, '$bill_no', $order_id,
                             $sub, 0, 0,
                             $sub, $tax, $total)");

                if (!$r2) {
                    $error = 'Bill generation failed: ' . mysqli_error($conn);
                } else {
                    // 5. Clear cart and redirect to bill.php
                    $_SESSION['cart'] = [];
                    setAlert("Order #{$order_id} placed! Bill #{$bill_no} generated.", 'success');
                    header("Location: bill.php?bill_id=$bill_id");
                    exit();
                }
            }
        }
    }
}

// Cart subtotal for display
$cart_sub = 0.0;
foreach ($_SESSION['cart'] as $item)
    $cart_sub += (float)$item['price'] * (int)$item['quantity'];
$cart_gst   = round($cart_sub * GST_FOOD, 2);
$cart_total = $cart_sub + $cart_gst;

// Fetch active room bookings for linking
$uid2     = (int)$_SESSION['user_id'];
$bookings = mysqli_query($conn,
    "SELECT rb.booking_id, rb.check_in_date, rb.check_out_date, r.room_number
     FROM room_bookings rb
     LEFT JOIN rooms r ON rb.room_id = r.room_id
     WHERE rb.user_id = $uid2
       AND rb.booking_status IN ('confirmed','checked_in')
     ORDER BY rb.check_in_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Food Checkout — <?= SITE_NAME ?></title>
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
.panel{background:#fff;border-radius:18px;padding:30px;box-shadow:0 6px 28px rgba(0,0,0,.08);margin-bottom:20px;}
.panel h4{font-size:1.7rem;color:var(--navy);border-bottom:3px solid var(--gold);padding-bottom:10px;margin-bottom:20px;}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;padding:11px 14px;font-family:'Jost',sans-serif;font-size:.9rem;}
.form-control:focus,.form-select:focus{border-color:var(--gold);box-shadow:none;}
.form-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-bottom:5px;}
.btn-order{background:var(--gold);color:#fff;border:none;padding:14px;border-radius:12px;
           font-size:1rem;font-weight:700;width:100%;cursor:pointer;transition:all .3s;margin-top:6px;}
.btn-order:hover{background:#A8872E;transform:translateY(-2px);}
/* Cart items */
.ci{display:flex;justify-content:space-between;align-items:center;padding:11px 0;border-bottom:1px solid #f0ebe0;}
.ci-name{font-weight:600;font-size:.92rem;}
.ci-detail{font-size:.78rem;color:var(--muted);margin-top:2px;}
.ci-price{font-weight:700;color:var(--gold);font-size:.95rem;}
/* Totals */
.tot-row{display:flex;justify-content:space-between;padding:8px 0;font-size:.9rem;}
.tot-grand{display:flex;justify-content:space-between;padding-top:13px;border-top:2px solid var(--gold);
           font-weight:700;font-size:1rem;}
.tot-grand-val{font-family:'Cormorant Garamond',serif;font-size:2rem;color:var(--gold);}
.err{background:#f8d7da;border-left:4px solid #721c24;color:#721c24;
     border-radius:10px;padding:12px 18px;margin-bottom:16px;font-size:.88rem;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></a>
    <div style="display:flex;align-items:center;gap:16px;">
      <a href="dining.php" style="color:var(--gold);font-size:.88rem;text-decoration:none;">
        <i class="fas fa-arrow-left me-1"></i>Back to Menu
      </a>
      <a href="mybills.php" style="color:rgba(255,255,255,.7);font-size:.82rem;text-decoration:none;">
        <i class="fas fa-receipt me-1"></i>My Bills
      </a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h2 class="mb-4" style="color:var(--navy);font-size:2.2rem;">
    <i class="fas fa-receipt me-2" style="color:var(--gold);"></i>Complete Your Food Order
  </h2>

  <?php if ($error): ?>
  <div class="err"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?= showAlert() ?>

  <div class="row g-4">

    <!-- Left: Delivery form -->
    <div class="col-lg-7">
      <div class="panel">
        <h4><i class="fas fa-motorcycle me-2" style="color:var(--gold);font-size:1.2rem;"></i>Delivery Details</h4>
        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Room Number or Delivery Address *</label>
            <textarea class="form-control" name="delivery_address" rows="3"
                      placeholder="e.g. Room 201, or Table 5 in Restaurant..."
                      required><?= htmlspecialchars($_POST['delivery_address'] ?? '') ?></textarea>
          </div>

          <?php
          $bk_rows = [];
          if ($bookings) while ($b = mysqli_fetch_assoc($bookings)) $bk_rows[] = $b;
          if (!empty($bk_rows)):
          ?>
          <div class="mb-3">
            <label class="form-label">Link to Room Booking (optional)</label>
            <select class="form-select" name="booking_id">
              <option value="0">— Standalone food order —</option>
              <?php foreach ($bk_rows as $b): ?>
              <option value="<?= $b['booking_id'] ?>">
                Room <?= $b['room_number'] ?>
                (<?= date('d M', strtotime($b['check_in_date'])) ?> –
                 <?= date('d M', strtotime($b['check_out_date'])) ?>)
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>

          <div class="mb-4">
            <label class="form-label">Special Instructions (optional)</label>
            <textarea class="form-control" name="special_instructions" rows="2"
                      placeholder="No onion, extra spicy, pack separately..."><?= htmlspecialchars($_POST['special_instructions'] ?? '') ?></textarea>
          </div>

          <div style="background:#fffdf0;border-left:4px solid var(--gold);border-radius:8px;
                      padding:13px 16px;margin-bottom:18px;font-size:.84rem;color:#856404;">
            <strong><i class="fas fa-info-circle me-1"></i>Note:</strong>
            Food order will be saved to database. Bill generated automatically.
            5% GST applicable on all food items.
          </div>

          <button type="submit" class="btn-order">
            <i class="fas fa-check-circle me-2"></i>Place Order &amp; Generate Bill
          </button>
        </form>
      </div>
    </div>

    <!-- Right: Order summary -->
    <div class="col-lg-5">
      <div class="panel">
        <h4><i class="fas fa-shopping-cart me-2" style="color:var(--gold);font-size:1.2rem;"></i>Order Summary</h4>

        <?php foreach ($_SESSION['cart'] as $item): ?>
        <div class="ci">
          <div>
            <div class="ci-name"><?= htmlspecialchars($item['item_name']) ?></div>
            <div class="ci-detail">
              &#8377;<?= number_format($item['price'], 0) ?> × <?= $item['quantity'] ?>
            </div>
          </div>
          <div class="ci-price">
            &#8377;<?= number_format($item['price'] * $item['quantity'], 0) ?>
          </div>
        </div>
        <?php endforeach; ?>

        <div class="mt-3">
          <div class="tot-row">
            <span style="color:var(--muted);">Subtotal</span>
            <span>&#8377;<?= number_format($cart_sub, 2) ?></span>
          </div>
          <div class="tot-row">
            <span style="color:var(--muted);">GST (5%)</span>
            <span>&#8377;<?= number_format($cart_gst, 2) ?></span>
          </div>
          <div class="tot-grand">
            <span>Total Payable</span>
            <span class="tot-grand-val">&#8377;<?= number_format($cart_total, 2) ?></span>
          </div>
        </div>

        <div style="margin-top:16px;">
          <a href="dining.php"
             style="display:block;text-align:center;padding:10px;border:2px solid #e0d8c8;
                    border-radius:10px;color:var(--muted);font-size:.88rem;font-weight:600;text-decoration:none;">
            <i class="fas fa-edit me-1"></i>Edit Cart
          </a>
        </div>
      </div>
    </div>

  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>