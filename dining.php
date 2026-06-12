<?php
// ============================================================
// dining.php — Restaurant Menu with cart & order system
// URL: http://localhost/hotel/dining.php
// ============================================================
require_once 'config.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// ── AJAX Cart Handlers ───────────────────────────────────────
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add_to_cart') {
        if (!isLoggedIn()) {
            echo json_encode(['success'=>false,'login_required'=>true]);
            exit;
        }
        $mid = intval($_POST['menu_id']);
        $qty = max(1, intval($_POST['quantity'] ?? 1));
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM restaurant_menu WHERE menu_id=$mid AND is_available=1"));
        if ($row) {
            if (isset($_SESSION['cart'][$mid])) {
                $_SESSION['cart'][$mid]['quantity'] += $qty;
            } else {
                $_SESSION['cart'][$mid] = [
                    'menu_id'   => (int)$row['menu_id'],
                    'item_name' => $row['item_name'],
                    'price'     => (float)$row['price'],
                    'quantity'  => $qty,
                    'is_vegetarian' => (int)$row['is_vegetarian'],
                    'image_url' => $row['image_url'],
                ];
            }
            echo json_encode(['success'=>true,'cart_count'=>getCartCount(),'cart_total'=>getCartTotal()]);
        } else {
            echo json_encode(['success'=>false,'message'=>'Item not found']);
        }
        exit;
    }
    if ($action === 'update_cart') {
        $mid = intval($_POST['menu_id']);
        $qty = intval($_POST['quantity']);
        if ($qty > 0 && isset($_SESSION['cart'][$mid]))
            $_SESSION['cart'][$mid]['quantity'] = $qty;
        else unset($_SESSION['cart'][$mid]);
        echo json_encode(['success'=>true,'cart_count'=>getCartCount(),'cart_total'=>getCartTotal()]);
        exit;
    }
    if ($action === 'remove_from_cart') {
        unset($_SESSION['cart'][intval($_POST['menu_id'])]);
        echo json_encode(['success'=>true,'cart_count'=>getCartCount(),'cart_total'=>getCartTotal()]);
        exit;
    }
    if ($action === 'get_cart') {
        echo json_encode(['success'=>true,'cart'=>$_SESSION['cart'],'total'=>getCartTotal(),'count'=>getCartCount()]);
        exit;
    }
    exit;
}

// ── Load Menu from DB ────────────────────────────────────────
$active_cat = intval($_GET['cat'] ?? 0);
$search     = sanitize($_GET['search'] ?? '');

$cats_res = mysqli_query($conn,
    "SELECT fc.*, COUNT(rm.menu_id) cnt
     FROM food_categories fc
     LEFT JOIN restaurant_menu rm ON fc.category_id=rm.category_id AND rm.is_available=1
     GROUP BY fc.category_id ORDER BY fc.display_order");
$cats = [];
while ($c = mysqli_fetch_assoc($cats_res)) $cats[] = $c;

$mwhere = "rm.is_available = 1";
if ($active_cat) $mwhere .= " AND rm.category_id = $active_cat";
if ($search)     $mwhere .= " AND (rm.item_name LIKE '%$search%' OR rm.description LIKE '%$search%')";

$menu_res = mysqli_query($conn,
    "SELECT rm.*, fc.category_name, fc.icon
     FROM restaurant_menu rm
     LEFT JOIN food_categories fc ON rm.category_id = fc.category_id
     WHERE $mwhere
     ORDER BY fc.display_order, rm.is_bestseller DESC, rm.item_name");
$all_items = [];
while ($m = mysqli_fetch_assoc($menu_res)) $all_items[] = $m;

// Group by category
$grouped = [];
foreach ($all_items as $item) {
    $key = ($item['icon'] ?? '🍽️') . '||' . ($item['category_name'] ?? 'Other');
    $grouped[$key][] = $item;
}

// ── Static menu items (always shown even if DB empty) ────────
// These match the prompt requirements exactly
$static_menu = [
    ['cat'=>'🍽️ Starters','icon'=>'🍽️','items'=>[
        ['id'=>'s1','name'=>'Paneer Tikka',      'price'=>220,'veg'=>true, 'img'=>'https://images.unsplash.com/photo-1567188040759-fb8a883dc6d8?w=400','desc'=>'Marinated cottage cheese grilled to perfection in tandoor'],
        ['id'=>'s2','name'=>'Veg Spring Rolls',  'price'=>180,'veg'=>true, 'img'=>'https://images.unsplash.com/photo-1625938144755-652e08e359b7?w=400','desc'=>'Crispy rolls filled with stir-fried vegetables and glass noodles'],
        ['id'=>'s3','name'=>'Chicken Tikka',     'price'=>260,'veg'=>false,'img'=>'https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?w=400','desc'=>'Tender chicken marinated in spiced yogurt, charcoal grilled'],
    ]],
    ['cat'=>'🍛 Main Course','icon'=>'🍛','items'=>[
        ['id'=>'m1','name'=>'Butter Paneer',  'price'=>320,'veg'=>true, 'img'=>'https://images.unsplash.com/photo-1565557623262-b51c2513a641?w=400','desc'=>'Soft paneer in a rich, velvety tomato butter sauce'],
        ['id'=>'m2','name'=>'Veg Biryani',    'price'=>280,'veg'=>true, 'img'=>'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?w=400','desc'=>'Fragrant basmati rice layered with seasonal vegetables and spices'],
        ['id'=>'m3','name'=>'Chicken Curry',  'price'=>350,'veg'=>false,'img'=>'https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?w=400','desc'=>'Classic home-style chicken curry with aromatic spices'],
    ]],
    ['cat'=>'🍰 Desserts','icon'=>'🍰','items'=>[
        ['id'=>'d1','name'=>'Gulab Jamun','price'=>120,'veg'=>true,'img'=>'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=400','desc'=>'Soft milk solid dumplings soaked in rose-flavored sugar syrup'],
        ['id'=>'d2','name'=>'Ice Cream',  'price'=>150,'veg'=>true,'img'=>'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=400','desc'=>'Premium ice cream — choose from vanilla, chocolate or strawberry'],
    ]],
    ['cat'=>'🥤 Beverages','icon'=>'🥤','items'=>[
        ['id'=>'b1','name'=>'Coffee',          'price'=> 90,'veg'=>true,'img'=>'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=400','desc'=>'Freshly brewed hot or cold coffee, your choice'],
        ['id'=>'b2','name'=>'Fresh Lime Soda', 'price'=> 80,'veg'=>true,'img'=>'https://images.unsplash.com/photo-1536935338788-846bb9981813?w=400','desc'=>'Freshly squeezed lime with soda water, sweet or salted'],
        ['id'=>'b3','name'=>'Cold Drink',      'price'=> 60,'veg'=>true,'img'=>'https://images.unsplash.com/photo-1554866585-cd94860890b7?w=400','desc'=>'Your choice of chilled soft drink'],
    ]],
];

$use_static = empty($all_items); // Use static if DB menu is empty
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dining — <?= SITE_NAME ?></title>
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
.navbar{background:rgba(13,27,42,.97)!important;backdrop-filter:blur(14px);padding:15px 0;}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.75rem;font-weight:700;color:#C9A84C!important;}
.nav-link{color:rgba(255,255,255,.82)!important;font-size:.82rem;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;margin:0 8px;transition:color .3s;}
.nav-link:hover,.nav-link.active{color:#C9A84C!important;}
.btn-gold{background:#C9A84C;color:#fff!important;padding:9px 20px;border-radius:25px;font-weight:600;font-size:.82rem;transition:all .3s;display:inline-block;}
.btn-gold:hover{background:#A8872E;}
.btn-outline-gold{border:2px solid #C9A84C;color:#C9A84C!important;background:transparent;padding:8px 20px;border-radius:25px;font-weight:600;font-size:.82rem;display:inline-block;transition:all .3s;}
.btn-outline-gold:hover{background:#C9A84C;color:#fff!important;}
.cart-wrap{position:relative;display:inline-flex;align-items:center;}
.cart-bubble{position:absolute;top:-8px;right:-8px;background:#e74c3c;color:#fff;
             border-radius:50%;width:20px;height:20px;font-size:.68rem;font-weight:700;
             display:flex;align-items:center;justify-content:center;}

/* Hero */
.hero{height:56vh;min-height:320px;display:flex;align-items:center;justify-content:center;
      background:linear-gradient(rgba(7,14,22,.62),rgba(7,14,22,.62)),
      url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1920') center/cover fixed;
      color:#fff;text-align:center;margin-top:70px;}
.hero h1{font-size:clamp(2.5rem,5vw,4.5rem);}
.section-lbl{font-size:.7rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:#C9A84C;}
.gold-bar{width:60px;height:3px;background:linear-gradient(90deg,#C9A84C,#A8872E);margin:14px auto;}

/* Category tabs */
.cat-strip{background:#fff;border-bottom:2px solid #f0ebe0;position:sticky;top:70px;z-index:100;}
.cat-scroll{display:flex;gap:4px;overflow-x:auto;padding:12px 16px;scrollbar-width:none;}
.cat-scroll::-webkit-scrollbar{display:none;}
.cat-btn{white-space:nowrap;padding:9px 20px;border-radius:25px;border:2px solid #e8e4da;
         background:transparent;font-family:'Jost',sans-serif;font-size:.8rem;font-weight:600;
         color:var(--muted);cursor:pointer;transition:all .25s;flex-shrink:0;}
.cat-btn:hover{border-color:#C9A84C;color:#C9A84C;}
.cat-btn.on{background:#C9A84C;border-color:#C9A84C;color:#fff;}

/* Search */
.search-wrap{position:relative;min-width:220px;}
.search-wrap input{border:2px solid #e8e4da;border-radius:30px;padding:10px 42px 10px 18px;
                   width:100%;font-family:'Jost',sans-serif;font-size:.88rem;outline:none;}
.search-wrap input:focus{border-color:#C9A84C;}
.search-wrap button{position:absolute;right:6px;top:50%;transform:translateY(-50%);
                    background:#C9A84C;border:none;border-radius:50%;width:32px;height:32px;color:#fff;cursor:pointer;}

/* Login notice */
.login-notice{background:linear-gradient(90deg,#fff8e6,#fffde9);border:2px solid #C9A84C;
              border-radius:14px;padding:16px 22px;margin-bottom:28px;
              display:flex;align-items:center;gap:14px;font-size:.88rem;}

/* Category heading */
.cat-head{background:linear-gradient(135deg,#0D1B2A,#1E3A5C);color:#fff;
          padding:16px 22px;border-radius:12px;margin-bottom:20px;
          display:flex;align-items:center;gap:14px;}
.cat-head h3{color:#C9A84C;font-size:1.7rem;margin:0;flex:1;}

/* Menu Card */
.menu-card{background:#fff;border-radius:16px;overflow:hidden;
           box-shadow:0 4px 18px rgba(0,0,0,.07);transition:all .3s;
           height:100%;display:flex;flex-direction:column;}
.menu-card:hover{transform:translateY(-6px);box-shadow:0 14px 36px rgba(0,0,0,.13);}
.food-img-wrap{position:relative;overflow:hidden;height:190px;}
.food-img{width:100%;height:190px;object-fit:cover;transition:transform .4s;display:block;}
.menu-card:hover .food-img{transform:scale(1.07);}
.img-ph{width:100%;height:190px;background:linear-gradient(135deg,#f4f1ea,#ede8dc);
        display:flex;align-items:center;justify-content:center;font-size:3.5rem;}
.bs-badge{position:absolute;top:10px;left:10px;background:#C9A84C;color:#fff;
          font-size:.67rem;font-weight:700;padding:3px 10px;border-radius:20px;}
.veg-dot{position:absolute;top:10px;right:10px;width:24px;height:24px;border-radius:4px;
         border:2px solid;display:flex;align-items:center;justify-content:center;background:#fff;}
.veg-dot.v{border-color:#27ae60;}
.veg-dot.nv{border-color:#c0392b;}
.dot{width:10px;height:10px;border-radius:50%;}
.dot.v{background:#27ae60;}
.dot.nv{background:#c0392b;}

.card-body{padding:16px;flex:1;display:flex;flex-direction:column;}
.iname{font-size:1.05rem;font-weight:700;margin-bottom:5px;color:#0D1B2A;line-height:1.2;}
.idesc{font-size:.78rem;color:var(--muted);line-height:1.55;margin-bottom:12px;flex:1;}
.card-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto;}
.iprice{font-family:'Cormorant Garamond',serif;font-size:1.55rem;font-weight:700;color:#C9A84C;}
.qty-ctrl{display:flex;align-items:center;gap:5px;}
.qty-ctrl button{width:28px;height:28px;border-radius:50%;border:2px solid #e8e4da;
                 background:transparent;font-size:.88rem;cursor:pointer;transition:all .2s;
                 display:flex;align-items:center;justify-content:center;}
.qty-ctrl button:hover{border-color:#C9A84C;color:#C9A84C;}
.qty-ctrl span{font-weight:700;min-width:22px;text-align:center;font-size:.9rem;}
.btn-add{background:#C9A84C;color:#fff;border:none;padding:8px 18px;border-radius:22px;
         font-size:.8rem;font-weight:700;cursor:pointer;transition:all .25s;
         display:flex;align-items:center;gap:5px;white-space:nowrap;}
.btn-add:hover{background:#A8872E;}
.btn-add.added{background:#27ae60;}
.btn-login-req{background:#0D1B2A;color:#C9A84C;border:none;padding:8px 14px;
               border-radius:22px;font-size:.78rem;font-weight:700;cursor:pointer;
               white-space:nowrap;display:flex;align-items:center;gap:5px;text-decoration:none;}

/* Cart Sidebar */
.cart-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1040;}
.cart-overlay.show{display:block;}
.cart-panel{position:fixed;top:0;right:-430px;width:430px;height:100%;background:#fff;
            z-index:1050;display:flex;flex-direction:column;
            transition:right .35s cubic-bezier(.4,0,.2,1);box-shadow:-8px 0 30px rgba(0,0,0,.18);}
.cart-panel.open{right:0;}
.cart-head{background:#0D1B2A;color:#fff;padding:20px 24px;
           display:flex;align-items:center;justify-content:space-between;flex-shrink:0;}
.cart-head h4{font-size:1.4rem;color:#C9A84C;margin:0;}
.close-btn{background:none;border:none;color:#fff;font-size:1.4rem;cursor:pointer;line-height:1;}
.cart-body{flex:1;overflow-y:auto;padding:12px 16px;}
.ci{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid #f0ebe0;align-items:flex-start;}
.ci-img{width:60px;height:60px;border-radius:10px;object-fit:cover;flex-shrink:0;
        background:#f4f1ea;display:flex;align-items:center;justify-content:center;font-size:1.5rem;}
.ci-info{flex:1;}
.ci-name{font-weight:600;font-size:.88rem;margin-bottom:3px;}
.ci-price{color:#C9A84C;font-weight:700;font-size:.88rem;}
.ci-qty{display:flex;align-items:center;gap:8px;margin-top:8px;}
.ci-qty button{width:26px;height:26px;border-radius:50%;border:2px solid #e8e4da;
               background:transparent;cursor:pointer;font-size:.82rem;
               display:flex;align-items:center;justify-content:center;}
.ci-qty button:hover{border-color:#C9A84C;}
.ci-qty span{font-weight:700;min-width:20px;text-align:center;font-size:.85rem;}
.ci-rm{background:none;border:none;color:#ccc;cursor:pointer;font-size:.75rem;margin-left:auto;align-self:flex-start;padding:4px;}
.ci-rm:hover{color:#e74c3c;}
.ci-total{font-weight:700;color:#0D1B2A;font-size:.88rem;align-self:center;white-space:nowrap;}
.cart-foot{padding:18px 20px;border-top:2px solid #f0ebe0;background:#fff;flex-shrink:0;}
.ct-row{display:flex;justify-content:space-between;padding:6px 0;font-size:.88rem;}
.ct-grand{font-size:1.05rem;font-weight:700;border-top:2px solid #C9A84C;margin-top:8px;padding-top:10px;}
.ct-grand span:last-child{color:#C9A84C;font-family:'Cormorant Garamond',serif;font-size:1.6rem;}
.btn-checkout{background:#C9A84C;color:#fff;border:none;padding:14px;border-radius:12px;
              font-size:.95rem;font-weight:700;width:100%;cursor:pointer;transition:all .3s;margin-top:12px;text-decoration:none;display:block;text-align:center;}
.btn-checkout:hover{background:#A8872E;color:#fff;}
.empty-cart{text-align:center;padding:50px 20px;color:var(--muted);}
.empty-cart i{font-size:3rem;color:#e0d8c8;margin-bottom:14px;display:block;}

/* Toast */
.toast-wrap{position:fixed;bottom:22px;right:22px;z-index:9999;display:flex;flex-direction:column;gap:8px;pointer-events:none;}
.t-item{background:#0D1B2A;color:#fff;padding:11px 18px;border-radius:10px;font-size:.85rem;font-weight:500;border-left:4px solid #C9A84C;box-shadow:0 4px 18px rgba(0,0,0,.22);animation:tIn .3s ease;display:flex;align-items:center;gap:9px;}
.t-item i{color:#C9A84C;}
@keyframes tIn{from{transform:translateX(120%);opacity:0}to{transform:translateX(0);opacity:1}}
footer{background:#070E16;color:#fff;padding:28px 0;margin-top:50px;}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?= SITE_NAME ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
      style="border-color:rgba(255,255,255,.3);"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto">
        <li><a class="nav-link"        href="index.php">Home</a></li>
        <li><a class="nav-link"        href="rooms.php">Rooms</a></li>
        <li><a class="nav-link active" href="dining.php">Dining</a></li>
        <li><a class="nav-link"        href="events.php">Events</a></li>
      </ul>
      <ul class="navbar-nav align-items-center gap-2">
        <?php if (isLoggedIn() || isAdmin()): ?>
        <?php if (isLoggedIn()): ?>
        <li>
          <button class="btn-gold cart-wrap" id="cartBtn" style="border:none;cursor:pointer;">
            <i class="fas fa-shopping-cart me-1"></i>Cart
            <span class="cart-bubble" id="cartCount"><?= getCartCount() ?></span>
          </button>
        </li>
        <?php endif; ?>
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
        <li><a class="btn-gold ms-1"    href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div>
    <div class="section-lbl mb-3">&#9670; &nbsp; Fine Dining &nbsp; &#9670;</div>
    <h1>A Culinary Journey</h1>
    <div class="gold-bar"></div>
    <p style="font-size:1.05rem;color:rgba(255,255,255,.75);">
      Multi-cuisine restaurant — Starters · Main Course · Desserts · Beverages
    </p>
    <?php if (!isLoggedIn()): ?>
    <a href="login.php" class="btn-gold d-inline-block mt-4" style="padding:12px 30px;font-size:.9rem;border-radius:30px;">
      <i class="fas fa-sign-in-alt me-2"></i>Login to Order
    </a>
    <?php endif; ?>
  </div>
</section>

<!-- CATEGORY STRIP + SEARCH (only for DB menu) -->
<?php if (!$use_static && !empty($cats)): ?>
<div class="cat-strip">
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:10px 0;">
      <div class="cat-scroll" style="flex:1;padding:0;">
        <button class="cat-btn <?= !$active_cat ? 'on' : '' ?>" onclick="goCat(0)">&#127860; All</button>
        <?php foreach ($cats as $c): ?>
        <?php if ($c['cnt'] > 0): ?>
        <button class="cat-btn <?= $c['category_id'] == $active_cat ? 'on' : '' ?>"
                onclick="goCat(<?= $c['category_id'] ?>)">
          <?= $c['icon'] ?> <?= htmlspecialchars($c['category_name']) ?>
          <span style="opacity:.55;font-size:.72rem;">(<?= $c['cnt'] ?>)</span>
        </button>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <form method="GET" class="search-wrap" style="min-width:220px;">
        <?php if ($active_cat): ?><input type="hidden" name="cat" value="<?= $active_cat ?>"><?php endif; ?>
        <input type="text" name="search" placeholder="Search dishes…" value="<?= htmlspecialchars($search) ?>">
        <button type="submit"><i class="fas fa-search" style="font-size:.75rem;"></i></button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- MENU CONTENT -->
<div class="container py-4" style="margin-top:<?= $use_static ? '0' : '0' ?>;">

  <?php if (!isLoggedIn()): ?>
  <div class="login-notice">
    <i class="fas fa-info-circle fa-lg" style="color:#C9A84C;flex-shrink:0;"></i>
    <div>
      <strong>Login required to place food orders.</strong> Browse our menu freely.
      <a href="login.php" style="color:#0D1B2A;font-weight:700;">Sign in</a> or
      <a href="register.php" style="color:#0D1B2A;font-weight:700;">register</a> to order.
    </div>
  </div>
  <?php endif; ?>

  <?php
  // ── Render: either static menu or DB menu ───────────────────
  if ($use_static):
    foreach ($static_menu as $section):
  ?>
  <div class="mb-5">
    <div class="cat-head">
      <span style="font-size:2rem;"><?= $section['icon'] ?></span>
      <h3><?= $section['cat'] ?></h3>
      <span style="font-size:.78rem;color:rgba(255,255,255,.55);">
        <?= count($section['items']) ?> items
      </span>
    </div>
    <div class="row g-3">
    <?php foreach ($section['items'] as $item): ?>
    <div class="col-sm-6 col-md-4 col-lg-3">
      <div class="menu-card">
        <div class="food-img-wrap">
          <img src="<?= $item['img'] ?>" class="food-img" alt="<?= htmlspecialchars($item['name']) ?>"
               loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
          <div class="img-ph" style="display:none;">🍽️</div>
          <span class="veg-dot <?= $item['veg'] ? 'v' : 'nv' ?>">
            <span class="dot <?= $item['veg'] ? 'v' : 'nv' ?>"></span>
          </span>
        </div>
        <div class="card-body">
          <div class="iname"><?= htmlspecialchars($item['name']) ?></div>
          <div class="idesc"><?= htmlspecialchars($item['desc']) ?></div>
          <div class="card-foot">
            <span class="iprice">&#8377;<?= number_format($item['price'], 0) ?></span>
            <?php if (isLoggedIn()): ?>
            <div style="display:flex;align-items:center;gap:6px;">
              <div class="qty-ctrl">
                <button onclick="decS('<?= $item['id'] ?>')">&#8722;</button>
                <span id="sq-<?= $item['id'] ?>">1</span>
                <button onclick="incS('<?= $item['id'] ?>')">&#43;</button>
              </div>
              <button class="btn-add" onclick="showLoginNotice()">
                <i class="fas fa-plus"></i>Order
              </button>
            </div>
            <?php else: ?>
            <a href="login.php" class="btn-login-req"><i class="fas fa-lock"></i>Login to Order</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
  <?php
    endforeach;
  else:
    // DB menu
    if (empty($all_items)): ?>
    <div style="text-align:center;padding:80px 20px;">
      <i class="fas fa-search fa-3x" style="color:#e0d8c8;margin-bottom:18px;"></i>
      <h4>No items found</h4>
      <a href="dining.php" class="btn-gold d-inline-block mt-3" style="border-radius:25px;padding:10px 24px;">Clear</a>
    </div>
    <?php else:
      foreach ($grouped as $cat_key => $items):
        [$icon, $cname] = explode('||', $cat_key, 2);
    ?>
    <div class="mb-5">
      <div class="cat-head">
        <span style="font-size:2rem;"><?= $icon ?></span>
        <h3><?= htmlspecialchars($cname) ?></h3>
        <span style="font-size:.78rem;color:rgba(255,255,255,.55);"><?= count($items) ?> items</span>
      </div>
      <div class="row g-3">
      <?php foreach ($items as $item): ?>
      <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="menu-card">
          <div class="food-img-wrap">
            <?php $img_src = $item['image_url'] ?? ''; ?>
            <?php if ($img_src): ?>
            <img src="<?= htmlspecialchars($img_src) ?>" class="food-img"
                 alt="<?= htmlspecialchars($item['item_name']) ?>" loading="lazy"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <div class="img-ph" style="display:none;">🍽️</div>
            <?php else: ?>
            <div class="img-ph">🍽️</div>
            <?php endif; ?>
            <?php if ($item['is_bestseller']): ?><span class="bs-badge"><i class="fas fa-fire me-1"></i>Best</span><?php endif; ?>
            <span class="veg-dot <?= $item['is_vegetarian'] ? 'v' : 'nv' ?>">
              <span class="dot <?= $item['is_vegetarian'] ? 'v' : 'nv' ?>"></span>
            </span>
          </div>
          <div class="card-body">
            <div class="iname"><?= htmlspecialchars($item['item_name']) ?></div>
            <div class="idesc"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 72)) ?></div>
            <div class="card-foot">
              <span class="iprice">&#8377;<?= number_format($item['price'], 0) ?></span>
              <?php if (isLoggedIn()): ?>
              <div style="display:flex;align-items:center;gap:6px;">
                <div class="qty-ctrl" id="qc-<?= $item['menu_id'] ?>">
                  <button onclick="decQ(<?= $item['menu_id'] ?>)">&#8722;</button>
                  <span id="qty-<?= $item['menu_id'] ?>">1</span>
                  <button onclick="incQ(<?= $item['menu_id'] ?>)">&#43;</button>
                </div>
                <button class="btn-add" id="btn-<?= $item['menu_id'] ?>"
                        onclick="addToCart(<?= $item['menu_id'] ?>)">
                  <i class="fas fa-plus"></i>Add
                </button>
              </div>
              <?php else: ?>
              <a href="login.php" class="btn-login-req"><i class="fas fa-lock"></i>Login</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach;
    endif;
  endif; ?>
</div>

<!-- CART SIDEBAR (only for DB menu when logged in) -->
<?php if (!$use_static && isLoggedIn()): ?>
<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>
<div class="cart-panel" id="cartPanel">
  <div class="cart-head">
    <h4><i class="fas fa-shopping-cart me-2"></i>Your Order</h4>
    <button class="close-btn" onclick="closeCart()"><i class="fas fa-times"></i></button>
  </div>
  <div class="cart-body" id="cartBody">
    <div class="empty-cart" id="emptyCart">
      <i class="fas fa-shopping-cart"></i>
      <p>Your cart is empty</p>
    </div>
  </div>
  <div class="cart-foot" id="cartFoot" style="display:none;">
    <div class="ct-row"><span>Subtotal</span><span id="ctSub">&#8377;0</span></div>
    <div class="ct-row"><span>GST (5%)</span><span id="ctGst">&#8377;0</span></div>
    <div class="ct-row ct-grand"><span>Total</span><span id="ctTotal">&#8377;0</span></div>
    <a href="foodcheckout.php" class="btn-checkout">
      <i class="fas fa-file-invoice me-2"></i>Food Bill
    </a>
  </div>
</div>
<?php endif; ?>

<div class="toast-wrap" id="toastWrap"></div>

<footer>
  <div class="container text-center">
    <p style="color:rgba(255,255,255,.4);font-size:.85rem;">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Static menu qty (no DB)
const sqty = {};
function incS(id) { sqty[id]=(sqty[id]||1)+1; document.getElementById('sq-'+id).textContent=sqty[id]; }
function decS(id) { sqty[id]=Math.max(1,(sqty[id]||1)-1); document.getElementById('sq-'+id).textContent=sqty[id]; }
function showLoginNotice() {
    showToast('Please login to place your order');
    setTimeout(()=>window.location='login.php', 1000);
}

// DB menu qty
const qtys = {};
function incQ(mid) { qtys[mid]=(qtys[mid]||1)+1; document.getElementById('qty-'+mid).textContent=qtys[mid]; }
function decQ(mid) { qtys[mid]=Math.max(1,(qtys[mid]||1)-1); document.getElementById('qty-'+mid).textContent=qtys[mid]; }

// Cart open/close
document.getElementById('cartBtn')?.addEventListener('click', openCart);
function openCart()  { document.getElementById('cartPanel').classList.add('open'); document.getElementById('cartOverlay').classList.add('show'); document.body.style.overflow='hidden'; loadCart(); }
function closeCart() { document.getElementById('cartPanel').classList.remove('open'); document.getElementById('cartOverlay').classList.remove('show'); document.body.style.overflow=''; }

// Category filter
function goCat(id) { let u=new URL(window.location); id?u.searchParams.set('cat',id):u.searchParams.delete('cat'); u.searchParams.delete('search'); window.location=u.toString(); }

// Add to cart (DB menu only)
function addToCart(mid) {
    const qty = qtys[mid] || 1;
    fetch('dining.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`action=add_to_cart&menu_id=${mid}&quantity=${qty}` })
    .then(r=>r.json()).then(d => {
        if (d.login_required) { window.location='login.php'; return; }
        if (d.success) {
            document.getElementById('cartCount').textContent = d.cart_count;
            const btn = document.getElementById('btn-'+mid);
            if (btn) { btn.classList.add('added'); btn.innerHTML='<i class="fas fa-check"></i>Added!'; setTimeout(()=>{ btn.classList.remove('added'); btn.innerHTML='<i class="fas fa-plus"></i>Add'; }, 1600); }
            showToast('Added to cart!');
            loadCart();
        }
    });
}
function updateCart(mid, qty) {
    fetch('dining.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`action=update_cart&menu_id=${mid}&quantity=${qty}` })
    .then(r=>r.json()).then(d=>{ if(d.success){ document.getElementById('cartCount').textContent=d.cart_count; loadCart(); }});
}
function removeFromCart(mid) {
    fetch('dining.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`action=remove_from_cart&menu_id=${mid}` })
    .then(r=>r.json()).then(d=>{ if(d.success){ document.getElementById('cartCount').textContent=d.cart_count; loadCart(); }});
}
function loadCart() {
    fetch('dining.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'action=get_cart' })
    .then(r=>r.json()).then(d => {
        if (!d.success) return;
        const body=document.getElementById('cartBody'), foot=document.getElementById('cartFoot'), empty=document.getElementById('emptyCart');
        if (!body) return;
        if (!d.cart || !Object.keys(d.cart).length) { body.innerHTML=''; body.appendChild(empty); empty.style.display='block'; foot.style.display='none'; return; }
        empty.style.display='none'; foot.style.display='block';
        let html='', sub=0;
        for (const [mid, item] of Object.entries(d.cart)) {
            const line=item.price*item.quantity; sub+=line;
            const img=item.image_url?`<img src="${item.image_url}" class="ci-img" onerror="this.style.display='none'" style="object-fit:cover;border-radius:10px;">`:`<div class="ci-img">🍽️</div>`;
            html+=`<div class="ci">${img}<div class="ci-info"><div class="ci-name">${item.item_name}</div><div class="ci-price">&#8377;${item.price.toFixed(0)}</div><div class="ci-qty"><button onclick="updateCart(${mid},${item.quantity-1})">&#8722;</button><span>${item.quantity}</span><button onclick="updateCart(${mid},${item.quantity+1})">&#43;</button></div></div><div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;"><button class="ci-rm" onclick="removeFromCart(${mid})"><i class="fas fa-trash"></i></button><div class="ci-total">&#8377;${line.toFixed(0)}</div></div></div>`;
        }
        body.innerHTML=html;
        const gst=sub*0.05;
        document.getElementById('ctSub').textContent='&#8377;'+sub.toFixed(2);
        document.getElementById('ctGst').textContent='&#8377;'+gst.toFixed(2);
        document.getElementById('ctTotal').textContent='&#8377;'+(sub+gst).toFixed(2);
    });
}
function showToast(msg) {
    const wrap=document.getElementById('toastWrap'); const el=document.createElement('div');
    el.className='t-item'; el.innerHTML=`<i class="fas fa-check-circle"></i>${msg}`;
    wrap.appendChild(el); setTimeout(()=>el.remove(),3000);
}
<?php if (isLoggedIn() && !$use_static): ?>loadCart();<?php endif; ?>
</script>
</body></html>