<?php
// layout_head.php — shared admin sidebar + CSS header
// $pageTitle must be set before include
$pb2 = (int)q($conn, "SELECT COUNT(*) FROM room_bookings WHERE booking_status='pending'");
$pf2 = (int)q($conn, "SELECT COUNT(*) FROM food_orders WHERE order_status='pending'");
$pe2 = (int)q($conn, "SELECT COUNT(*) FROM event_bookings WHERE booking_status='pending'");

function sbLink($url, $icon, $label, $badge = 0) {
    $pg = basename($_SERVER['PHP_SELF']);
    $active = (basename($url) === $pg) ? ' active' : '';
    $bd = $badge ? "<span class='sb-badge'>$badge</span>" : '';
    return "<a href='$url' class='sb-link$active'><i class='$icon'></i>$label$bd</a>";
}

// Alert from session
$alert = '';
if (isset($_SESSION['alert'])) {
    $a = $_SESSION['alert'];
    unset($_SESSION['alert']);
    $map = ['success'=>['#d4edda','#155724','✓'], 'error'=>['#f8d7da','#721c24','✕'],
            'warning'=>['#fff3cd','#856404','⚠'],  'info'=>['#cce5ff','#004085','ℹ']];
    [$bg,$cl,$ic] = $map[$a['type']] ?? $map['info'];
    $alert = "<div class='sa-alert' style='background:$bg;color:$cl;border-left:4px solid $cl'>
        <strong>$ic</strong> ".htmlspecialchars($a['msg'])."</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> — <?= SITE_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--navy:#0D1B2A;--navy2:#162032;--sb:255px;--bg:#F4F6FB;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;background:var(--bg);color:#1a1a2e;}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}

/* Sidebar */
.sb{position:fixed;top:0;left:0;width:var(--sb);height:100vh;background:var(--navy);
    color:#fff;z-index:1000;overflow-y:auto;display:flex;flex-direction:column;transition:width .3s;}
.sb::-webkit-scrollbar{width:4px;}
.sb::-webkit-scrollbar-thumb{background:#C9A84C;border-radius:10px;}
.sb-logo{padding:22px 20px 16px;background:var(--navy2);border-bottom:1px solid rgba(201,168,76,.2);}
.sb-logo h3{font-family:'Cormorant Garamond',serif;color:#C9A84C;font-size:1.3rem;}
.sb-logo span{color:rgba(255,255,255,.4);font-size:.7rem;display:block;margin-top:3px;}
.sb-sec{padding:12px 18px 4px;color:#C9A84C;font-size:.62rem;text-transform:uppercase;letter-spacing:1.5px;font-weight:700;}
.sb-link{display:flex;align-items:center;gap:10px;padding:10px 20px;
         color:rgba(255,255,255,.65);font-size:.84rem;font-weight:500;text-decoration:none;
         border-left:3px solid transparent;transition:all .2s;}
.sb-link:hover{background:rgba(255,255,255,.05);color:#fff;border-left-color:#C9A84C;}
.sb-link.active{background:linear-gradient(90deg,rgba(201,168,76,.18),transparent);color:#E8C97A;border-left-color:#C9A84C;font-weight:600;}
.sb-link i{width:17px;text-align:center;font-size:.88rem;}
.sb-badge{margin-left:auto;background:#e74c3c;color:#fff;font-size:.63rem;font-weight:700;padding:2px 7px;border-radius:20px;}

/* Main area */
.main{margin-left:var(--sb);padding:22px 26px;min-height:100vh;}
.topbar{background:#fff;border-radius:14px;padding:14px 22px;margin-bottom:20px;
        display:flex;justify-content:space-between;align-items:center;
        box-shadow:0 4px 20px rgba(0,0,0,.07);}
.topbar h2{font-size:1.7rem;color:var(--navy);}
.date-chip{background:linear-gradient(135deg,#C9A84C,#a8872e);color:#fff;padding:6px 16px;border-radius:30px;font-size:.78rem;font-weight:600;}
.admin-chip{background:var(--navy);color:#C9A84C;padding:6px 14px;border-radius:25px;font-size:.78rem;font-weight:600;}

/* Stats */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:20px;}
.sc{background:#fff;border-radius:14px;padding:18px;box-shadow:0 4px 18px rgba(0,0,0,.07);
    border-top:3px solid #C9A84C;cursor:pointer;transition:transform .25s,box-shadow .25s;}
.sc:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(0,0,0,.11);}
.sc.blue{border-top-color:#2980B9;}.sc.green{border-top-color:#27AE60;}
.sc.purple{border-top-color:#8E44AD;}.sc.orange{border-top-color:#E67E22;}
.sc-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1rem;color:#fff;margin-bottom:10px;}
.ic-gold{background:linear-gradient(135deg,#C9A84C,#a8872e);}
.ic-blue{background:linear-gradient(135deg,#2980B9,#1a5c87);}
.ic-green{background:linear-gradient(135deg,#27AE60,#1a7a41);}
.ic-purple{background:linear-gradient(135deg,#8E44AD,#6c2f8a);}
.ic-orange{background:linear-gradient(135deg,#E67E22,#b35f0d);}
.sc-val{font-size:2rem;font-weight:700;color:var(--navy);font-family:'Cormorant Garamond',serif;line-height:1;}
.sc-lbl{color:#5a5a7a;font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.8px;margin:4px 0 8px;}
.sc-sub{padding-top:8px;border-top:1px solid #eef0f6;font-size:.75rem;color:#7a7a7a;}

/* Revenue */
.rev-panel{background:linear-gradient(135deg,var(--navy),var(--navy2));border-radius:14px;
           padding:22px 26px;margin-bottom:20px;color:#fff;box-shadow:0 8px 30px rgba(13,27,42,.25);}
.rev-panel h3{color:#E8C97A;font-size:1.4rem;margin-bottom:16px;}
.rev-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:12px;}
.rev-item{text-align:center;padding:12px 8px;background:rgba(255,255,255,.07);border-radius:10px;}
.rev-amt{font-size:1.3rem;font-weight:700;color:#E8C97A;font-family:'Cormorant Garamond',serif;}
.rev-lbl{font-size:.7rem;color:rgba(255,255,255,.5);margin-top:4px;}
.rev-total{text-align:center;padding:16px;background:linear-gradient(135deg,#C9A84C,#a8872e);border-radius:10px;}
.rev-total-amt{font-size:1.9rem;font-weight:700;color:#fff;font-family:'Cormorant Garamond',serif;}

/* Cards & Tables */
.tcard{background:#fff;border-radius:14px;padding:18px 20px;margin-bottom:18px;box-shadow:0 4px 18px rgba(0,0,0,.07);}
.tc-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:10px;border-bottom:2px solid rgba(201,168,76,.12);}
.tc-head h4{font-size:1.25rem;color:var(--navy);}
.tc-head a{color:#C9A84C;font-size:.82rem;font-weight:600;text-decoration:none;}
.table th{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#7a7a7a;background:#fafaf8;border-bottom:2px solid #eee;}
.table td{font-size:.85rem;vertical-align:middle;border-color:#f5f5f5;}
.table tbody tr:hover{background:#fafaf8;}

/* Status badges */
.bs{padding:3px 10px;border-radius:18px;font-size:.68rem;font-weight:700;text-transform:uppercase;}
.s-pending    {background:#fff3cd;color:#856404;}
.s-confirmed  {background:#cce5ff;color:#004085;}
.s-checked_in {background:#d4edda;color:#155724;}
.s-checked_out{background:#e2e3e5;color:#383d41;}
.s-cancelled  {background:#f8d7da;color:#721c24;}
.s-preparing  {background:#fff3cd;color:#856404;}
.s-ready      {background:#cce5ff;color:#004085;}
.s-delivered  {background:#d4edda;color:#155724;}
.s-paid       {background:#d4edda;color:#155724;}
.s-completed  {background:#d4edda;color:#155724;}
.s-available  {background:#d4edda;color:#155724;}
.s-occupied   {background:#cce5ff;color:#004085;}
.s-maintenance{background:#fff3cd;color:#856404;}

/* Action buttons */
.act-btn{padding:4px 11px;border-radius:16px;font-size:.7rem;font-weight:600;
         border:none;cursor:pointer;text-decoration:none;display:inline-block;transition:all .2s;}
.act-confirm{background:#cce5ff;color:#004085;}
.act-confirm:hover{background:#004085;color:#fff;}
.act-cancel{background:#f8d7da;color:#721c24;}
.act-cancel:hover{background:#721c24;color:#fff;}
.act-checkin{background:#fff3cd;color:#856404;}
.act-checkin:hover{background:#856404;color:#fff;}
.act-checkout{background:#d4edda;color:#155724;}
.act-checkout:hover{background:#155724;color:#fff;}
.act-edit{background:#e2e3e5;color:#383d41;}
.act-edit:hover{background:#383d41;color:#fff;}
.act-del{background:#f8d7da;color:#721c24;}
.act-del:hover{background:#721c24;color:#fff;}
.act-paid{background:#d4edda;color:#155724;}
.act-paid:hover{background:#155724;color:#fff;}

/* Forms */
.form-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 4px 18px rgba(0,0,0,.07);margin-bottom:18px;}
.form-card h5{color:var(--navy);margin-bottom:16px;font-size:1.1rem;border-bottom:2px solid rgba(201,168,76,.2);padding-bottom:10px;}
.form-label{font-size:.82rem;font-weight:600;color:#5a5a7a;text-transform:uppercase;letter-spacing:.5px;}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;font-family:'Jost',sans-serif;font-size:.88rem;}
.form-control:focus,.form-select:focus{border-color:#C9A84C;box-shadow:0 0 0 3px rgba(201,168,76,.12);}
.btn-gold{background:linear-gradient(135deg,#C9A84C,#a8872e);color:#fff;border:none;border-radius:10px;padding:9px 22px;font-weight:600;font-size:.88rem;cursor:pointer;transition:all .2s;}
.btn-gold:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(201,168,76,.35);color:#fff;}
.btn-navy{background:var(--navy);color:#C9A84C;border:none;border-radius:10px;padding:9px 22px;font-weight:600;font-size:.88rem;cursor:pointer;}

/* Alert */
.sa-alert{border-radius:10px;padding:12px 18px;margin-bottom:16px;font-size:.88rem;display:flex;align-items:center;gap:10px;}

/* Page filter bar */
.filter-bar{background:#fff;border-radius:12px;padding:14px 18px;margin-bottom:16px;
            display:flex;gap:12px;align-items:center;flex-wrap:wrap;box-shadow:0 2px 12px rgba(0,0,0,.05);}
.filter-bar select,.filter-bar input{border:2px solid #ede8dc;border-radius:8px;
    padding:7px 12px;font-size:.84rem;font-family:'Jost',sans-serif;outline:none;}
.filter-bar select:focus,.filter-bar input:focus{border-color:#C9A84C;}

/* Search input */
.search-wrap{position:relative;}
.search-wrap input{padding-left:34px;}
.search-wrap i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#bbb;}

/* Modal override */
.modal-content{border-radius:16px;}
.modal-header{background:var(--navy);color:#C9A84C;border-radius:16px 16px 0 0;}
.modal-header .btn-close{filter:invert(1);}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sb">
  <div class="sb-logo">
    <h3><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></h3>
    <span>Admin Control Panel</span>
  </div>
  <div class="sb-sec">Main</div>
  <?= sbLink('dashboard.php','fas fa-tachometer-alt','Dashboard') ?>
  <div class="sb-sec">Bookings</div>
  <?= sbLink('room_bookings.php','fas fa-bed','Room Bookings',$pb2) ?>
  <?= sbLink('food_orders.php','fas fa-utensils','Food Orders',$pf2) ?>
  <?= sbLink('event_bookings.php','fas fa-glass-cheers','Events',$pe2) ?>
  <div class="sb-sec">Manage</div>
  <?= sbLink('rooms.php','fas fa-door-open','Rooms & Types') ?>
  <?= sbLink('menu.php','fas fa-hamburger','Food Menu') ?>
  <?= sbLink('venues.php','fas fa-building','Venues') ?>
  <?= sbLink('facilities.php','fas fa-concierge-bell','Facilities') ?>
  <?= sbLink('users.php','fas fa-users','Users') ?>
  <?= sbLink('bills.php','fas fa-file-invoice','All Bills') ?>
  <div class="sb-sec">Account</div>
  <a href="logout.php" class="sb-link"><i class="fas fa-sign-out-alt"></i>Logout</a>
  <a href="../index.php" class="sb-link" target="_blank"><i class="fas fa-external-link-alt"></i>View Website</a>
</div>

<div class="main">
  <!-- Topbar -->
  <div class="topbar">
    <h2><i class="fas fa-<?= strtolower(preg_replace('/[^a-z]/i','',str_replace([' ','&'],'-',$pageTitle))) ?> me-2" style="color:#C9A84C;font-size:1.2rem;"></i><?= htmlspecialchars($pageTitle) ?></h2>
    <div style="display:flex;gap:10px;align-items:center;">
      <span class="date-chip"><i class="fas fa-calendar me-1"></i><?= date('D, d M Y') ?></span>
      <span class="admin-chip"><i class="fas fa-user-shield me-1"></i><?= htmlspecialchars(getAdminName()) ?></span>
    </div>
  </div>
  <?= $alert ?>
