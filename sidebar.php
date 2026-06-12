<?php
$current_page = basename($_SERVER['PHP_SELF']);
function sb($href, $icon, $label, $badge = null) {
    global $current_page;
    $active = (basename($href) === $current_page) ? 'active' : '';
    $b = $badge ? "<span class='sb-badge'>$badge</span>" : '';
    return "<a class='sb-link $active' href='$href'><i class='$icon'></i>$label$b</a>";
}
global $conn;
$pending_bookings = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM room_bookings WHERE booking_status='pending'"))['c'];
$pending_orders   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM food_orders WHERE order_status='pending'"))['c'];
$pending_events   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM event_bookings WHERE booking_status='pending'"))['c'];
?>
<div class="sidebar" id="sidebar">
  <div class="sb-logo">
    <h3><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></h3>
    <span>Admin Control Panel</span>
  </div>
  <div class="sb-section">Main</div>
  <?= sb('dashboard.php','fas fa-tachometer-alt','Dashboard') ?>
  <div class="sb-section">Bookings</div>
  <?= sb('bookings.php',      'fas fa-bed',          'Room Bookings', $pending_bookings > 0 ? $pending_bookings : null) ?>
  <?= sb('food_orders.php',   'fas fa-utensils',     'Food Orders',   $pending_orders   > 0 ? $pending_orders   : null) ?>
  <?= sb('events.php',        'fas fa-glass-cheers', 'Event Bookings',$pending_events   > 0 ? $pending_events   : null) ?>
  <div class="sb-section">Management</div>
  <?= sb('rooms.php',  'fas fa-door-open','Rooms') ?>
  <?= sb('menu.php',   'fas fa-hamburger','Food Menu') ?>
  <?= sb('venues.php', 'fas fa-building', 'Venues') ?>
  <?= sb('users.php',  'fas fa-users',    'Users') ?>
  <?= sb('bills.php',  'fas fa-file-invoice','Bills') ?>
  <div class="sb-section">Account</div>
  <a class="sb-link" href="logout.php"><i class="fas fa-sign-out-alt"></i>Logout</a>
  <a class="sb-link" href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i>View Website</a>
</div>