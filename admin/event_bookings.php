<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action && $id) {
    $map = [
        'confirm'   => "UPDATE event_bookings SET booking_status='confirmed'  WHERE event_booking_id=$id",
        'cancel'    => "UPDATE event_bookings SET booking_status='cancelled', payment_status='pending' WHERE event_booking_id=$id",
        'complete'  => "UPDATE event_bookings SET booking_status='completed' WHERE event_booking_id=$id",
        'paid'      => "UPDATE event_bookings SET payment_status='fully_paid' WHERE event_booking_id=$id",
        'advance'   => "UPDATE event_bookings SET payment_status='advance_paid' WHERE event_booking_id=$id",
    ];
    if (isset($map[$action])) {
        mysqli_query($conn, $map[$action]);
        $_SESSION['alert'] = ['msg' => 'Event booking updated!', 'type' => 'success'];
    }
    header('Location: event_bookings.php'); exit();
}

$filterStatus = $_GET['status'] ?? '';
$filterSearch = sanitize($_GET['search'] ?? '');
$where = "WHERE 1=1";
if ($filterStatus) $where .= " AND eb.booking_status='".sanitize($filterStatus)."'";
if ($filterSearch) $where .= " AND (u.full_name LIKE '%$filterSearch%' OR eb.event_type LIKE '%$filterSearch%')";

$events = mysqli_query($conn,
    "SELECT eb.*, u.full_name, u.phone FROM event_bookings eb
     JOIN users u ON eb.user_id=u.user_id
     $where ORDER BY eb.created_at DESC");

$pb2 = (int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2 = (int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2 = (int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle = 'Event Bookings';
include 'layout_head.php';
?>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" name="search" placeholder="Search guest or event type…" value="<?= htmlspecialchars($filterSearch) ?>">
    </div>
    <select name="status">
      <option value="">All Statuses</option>
      <?php foreach(['pending','confirmed','completed','cancelled'] as $s): ?>
      <option value="<?=$s?>" <?=$filterStatus===$s?'selected':''?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-gold"><i class="fas fa-filter me-1"></i>Filter</button>
    <a href="event_bookings.php" class="btn-navy text-decoration-none" style="padding:9px 16px;border-radius:10px;font-size:.88rem;">Reset</a>
  </form>
</div>

<div class="tcard">
  <div class="tc-head">
    <h4><i class="fas fa-glass-cheers me-2" style="color:#C9A84C;"></i>All Event Bookings</h4>
    <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($events) ?> records</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>#</th><th>Guest</th><th>Event Type</th><th>Venue</th><th>Date & Time</th>
        <th>Guests</th><th>Amount</th><th>Status</th><th>Payment</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while ($e = mysqli_fetch_assoc($events)):
        // Get venue name
        if ($e['venue_type']==='banquet') {
            $vn = mysqli_fetch_assoc(mysqli_query($conn,"SELECT hall_name AS name FROM banquet_halls WHERE hall_id={$e['venue_id']}"));
        } else {
            $vn = mysqli_fetch_assoc(mysqli_query($conn,"SELECT lawn_name AS name FROM party_lawns WHERE lawn_id={$e['venue_id']}"));
        }
        $venueName = $vn['name'] ?? '—';
      ?>
      <tr>
        <td><strong>#<?= $e['event_booking_id'] ?></strong><br><small style="color:#aaa;font-size:.7rem;"><?= date('d M', strtotime($e['created_at'])) ?></small></td>
        <td>
          <strong><?= htmlspecialchars($e['full_name']) ?></strong><br>
          <small style="color:#999;"><?= htmlspecialchars($e['phone']) ?></small>
        </td>
        <td><?= htmlspecialchars($e['event_type'] ?: '—') ?></td>
        <td><?= htmlspecialchars($venueName) ?><br><small style="color:#aaa;"><?= ucfirst($e['venue_type']) ?></small></td>
        <td><?= date('d M Y', strtotime($e['event_date'])) ?><br><small style="color:#999;"><?= date('h:i A', strtotime($e['start_time'])) ?> – <?= date('h:i A', strtotime($e['end_time'])) ?></small></td>
        <td style="text-align:center;"><?= $e['number_of_guests'] ?></td>
        <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($e['total_amount'],0) ?></td>
        <td><span class="bs s-<?= $e['booking_status'] ?>"><?= ucfirst($e['booking_status']) ?></span></td>
        <td><span class="bs s-<?= str_replace('_','',$e['payment_status']) ?>" title="<?= ucfirst(str_replace('_',' ',$e['payment_status'])) ?>"><?= ucfirst(str_replace('_',' ',$e['payment_status'])) ?></span></td>
        <td style="white-space:nowrap;">
          <?php $st=$e['booking_status']; $ps=$e['payment_status']; ?>
          <?php if ($st==='pending'): ?>
            <a href="?action=confirm&id=<?=$e['event_booking_id']?>" class="act-btn act-confirm" onclick="return confirm('Confirm this event booking?')">Confirm</a>
            <a href="?action=cancel&id=<?=$e['event_booking_id']?>" class="act-btn act-cancel ms-1" onclick="return confirm('Cancel?')">Cancel</a>
          <?php elseif ($st==='confirmed'): ?>
            <a href="?action=complete&id=<?=$e['event_booking_id']?>" class="act-btn act-checkout" onclick="return confirm('Mark as completed?')">Complete</a>
            <a href="?action=cancel&id=<?=$e['event_booking_id']?>" class="act-btn act-cancel ms-1" onclick="return confirm('Cancel?')">Cancel</a>
          <?php endif; ?>
          <?php if ($ps==='pending' && $st!=='cancelled'): ?>
            <a href="?action=advance&id=<?=$e['event_booking_id']?>" class="act-btn act-checkin ms-1">Advance</a>
          <?php elseif ($ps==='advance_paid'): ?>
            <a href="?action=paid&id=<?=$e['event_booking_id']?>" class="act-btn act-paid ms-1" onclick="return confirm('Mark fully paid?')">Full Paid</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
