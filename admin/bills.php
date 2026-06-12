<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$act = $_GET['act'] ?? '';
$id  = (int)($_GET['id'] ?? 0);

if ($act==='markpaid' && $id) {
    $method = sanitize($_GET['method'] ?? 'cash');
    mysqli_query($conn,"UPDATE bills SET payment_status='paid', payment_method='$method', payment_date=NOW() WHERE bill_id=$id");
    $_SESSION['alert']=['msg'=>'Bill marked as paid!','type'=>'success'];
    header('Location: bills.php'); exit();
}
if ($act==='cancel' && $id) {
    mysqli_query($conn,"UPDATE bills SET payment_status='cancelled' WHERE bill_id=$id");
    $_SESSION['alert']=['msg'=>'Bill cancelled.','type'=>'warning'];
    header('Location: bills.php'); exit();
}

$filterStatus = sanitize($_GET['status'] ?? '');
$filterSearch = sanitize($_GET['search'] ?? '');
$where = "WHERE 1=1";
if ($filterStatus) $where .= " AND b.payment_status='$filterStatus'";
if ($filterSearch) $where .= " AND (u.full_name LIKE '%$filterSearch%' OR b.bill_number LIKE '%$filterSearch%')";

$bills = mysqli_query($conn,
    "SELECT b.*, u.full_name, u.phone FROM bills b
     JOIN users u ON b.user_id=u.user_id
     $where ORDER BY b.bill_date DESC");

$pb2=(int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2=(int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2=(int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle='All Bills';
include 'layout_head.php';
?>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" name="search" placeholder="Search guest or bill #…" value="<?= htmlspecialchars($filterSearch) ?>">
    </div>
    <select name="status">
      <option value="">All Statuses</option>
      <?php foreach(['pending','paid','cancelled'] as $s): ?>
      <option value="<?=$s?>" <?=$filterStatus===$s?'selected':''?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-gold"><i class="fas fa-filter me-1"></i>Filter</button>
    <a href="bills.php" class="btn-navy text-decoration-none" style="padding:9px 16px;border-radius:10px;font-size:.88rem;">Reset</a>
  </form>
  <span style="margin-left:auto;color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($bills) ?> bills</span>
</div>

<div class="tcard">
  <div class="tc-head">
    <h4><i class="fas fa-file-invoice me-2" style="color:#C9A84C;"></i>All Bills</h4>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>Bill #</th><th>Guest</th><th>Date</th>
        <th>Room</th><th>Food</th><th>Event</th>
        <th>Subtotal</th><th>Tax</th><th>Discount</th><th>Total</th>
        <th>Method</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while ($b = mysqli_fetch_assoc($bills)): ?>
      <tr>
        <td><strong style="font-size:.78rem;"><?= htmlspecialchars($b['bill_number']) ?></strong></td>
        <td>
          <strong><?= htmlspecialchars($b['full_name']) ?></strong><br>
          <small style="color:#999;"><?= htmlspecialchars($b['phone']) ?></small>
        </td>
        <td style="font-size:.8rem;"><?= date('d M Y', strtotime($b['bill_date'])) ?></td>
        <td style="font-size:.82rem;"><?= $b['room_charges']>0 ? '&#8377;'.number_format($b['room_charges'],0) : '—' ?></td>
        <td style="font-size:.82rem;"><?= $b['food_charges']>0 ? '&#8377;'.number_format($b['food_charges'],0) : '—' ?></td>
        <td style="font-size:.82rem;"><?= $b['event_charges']>0 ? '&#8377;'.number_format($b['event_charges'],0) : '—' ?></td>
        <td>&#8377;<?= number_format($b['subtotal'],0) ?></td>
        <td style="color:#e67e22;">&#8377;<?= number_format($b['tax_amount'],0) ?></td>
        <td style="color:#27ae60;">-&#8377;<?= number_format($b['discount_amount'],0) ?></td>
        <td style="font-weight:700;color:#C9A84C;font-size:1rem;">&#8377;<?= number_format($b['total_amount'],0) ?></td>
        <td style="font-size:.8rem;"><?= $b['payment_method'] ? ucfirst($b['payment_method']) : '—' ?></td>
        <td><span class="bs s-<?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span></td>
        <td style="white-space:nowrap;">
          <?php if ($b['payment_status']==='pending'): ?>
          <div class="dropdown d-inline">
            <button class="act-btn act-paid dropdown-toggle" data-bs-toggle="dropdown">Mark Paid</button>
            <ul class="dropdown-menu dropdown-menu-end" style="font-size:.82rem;">
              <?php foreach(['cash','card','upi','online'] as $m): ?>
              <li><a class="dropdown-item" href="?act=markpaid&id=<?=$b['bill_id']?>&method=<?=$m?>" onclick="return confirm('Mark paid via <?=$m?>?')"><?= ucfirst($m) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <a href="?act=cancel&id=<?=$b['bill_id']?>" class="act-btn act-cancel ms-1" onclick="return confirm('Cancel this bill?')">Cancel</a>
          <?php else: ?>
          <span style="color:#bbb;font-size:.75rem;">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
