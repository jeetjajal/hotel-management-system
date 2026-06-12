<?php
require_once 'config.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$room_types = mysqli_query($conn, "SELECT rt.*,(SELECT COUNT(*) FROM rooms WHERE room_type_id=rt.room_type_id AND status='available') avail FROM room_types rt ORDER BY rt.base_price");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Royal Palace Hotel — Welcome to Luxury</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#C9A84C;--dark-gold:#A8872E;--navy:#0D1B2A;--navy2:#162032;--cream:#FAF8F3;--light:#F4F1EA;--muted:#7a7a7a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;color:#2C2C2C;background:#fff;}
h1,h2,h3,h4,h5{font-family:'Cormorant Garamond',serif;}

/* ── Navbar ── */
#mainNav{background:rgba(13,27,42,0.96);backdrop-filter:blur(14px);padding:16px 0;position:fixed;top:0;width:100%;z-index:999;transition:all .3s;}
#mainNav.scrolled{padding:10px 0;box-shadow:0 4px 20px rgba(0,0,0,.35);}
.navbar-brand{font-family:'Cormorant Garamond',serif;font-size:1.75rem;font-weight:700;color:var(--gold)!important;text-decoration:none;letter-spacing:.5px;}
.nav-link{color:rgba(255,255,255,.82)!important;font-size:.82rem;font-weight:500;letter-spacing:1.2px;text-transform:uppercase;margin:0 8px;padding:6px 4px!important;transition:color .3s;}
.nav-link:hover,.nav-link.active{color:var(--gold)!important;}
.btn-gold{background:var(--gold);color:#fff!important;padding:9px 22px;border-radius:25px;font-weight:600;font-size:.82rem;text-decoration:none;transition:all .3s;display:inline-block;}
.btn-gold:hover{background:var(--dark-gold);transform:translateY(-2px);}
.btn-outline-gold{border:2px solid var(--gold);color:var(--gold)!important;background:transparent;padding:8px 22px;border-radius:25px;font-weight:600;font-size:.82rem;text-decoration:none;transition:all .3s;display:inline-block;}
.btn-outline-gold:hover{background:var(--gold);color:#fff!important;}

/* ── Hero ── */
.hero{height:100vh;display:flex;align-items:center;justify-content:center;text-align:center;
  background:linear-gradient(rgba(7,14,22,.52),rgba(7,14,22,.52)),url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=1920') center/cover fixed;
  color:#fff;position:relative;}
.hero h1{font-size:clamp(3rem,7vw,6rem);font-weight:700;line-height:1.05;text-shadow:2px 2px 12px rgba(0,0,0,.4);}
.gold-accent{color:var(--gold);}
.hero-sub{font-size:1.15rem;color:rgba(255,255,255,.78);font-weight:300;letter-spacing:.5px;}
.gold-bar{width:70px;height:3px;background:linear-gradient(90deg,var(--gold),var(--dark-gold));margin:20px auto;}
.scroll-hint{position:absolute;bottom:36px;left:50%;transform:translateX(-50%);color:rgba(255,255,255,.45);font-size:1.3rem;animation:bob 2.2s infinite;}
@keyframes bob{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(9px)}}

/* ── Booking Bar ── */
.booking-bar{background:#fff;border-radius:18px;padding:26px 30px;box-shadow:0 18px 56px rgba(0,0,0,.16);margin-top:-56px;position:relative;z-index:10;}
.bbar-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:6px;display:block;}
.form-control,.form-select{border:2px solid #ede8dc;border-radius:10px;padding:11px 14px;font-family:'Jost',sans-serif;font-size:.92rem;}
.form-control:focus,.form-select:focus{border-color:var(--gold);box-shadow:none;}
.btn-search{background:var(--navy);color:#fff;border:none;padding:13px;border-radius:12px;font-weight:700;width:100%;font-size:.88rem;letter-spacing:.5px;cursor:pointer;transition:all .3s;}
.btn-search:hover{background:var(--gold);}

/* ── Section Helpers ── */
.section-label{font-size:.72rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:var(--gold);}
.section-title{text-align:center;margin-bottom:56px;}
.section-title h2{font-size:clamp(2.2rem,4vw,3.2rem);color:var(--navy);}

/* ── Feature Cards ── */
.feature-card{text-align:center;padding:38px 24px;background:#fff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,.06);height:100%;transition:all .3s;}
.feature-card:hover{transform:translateY(-8px);box-shadow:0 16px 40px rgba(0,0,0,.12);}
.feat-icon{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--dark-gold));display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:1.7rem;color:#fff;box-shadow:0 8px 22px rgba(201,168,76,.35);}

/* ── Room Cards ── */
.room-card{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 6px 24px rgba(0,0,0,.08);height:100%;transition:all .35s;}
.room-card:hover{transform:translateY(-8px);box-shadow:0 18px 50px rgba(0,0,0,.14);}
.room-img{height:250px;object-fit:cover;width:100%;}
.price-badge{position:absolute;top:16px;right:16px;background:var(--gold);color:#fff;padding:6px 16px;border-radius:20px;font-weight:700;font-size:.88rem;}
.amenity-tag{display:inline-block;background:var(--light);border-radius:18px;padding:4px 12px;font-size:.75rem;margin:3px;}
.btn-book-room{background:var(--gold);color:#fff;border:none;padding:12px 28px;border-radius:25px;font-weight:700;font-size:.85rem;cursor:pointer;transition:all .3s;text-decoration:none;display:inline-block;width:100%;text-align:center;}
.btn-book-room:hover{background:var(--dark-gold);color:#fff;}

/* ── Services ── */
.services-section{background:var(--navy);padding:80px 0;}
.service-box{background:rgba(255,255,255,.06);border:1px solid rgba(201,168,76,.18);border-radius:14px;padding:32px 22px;text-align:center;transition:all .3s;height:100%;}
.service-box:hover{background:rgba(201,168,76,.1);border-color:var(--gold);}

/* ── CTA ── */
.cta-section{background:linear-gradient(rgba(7,14,22,.75),rgba(7,14,22,.75)),url('https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=1920') center/cover fixed;padding:100px 0;text-align:center;color:#fff;}

/* ── Footer ── */
footer{background:#070E16;color:#fff;padding:60px 0 24px;}
footer h5{font-family:'Cormorant Garamond',serif;color:var(--gold);font-size:1.3rem;margin-bottom:16px;}
footer a{color:rgba(255,255,255,.55);text-decoration:none;transition:color .3s;}
footer a:hover{color:var(--gold);}
.footer-bottom{border-top:1px solid rgba(255,255,255,.08);margin-top:40px;padding-top:20px;color:rgba(255,255,255,.35);font-size:.82rem;}

/* ── Testimonials ── */
.testimonial-card{background:#fff;border-radius:16px;padding:30px;box-shadow:0 4px 20px rgba(0,0,0,.07);height:100%;}
.stars{color:var(--gold);font-size:1rem;margin-bottom:12px;}

/* ── Dropdown ── */
.dropdown-menu{border-radius:12px;border:none;box-shadow:0 8px 32px rgba(0,0,0,.12);padding:8px;}
.dropdown-item{border-radius:8px;padding:9px 16px;font-size:.88rem;}
.dropdown-item:hover{background:var(--light);}
</style>
</head>
<body>

<!-- ══ NAVBAR ══════════════════════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg" id="mainNav">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="fas fa-gem me-2"></i><?=SITE_NAME?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavBar"
      style="border-color:rgba(255,255,255,.3);"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNavBar">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="rooms.php">Rooms</a></li>
        <li class="nav-item"><a class="nav-link" href="dining.php">Dining</a></li>
        <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
      </ul>
      <ul class="navbar-nav align-items-center gap-2">
        <?php if (isLoggedIn() || isAdmin()): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"
            style="color:var(--gold)!important;font-weight:600;">
            <i class="fas fa-user-circle me-1"></i><?=htmlspecialchars(getDisplayName())?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php if (isLoggedIn()): ?>
            <li><a class="dropdown-item" href="mybookings.php"><i class="fas fa-calendar-check me-2 text-primary"></i>My Bookings</a></li>
            <li><a class="dropdown-item" href="mybills.php"><i class="fas fa-receipt me-2 text-success"></i>My Bills</a></li>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2 text-warning"></i>Admin Panel</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
        <li class="nav-item"><a class="btn-outline-gold me-1" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
        <li class="nav-item"><a class="btn-gold" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- ══ HERO ═══════════════════════════════════════════════════════════ -->
<section class="hero">
  <div style="max-width:760px;padding:0 20px;">
    <div class="section-label mb-3">&#9670; &nbsp; Royal Palace Hotel &nbsp; &#9670;</div>
    <h1>Welcome to<br><span class="gold-accent">Luxury</span></h1>
    <div class="gold-bar"></div>
    <p class="hero-sub mb-5">Experience the pinnacle of elegance — where every detail is crafted to perfection</p>
    <a href="rooms.php" class="btn-gold me-3" style="padding:14px 36px;font-size:.95rem;border-radius:30px;">
      <i class="fas fa-key me-2"></i>Book Your Stay
    </a>
    <a href="dining.php" style="color:rgba(255,255,255,.75);font-size:.9rem;text-decoration:none;border-bottom:1px solid rgba(255,255,255,.35);padding-bottom:2px;">
      Explore Dining
    </a>
  </div>
  <div class="scroll-hint"><i class="fas fa-chevron-down"></i></div>
</section>

<!-- ══ BOOKING BAR ════════════════════════════════════════════════════ -->
<div class="container my-5">
  <div class="booking-bar">
    <form action="book_room.php" method="GET">
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <span class="bbar-label"><i class="fas fa-calendar-alt me-1" style="color:var(--gold)"></i>Check-in</span>
          <input type="date" class="form-control" name="check_in" id="ci" required>
        </div>
        <div class="col-md-3">
          <span class="bbar-label"><i class="fas fa-calendar-check me-1" style="color:var(--gold)"></i>Check-out</span>
          <input type="date" class="form-control" name="check_out" id="co" required>
        </div>
        <div class="col-md-3">
          <span class="bbar-label"><i class="fas fa-users me-1" style="color:var(--gold)"></i>Guests</span>
          <select class="form-select" name="guests">
            <?php for ($g=1;$g<=4;$g++) echo "<option value='$g'>$g Guest".($g>1?'s':'')."</option>"; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn-search"><i class="fas fa-search me-2"></i>Search Rooms</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ══ WHY US ════════════════════════════════════════════════════════ -->
<section class="py-5" style="background:var(--light);">
  <div class="container">
    <div class="section-title">
      <div class="section-label">Why Choose Us</div>
      <h2 class="mt-2">The Royal Experience</h2>
      <div class="gold-bar"></div>
    </div>
    <div class="row g-4">
      <?php
      $feats=[
        ['fas fa-crown','Luxury Rooms','Elegantly appointed rooms with premium amenities and world-class service'],
        ['fas fa-utensils','Fine Dining','Multi-cuisine restaurant with dishes curated by award-winning chefs'],
        ['fas fa-glass-cheers','Grand Events','Spectacular venues for weddings, corporate events and celebrations'],
        ['fas fa-concierge-bell','24/7 Service','Round-the-clock personalized concierge for your every need'],
      ];
      foreach ($feats as $f): ?>
      <div class="col-md-6 col-lg-3">
        <div class="feature-card">
          <div class="feat-icon"><i class="<?=$f[0]?>"></i></div>
          <h5 style="font-size:1.3rem;margin-bottom:10px;"><?=$f[1]?></h5>
          <p style="color:var(--muted);font-size:.88rem;line-height:1.7;"><?=$f[2]?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ ROOMS ═════════════════════════════════════════════════════════ -->
<section class="py-5">
  <div class="container">
    <div class="section-title">
      <div class="section-label">Accommodations</div>
      <h2 class="mt-2">Rooms & Suites</h2>
      <div class="gold-bar"></div>
      <p style="color:var(--muted);max-width:520px;margin:0 auto;">From intimate singles to lavish royal suites — every room tells a story of luxury</p>
    </div>
    <div class="row g-4">
    <?php
    $rimgs=[
      'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=700',
      'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=700',
      'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=700',
      'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=700',
    ];
    $ri=0;
    while ($rt=mysqli_fetch_assoc($room_types)):
      $amen = array_slice(explode(',',$rt['amenities']??''),0,3);
    ?>
    <div class="col-md-6 col-lg-3">
      <div class="room-card">
        <div style="position:relative;overflow:hidden;">
          <img src="<?=$rimgs[$ri%4]?>" class="room-img" alt="<?=htmlspecialchars($rt['type_name'])?>">
          <div class="price-badge"><?=formatPrice($rt['base_price'])?>/night</div>
          <div style="position:absolute;inset:0;background:linear-gradient(transparent 55%,rgba(0,0,0,.6));"></div>
          <div style="position:absolute;bottom:12px;left:14px;color:rgba(255,255,255,.75);font-size:.75rem;">
            <i class="fas fa-users me-1"></i>Max <?=$rt['max_occupancy']?> guests
          </div>
        </div>
        <div style="padding:22px;">
          <h5 style="font-size:1.35rem;margin-bottom:8px;"><?=htmlspecialchars($rt['type_name'])?></h5>
          <p style="color:var(--muted);font-size:.84rem;margin-bottom:14px;line-height:1.65;"><?=htmlspecialchars(substr($rt['description']??'',0,80))?>...</p>
          <div class="mb-3">
            <?php foreach($amen as $a): ?>
            <span class="amenity-tag"><i class="fas fa-check-circle me-1" style="color:var(--gold)"></i><?=trim(htmlspecialchars($a))?></span>
            <?php endforeach; ?>
          </div>
          <?php if ($rt['avail']>0): ?>
          <a href="<?=isLoggedIn()?'room_booking_form.php?room_type='.$rt['room_type_id']:'login.php'?>" class="btn-book-room">
            <?=isLoggedIn()?'<i class="fas fa-bed me-2"></i>Book Now':'<i class="fas fa-sign-in-alt me-2"></i>Login to Book'?>
          </a>
          <small style="display:block;text-align:center;margin-top:8px;color:#27ae60;font-size:.78rem;"><i class="fas fa-circle me-1" style="font-size:.5rem;"></i><?=$rt['avail']?> room<?=$rt['avail']>1?'s':''?> available</small>
          <?php else: ?>
          <button class="btn-book-room" style="background:#aaa;cursor:not-allowed;" disabled>Not Available</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $ri++; endwhile; ?>
    </div>
    <div class="text-center mt-5">
      <a href="rooms.php" class="btn-outline-gold" style="padding:13px 36px;font-size:.9rem;border-radius:30px;">View All Rooms &amp; Suites <i class="fas fa-arrow-right ms-2"></i></a>
    </div>
  </div>
</section>

<!-- ══ DINING PREVIEW ════════════════════════════════════════════════ -->
<section class="py-5" style="background:var(--light);">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <div style="position:relative;">
          <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=800" alt="Dining" style="border-radius:20px;width:100%;height:420px;object-fit:cover;box-shadow:0 16px 50px rgba(0,0,0,.16);">
          <div style="position:absolute;bottom:-20px;right:-20px;background:var(--gold);color:#fff;border-radius:16px;padding:20px 24px;text-align:center;box-shadow:0 8px 24px rgba(201,168,76,.4);">
            <div style="font-family:'Cormorant Garamond',serif;font-size:2.2rem;font-weight:700;">50+</div>
            <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:1px;">Dishes</div>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="section-label">Fine Dining</div>
        <h2 class="mt-2" style="font-size:clamp(2rem,4vw,3rem);color:var(--navy);">A Culinary Journey<br>Like No Other</h2>
        <div class="gold-bar" style="margin-left:0;"></div>
        <p style="color:var(--muted);font-size:.95rem;line-height:1.8;margin-bottom:28px;">From aromatic Chinese delights to hearty Punjabi classics, crispy South Indian favourites, rich gravies, refreshing milkshakes and fresh cut fruits — our kitchen celebrates every cuisine.</p>
        <div class="row g-3 mb-4">
          <?php foreach(['Chinese Delights','Punjabi Specials','South Indian','Gravies & Curries','Milkshakes & Smoothies'] as $cuisine): ?>
          <div class="col-6"><div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-check-circle" style="color:var(--gold);"></i><span style="font-size:.88rem;font-weight:600;"><?=$cuisine?></span></div></div>
          <?php endforeach; ?>
        </div>
        <a href="dining.php" class="btn-gold" style="padding:13px 32px;font-size:.9rem;border-radius:30px;"><i class="fas fa-utensils me-2"></i>Explore Menu</a>
      </div>
    </div>
  </div>
</section>

<!-- ══ SERVICES ══════════════════════════════════════════════════════ -->
<section class="services-section">
  <div class="container">
    <div class="section-title" style="color:#fff;">
      <div class="section-label">What We Offer</div>
      <h2 class="mt-2" style="color:#fff;">Premium Hotel Services</h2>
      <div class="gold-bar"></div>
    </div>
    <div class="row g-4">
    <?php
    $svcs=[
      ['fas fa-wifi','High-Speed WiFi','Complimentary throughout'],
      ['fas fa-swimming-pool','Swimming Pool','Luxury pool with service'],
      ['fas fa-spa','Spa & Wellness','Rejuvenating treatments'],
      ['fas fa-dumbbell','Fitness Centre','24/7 gym access'],
      ['fas fa-car','Valet Parking','Secure valet service'],
      ['fas fa-shuttle-van','Airport Transfer','Complimentary pickup'],
    ];
    foreach ($svcs as $s): ?>
    <div class="col-md-4 col-lg-2 col-6">
      <div class="service-box">
        <i class="<?=$s[0]?> fa-2x mb-3" style="color:var(--gold)"></i>
        <h6 style="color:#fff;font-size:.9rem;margin-bottom:6px;"><?=$s[1]?></h6>
        <p style="color:rgba(255,255,255,.45);font-size:.78rem;"><?=$s[2]?></p>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ TESTIMONIALS ═══════════════════════════════════════════════════ -->
<section class="py-5">
  <div class="container">
    <div class="section-title">
      <div class="section-label">Guest Reviews</div>
      <h2 class="mt-2">What Our Guests Say</h2>
      <div class="gold-bar"></div>
    </div>
    <div class="row g-4">
    <?php
    $reviews=[
      ['Arjun Mehta','Mumbai','The Royal Suite was breathtaking. Service exceeded every expectation. Will return!','5'],
      ['Priya Sharma','Delhi','The dining experience was extraordinary. Every dish was a masterpiece of flavour.','5'],
      ['Rahul Patel','Bangalore','Hosted our wedding in the Garden Lawn. The team made it absolutely magical.','5'],
    ];
    foreach ($reviews as $r): ?>
    <div class="col-md-4">
      <div class="testimonial-card">
        <div class="stars"><?=str_repeat('&#9733;',$r[3])?></div>
        <p style="color:var(--muted);font-size:.9rem;line-height:1.7;margin-bottom:18px;font-style:italic;">"<?=$r[2]?>"</p>
        <div style="display:flex;align-items:center;gap:12px;">
          <div style="width:44px;height:44px;border-radius:50%;background:var(--gold);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.1rem;"><?=substr($r[0],0,1)?></div>
          <div><div style="font-weight:700;font-size:.92rem;"><?=$r[0]?></div><div style="font-size:.78rem;color:var(--muted);"><?=$r[1]?></div></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ CTA ════════════════════════════════════════════════════════════ -->
<section class="cta-section">
  <div class="container">
    <div class="section-label mb-3">&#9670; Plan Your Visit &#9670;</div>
    <h2 style="font-size:clamp(2.2rem,5vw,3.8rem);margin-bottom:18px;">Ready for an Unforgettable Stay?</h2>
    <div class="gold-bar mb-4"></div>
    <p style="color:rgba(255,255,255,.72);font-size:1.05rem;margin-bottom:40px;">Book your room, savour our dining, or plan a grand celebration today</p>
    <a href="rooms.php" class="btn-gold me-3" style="padding:14px 36px;font-size:.95rem;border-radius:30px;"><i class="fas fa-calendar-alt me-2"></i>Reserve Now</a>
    <a href="events.php" class="btn-outline-gold" style="padding:13px 32px;font-size:.9rem;border-radius:30px;"><i class="fas fa-glass-cheers me-2"></i>Book Event</a>
  </div>
</section>

<!-- ══ FOOTER ═════════════════════════════════════════════════════════ -->
<footer>
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <h5><i class="fas fa-gem me-2"></i><?=SITE_NAME?></h5>
        <p style="color:rgba(255,255,255,.45);font-size:.88rem;line-height:1.8;margin-bottom:18px;">Experience the epitome of luxury hospitality, where every moment is crafted to perfection.</p>
        <div class="d-flex gap-3">
          <?php foreach(['facebook-f','instagram','twitter','linkedin-in'] as $sn): ?>
          <a href="#" style="width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:.82rem;"><i class="fab fa-<?=$sn?>"></i></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-2 col-6">
        <h5 style="font-size:1rem;">Quick Links</h5>
        <ul class="list-unstyled" style="font-size:.88rem;">
          <?php foreach([['index.php','Home'],['book_room.php','Rooms'],['dining.php','Dining'],['banquet.php','Events']] as $l): ?>
          <li class="mb-2"><a href="<?=$l[0]?>"><?=$l[1]?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="col-lg-3 col-6">
        <h5 style="font-size:1rem;">Guest Services</h5>
        <ul class="list-unstyled" style="font-size:.88rem;">
          <?php foreach(['Room Service','Spa & Wellness','Airport Transfer','Concierge'] as $s): ?>
          <li class="mb-2"><a href="#"><?=$s?></a></li>
          <?php endforeach; ?>
          <?php if (isAdmin()): ?><li class="mb-2"><a href="admin/dashboard.php" style="color:var(--gold);">Admin Panel</a></li><?php endif; ?>
        </ul>
      </div>
      <div class="col-lg-3">
        <h5 style="font-size:1rem;">Contact Us</h5>
        <ul class="list-unstyled" style="font-size:.88rem;color:rgba(255,255,255,.45);">
          <li class="mb-2"><i class="fas fa-map-marker-alt me-2" style="color:var(--gold)"></i>123 Palace Road, City</li>
          <li class="mb-2"><i class="fas fa-phone me-2" style="color:var(--gold)"></i>+91 98765 43210</li>
          <li class="mb-2"><i class="fas fa-envelope me-2" style="color:var(--gold)"></i>stay@royalpalace.com</li>
          <li class="mb-2"><i class="fas fa-clock me-2" style="color:var(--gold)"></i>24/7 Front Desk</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom text-center">&copy; <?=date('Y')?> <?=SITE_NAME?>. All rights reserved.</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.addEventListener('scroll',()=>{
  document.getElementById('mainNav').classList.toggle('scrolled',window.scrollY>60);
});
const td=new Date().toISOString().split('T')[0];
document.getElementById('ci').setAttribute('min',td);
document.getElementById('ci').addEventListener('change',function(){
  document.getElementById('co').setAttribute('min',this.value);
});
</script>
</body></html>