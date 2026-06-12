<?php
require_once '../config.php';
requireAdmin();
function q($conn,$sql){$r=mysqli_fetch_assoc(mysqli_query($conn,$sql));return $r?array_values($r)[0]:0;}

$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action && $id) {
    $map = [
        'pending'   => "UPDATE food_orders SET order_status='pending'   WHERE order_id=$id",
        'preparing' => "UPDATE food_orders SET order_status='preparing' WHERE order_id=$id",
        'ready'     => "UPDATE food_orders SET order_status='ready'     WHERE order_id=$id",
        'delivered' => "UPDATE food_orders SET order_status='delivered' WHERE order_id=$id",
        'cancelled' => "UPDATE food_orders SET order_status='cancelled' WHERE order_id=$id",
        'paid'      => "UPDATE food_orders SET payment_status='paid'    WHERE order_id=$id",
    ];
    if (isset($map[$action])) {
        mysqli_query($conn, $map[$action]);
        $_SESSION['alert'] = ['msg' => 'Order updated to '.ucfirst($action).'!', 'type' => 'success'];
    }
    header('Location: food_orders.php'); exit();
}

$filterStatus = $_GET['status'] ?? '';
$filterSearch = sanitize($_GET['search'] ?? '');
$where = "WHERE 1=1";
if ($filterStatus) $where .= " AND fo.order_status='".sanitize($filterStatus)."'";
if ($filterSearch) $where .= " AND u.full_name LIKE '%$filterSearch%'";

$orders = mysqli_query($conn,
    "SELECT fo.*, u.full_name, u.phone FROM food_orders fo
     JOIN users u ON fo.user_id=u.user_id
     $where ORDER BY fo.order_date DESC");

$pb2 = (int)q($conn,"SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2 = (int)q($conn,"SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2 = (int)q($conn,"SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");
$pageTitle = 'Food Orders';
include 'layout_head.php';
?>

<div class="filter-bar">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" name="search" placeholder="Search guest…" value="<?= htmlspecialchars($filterSearch) ?>">
    </div>
    <select name="status">
      <option value="">All Statuses</option>
      <?php foreach(['pending','preparing','ready','delivered','cancelled'] as $s): ?>
      <option value="<?=$s?>" <?=$filterStatus===$s?'selected':''?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-gold"><i class="fas fa-filter me-1"></i>Filter</button>
    <a href="food_orders.php" class="btn-navy text-decoration-none" style="padding:9px 16px;border-radius:10px;font-size:.88rem;">Reset</a>
  </form>
</div>

<div class="tcard">
  <div class="tc-head">
    <h4><i class="fas fa-utensils me-2" style="color:#C9A84C;"></i>All Food Orders</h4>
    <span style="color:#7a7a7a;font-size:.82rem;"><?= mysqli_num_rows($orders) ?> records</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>#</th><th>Guest</th><th>Date & Time</th><th>Amount</th>
        <th>Order Status</th><th>Payment</th><th>Items</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while ($o = mysqli_fetch_assoc($orders)): 
        // Get items
        $items = mysqli_query($conn,
          "SELECT rm.item_name, oi.quantity, oi.unit_price
           FROM food_order_items oi
           JOIN restaurant_menu rm ON oi.menu_id=rm.menu_id
           WHERE oi.order_id={$o['order_id']}");
        $itemsList = [];
        while ($i = mysqli_fetch_assoc($items)) $itemsList[] = "{$i['item_name']} ×{$i['quantity']}";
      ?>
      <tr>
        <td><strong>#<?= $o['order_id'] ?></strong></td>
        <td>
          <strong><?= htmlspecialchars($o['full_name']) ?></strong><br>
          <small style="color:#999;"><?= htmlspecialchars($o['phone']) ?></small>
        </td>
        <td><?= date('d M Y', strtotime($o['order_date'])) ?><br><small style="color:#999;"><?= date('h:i A', strtotime($o['order_date'])) ?></small></td>
        <td style="font-weight:700;color:#C9A84C;">&#8377;<?= number_format($o['total_amount'],0) ?></td>
        <td><span class="bs s-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
        <td><span class="bs s-<?= $o['payment_status'] ?>"><?= ucfirst($o['payment_status']) ?></span></td>
        <td style="font-size:.78rem;max-width:180px;"><?= implode(', ', $itemsList) ?></td>
        <td style="white-space:nowrap;">
          <?php $st = $o['order_status']; ?>
          <?php if ($st==='pending'): ?>
            <a href="?action=preparing&id=<?=$o['order_id']?>" class="act-btn act-confirm">Preparing</a>
            <a href="?action=cancelled&id=<?=$o['order_id']?>" class="act-btn act-cancel ms-1" onclick="return confirm('Cancel order?')">Cancel</a>
          <?php elseif ($st==='preparing'): ?>
            <a href="?action=ready&id=<?=$o['order_id']?>" class="act-btn act-checkin">Ready</a>
          <?php elseif ($st==='ready'): ?>
            <a href="?action=delivered&id=<?=$o['order_id']?>" class="act-btn act-checkout">Delivered</a>
          <?php endif; ?>
          <?php if ($o['payment_status']==='pending' && $st!=='cancelled'): ?>
            <a href="?action=paid&id=<?=$o['order_id']?>" class="act-btn act-paid ms-1" onclick="return confirm('Mark as paid?')">Paid</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout_foot.php'; ?>
