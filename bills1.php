<?php
require_once '../config.php';
requireAdmin();
if(isset($_GET['paid'])){ $id=intval($_GET['paid']); mysqli_query($conn,"UPDATE bills SET payment_status='paid',payment_method='cash',payment_date=NOW() WHERE bill_id=$id"); redirect('bills.php'); }
$filter=sanitize($_GET['filter']??'');
$where=$filter?"WHERE b.payment_status='$filter'":'';
$bills=mysqli_query($conn,"SELECT b.*,u.full_name,u.email FROM bills b JOIN users u ON b.user_id=u.user_id $where ORDER BY b.bill_date DESC");
$page_heading='Bills Management'; include 'admin_head.php';
?>
</head><body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <h2><i class="fas fa-file-invoice me-2" style="color:var(--gold)"></i>Bills</h2>
    <div style="display:flex;gap:8px;">
      <?php foreach([''=>'All','pending'=>'Pending','paid'=>'Paid'] as $v=>$l): ?>
      <a href="?filter=<?=$v?>" style="padding:6px 16px;border-radius:20px;font-size:.8rem;font-weight:600;text-decoration:none;<?=$filter===$v?'background:var(--gold);color:#fff;':'background:#f0f0f0;color:var(--muted);'?>"><?=$l?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Bill No.</th><th>Guest</th><th>Date</th><th>Type</th><th>Room</th><th>Food</th><th>Event</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php while($b=mysqli_fetch_assoc($bills)): ?>
        <tr>
          <td style="font-weight:600;color:var(--gold);"><?=$b['bill_number']?></td>
          <td><?=htmlspecialchars($b['full_name'])?><br><small style="color:var(--muted);"><?=htmlspecialchars($b['email'])?></small></td>
          <td><?=date('d M Y H:i',strtotime($b['bill_date']))?></td>
          <td style="font-size:.78rem;">
            <?=$b['room_booking_id']?'<span class="badge-status s-confirmed" style="font-size:.65rem;">Room</span>':''?>
            <?=$b['food_order_id']?'<span class="badge-status s-preparing" style="font-size:.65rem;">Food</span>':''?>
            <?=$b['event_booking_id']?'<span class="badge-status s-pending" style="font-size:.65rem;">Event</span>':''?>
          </td>
          <td>&#8377;<?=number_format($b['room_charges'],0)?></td>
          <td>&#8377;<?=number_format($b['food_charges'],0)?></td>
          <td>&#8377;<?=number_format($b['event_charges'],0)?></td>
          <td style="font-weight:700;color:var(--gold);">&#8377;<?=number_format($b['total_amount'],2)?></td>
          <td><span class="badge-status s-<?=$b['payment_status']?>"><?=ucfirst($b['payment_status'])?></span></td>
          <td>
            <?php if($b['payment_status']==='pending'): ?>
            <a href="?paid=<?=$b['bill_id']?>&<?=($filter?'filter='.$filter:'')?>" class="btn-action btn-confirm"><i class="fas fa-check"></i>Mark Paid</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>