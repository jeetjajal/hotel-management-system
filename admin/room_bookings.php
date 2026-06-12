<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

// Handle actions
$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action && $id) {
    $map = [
        'confirm'  => "UPDATE room_bookings SET booking_status='confirmed' WHERE booking_id=$id",
        'cancel'   => "UPDATE room_bookings SET booking_status='cancelled', payment_status='cancelled' WHERE booking_id=$id",
        'checkin'  => "UPDATE room_bookings SET booking_status='checked_in' WHERE booking_id=$id",
        'checkout' => "UPDATE room_bookings SET booking_status='checked_out' WHERE booking_id=$id",
    ];
    if (isset($map[$action])) {
        mysqli_query($conn, $map[$action]);
        // Update room status on checkin/checkout
        if ($action === 'checkin') {
            $row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT room_id FROM room_bookings WHERE booking_id=$id"));
            if ($row && $row['room_id']) mysqli_query($conn,"UPDATE rooms SET status='occupied' WHERE room_id={$row['room_id']}");
        }
        if ($action === 'checkout' || $action === 'cancel') {
            $row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT room_id FROM room_bookings WHERE booking_id=$id"));
            if ($row && $row['room_id']) mysqli_query($conn,"UPDATE rooms SET status='available' WHERE room_id={$row['room_id']}");
        }
        $_SESSION['alert'] = ['msg' => ucfirst($action).' successful!', 'type' => 'success'];
    }
    header('Location: room_bookings.php'); exit();
}

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterSearch = sanitize($_GET['search'] ?? '');
$where = "WHERE 1=1";
if ($filterStatus) $where .= " AND rb.booking_status='".sanitize($filterStatus)."'";
if ($filterSearch) $where .= " AND (u.full_name LIKE '%$filterSearch%' OR u.phone LIKE '%$filterSearch%' OR r.room_number LIKE '%$filterSearch%')";

$bookings = mysqli_query($conn,
    "SELECT rb.*, u.full_name, u.email, u.phone, r.room_number, rt.type_name
     FROM room_bookings rb
     JOIN users u ON rb.user_id = u.user_id
     LEFT JOIN rooms r ON rb.room_id = r.room_id
     LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
     $where ORDER BY rb.created_at DESC");

$pb2 = (int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2 = (int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2 = (int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle = 'Room Bookings';
include 'layout_head.php';
?>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;width:100%;">
    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" name="search" placeholder="Search guest, room…" value="<?= htmlspecialchars($filterSearch) ?>">
    </div>
    <select name="status">
      <option value="">All Statuses</option>
      <?php foreach(['pending','confirmed','checked_in','checked_out','cancelled'] as $s): ?>
      <option value="<?=$s?>" <?=$filterStatus===$s?'selected':''?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-gold"><i class="fas fa-filter me-1"></i>Filter</button>
    <a href="room_bookings.php" class="btn-navy text-decoration-none" style="padding:9px 16px;border-radius:10px;font-size:.88rem;">Reset</a>
  </form>
</div>

<div class="tcard">
  <div class="tc-head">
    <h4><i class="fas fa-bed me-2" style="color:#C9A84C;"></i>All Room Bookings</h4>
    <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($bookings) ?> records</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>#</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th>
        <th>Nights</th><th>Guests</th><th>Amount</th><th>Status</th><th>Payment</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while ($b = mysqli_fetch_assoc($bookings)): 
        $nights = max(1,(new DateTime($b['check_in_date']))->diff(new DateTime($b['check_out_date']))->days);
      ?>
      <tr>
        <td><strong>#<?= $b['booking_id'] ?></strong><br><small style="color:#aaa;font-size:.7rem;"><?= date('d M Y', strtotime($b['created_at'])) ?></small></td>
        <td>
          <strong><?= htmlspecialchars($b['full_name']) ?></strong><br>
          <small style="color:#999"><?= htmlspecialchars($b['phone']) ?></small><br>
          <small style="color:#aaa;font-size:.7rem;"><?= htmlspecialchars($b['email']) ?></small>
        </td>
        <td><strong><?= $b['room_number'] ?? '–' ?></strong><br><small style="color:#888;"><?= htmlspecialchars($b['type_name'] ?? '') ?></small></td>
        <td><?= date('d M Y', strtotime($b['check_in_date'])) ?></td>
        <td><?= date('d M Y', strtotime($b['check_out_date'])) ?></td>
        <td style="text-align:center;"><?= $nights ?></td>
        <td style="text-align:center;"><?= $b['adults'] ?>A + <?= $b['children'] ?>C</td>
        <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($b['total_amount'],0) ?></td>
        <td><span class="bs s-<?= $b['booking_status'] ?>"><?= ucfirst(str_replace('_',' ',$b['booking_status'])) ?></span></td>
        <td><span class="bs s-<?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span></td>
        <td style="white-space:nowrap;">
          <?php $st = $b['booking_status']; ?>
          <?php if ($st==='pending'): ?>
            <a href="?action=confirm&id=<?=$b['booking_id']?>" class="act-btn act-confirm" onclick="return confirm('Confirm this booking?')">Confirm</a>
            <a href="?action=cancel&id=<?=$b['booking_id']?>" class="act-btn act-cancel" onclick="return confirm('Cancel this booking?')">Cancel</a>
          <?php elseif ($st==='confirmed'): ?>
            <a href="?action=checkin&id=<?=$b['booking_id']?>" class="act-btn act-checkin" onclick="return confirm('Mark as checked in?')">Check-in</a>
            <a href="?action=cancel&id=<?=$b['booking_id']?>" class="act-btn act-cancel" onclick="return confirm('Cancel?')">Cancel</a>
          <?php elseif ($st==='checked_in'): ?>
            <a href="?action=checkout&id=<?=$b['booking_id']?>" class="act-btn act-checkout" onclick="return confirm('Mark as checked out?')">Check-out</a>
          <?php else: ?>
            <span style="color:#bbb;font-size:.75rem;">—</span>
          <?php endif; ?>
          <?php if ($b['special_requests']): ?>
            <button class="act-btn act-edit ms-1" title="Special Request" onclick="alert('<?=htmlspecialchars($b['special_requests'],ENT_QUOTES)?>')">
              <i class="fas fa-comment-alt"></i>
            </button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
