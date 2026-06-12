<?php
// ============================================================
// login.php — User & Admin Login
//
// BUGS FIXED IN THIS VERSION:
// 1. WRONG CHECK ORDER: isLoggedIn() ran before isAdmin() —
//    if user_id was set, it short-circuited and never checked admin_id.
//    Fixed: check isAdmin() FIRST (most specific), then isLoggedIn().
//
// 2. SESSION CONTAMINATION: After admin login, admin_id stayed in session.
//    When a user then logged in (same browser), session_regenerate_id() kept
//    the old admin_id. Next visit to login.php → isAdmin()=true → admin dashboard.
//    Fixed: user login explicitly UNSETS admin keys; admin login UNSETS user keys.
//
// 3. LOGOUT HOLE: root logout.php only cleared admin keys, leaving user_id set.
//    Fixed in logout.php — now clears ALL session data.
//
// 4. CRLF line endings (Windows) → converted to LF.
// ============================================================
require_once 'config.php';   // config.php handles session_set_cookie_params + session_start

// ── Already logged in: redirect away from login page ─────────
// COMMENTED OUT: allow login page to be visible even if logged in to switch roles
// if (isAdmin())    { header('Location: admin/dashboard.php'); exit(); }
// if (isLoggedIn()) { header('Location: index.php');           exit(); }

$error  = '';
$notice = '';
if (isset($_SESSION['success']))              { $notice = $_SESSION['success']; unset($_SESSION['success']); }
if (isset($_SESSION['redirect_after_login'])) { $notice = $notice ?: 'Please login to continue.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role  = trim($_POST['login_role'] ?? 'user');
    $email = sanitize($_POST['email']  ?? '');
    $pass  = $_POST['password']        ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Please enter your email / username and password.';

    } elseif ($role === 'admin') {
        // ── Admin login ──────────────────────────────────────
        $hp  = md5($pass);
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM admin
             WHERE (username = '$email' OR email = '$email')
               AND password = '$hp'
             LIMIT 1"));
        if ($row) {
            // FIX: clear any existing USER session data before setting admin keys
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);

            $_SESSION['admin_id']   = (int)$row['admin_id'];
            $_SESSION['admin_name'] = $row['full_name'];
            session_regenerate_id(true);
            header('Location: admin/dashboard.php');
            exit();
        }
        $error = 'Invalid admin credentials. Default: admin / admin123';

    } else {
        // ── User login ───────────────────────────────────────
        $hp  = md5($pass);
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users
             WHERE email = '$email' AND password = '$hp'
             LIMIT 1"));
        if ($row) {
            // FIX: clear any existing ADMIN session data before setting user keys
            unset($_SESSION['admin_id'], $_SESSION['admin_name']);

            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            $_SESSION['user_id']    = (int)$row['user_id'];
            $_SESSION['user_name']  = $row['full_name'];
            $_SESSION['user_email'] = $row['email'];
            session_regenerate_id(true);
            $go = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header("Location: $go");
            exit();
        }
        $error = 'Incorrect email or password.';
    }
}

$pre = $_POST['login_role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;min-height:100vh;display:flex;align-items:center;
     justify-content:center;padding:20px;
     background:linear-gradient(135deg,#0D1B2A 0%,#1a3a5c 100%);}
h1,h2,h3{font-family:'Cormorant Garamond',serif;}
.lcard{background:#fff;border-radius:24px;overflow:hidden;width:100%;max-width:980px;
       box-shadow:0 30px 80px rgba(0,0,0,.45);display:flex;}
.lside{width:380px;flex-shrink:0;
       background:linear-gradient(rgba(13,27,42,.73),rgba(13,27,42,.73)),
       url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=900') center/cover;
       display:flex;flex-direction:column;align-items:center;justify-content:center;
       padding:48px 36px;text-align:center;color:#fff;}
.lside h2{font-size:2rem;color:#C9A84C;margin-bottom:8px;}
.lside-bar{width:40px;height:2px;background:#C9A84C;margin:10px auto 16px;}
.feat{display:flex;align-items:center;gap:10px;padding:5px 0;
      color:rgba(255,255,255,.7);font-size:.84rem;text-align:left;}
.feat i{color:#C9A84C;width:14px;}
.lform{flex:1;padding:48px 44px;}
.lform h2{font-size:2.2rem;color:#0D1B2A;}
.gold-bar{width:50px;height:3px;background:#C9A84C;margin:10px 0 22px;}

/* Role selector */
.role-title{font-size:.72rem;font-weight:700;text-transform:uppercase;
            letter-spacing:1.5px;color:#7a7a7a;margin-bottom:12px;display:block;}
.role-opts{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:22px;}
.role-opt{position:relative;}
.role-opt input[type="radio"]{position:absolute;opacity:0;width:100%;height:100%;cursor:pointer;z-index:2;}
.role-label{display:flex;align-items:center;gap:10px;padding:14px 16px;
            border:2px solid #ede8dc;border-radius:14px;cursor:pointer;
            transition:all .2s;background:#fafaf8;}
.role-label i{font-size:1.3rem;color:#bbb;transition:color .2s;}
.role-label .rt strong{display:block;font-size:.88rem;font-weight:700;color:#0D1B2A;}
.role-label .rt small{font-size:.73rem;color:#7a7a7a;}
.role-opt input:checked + .role-label{border-color:#C9A84C;background:rgba(201,168,76,.08);}
.role-opt input:checked + .role-label .u-ic{color:#C9A84C;}
.role-opt.admin-opt input:checked + .role-label{border-color:#0D1B2A;background:rgba(13,27,42,.05);}
.role-opt.admin-opt input:checked + .role-label .a-ic{color:#0D1B2A;}

/* Fields */
.field{position:relative;margin-bottom:16px;}
.field .fi{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#bbb;pointer-events:none;}
.field input{width:100%;border:2px solid #ede8dc;border-radius:12px;
             padding:12px 14px 12px 42px;font-family:'Jost',sans-serif;
             font-size:.93rem;outline:none;transition:border-color .2s;}
.field input:focus{border-color:#C9A84C;box-shadow:0 0 0 3px rgba(201,168,76,.12);}

/* Buttons */
.lbtn{width:100%;padding:13px;border:none;border-radius:12px;font-family:'Jost',sans-serif;
      font-size:1rem;font-weight:700;cursor:pointer;transition:all .3s;margin-top:4px;}
.u-btn{background:#C9A84C;color:#fff;}
.u-btn:hover{background:#A8872E;transform:translateY(-2px);}
.a-btn{background:#0D1B2A;color:#C9A84C;}
.a-btn:hover{background:#1E3A5C;transform:translateY(-2px);}

/* Alerts */
.err{background:#f8d7da;border-left:4px solid #721c24;color:#721c24;
     border-radius:10px;padding:12px 16px;margin-bottom:14px;font-size:.88rem;}
.inf{background:#cce5ff;border-left:4px solid #004085;color:#004085;
     border-radius:10px;padding:12px 16px;margin-bottom:14px;font-size:.88rem;}
.hint-box{background:#0d1b2a;color:rgba(255,255,255,.7);border-radius:10px;
          padding:11px 16px;margin-top:12px;font-size:.82rem;text-align:center;}
.hint-box strong{color:#C9A84C;}
.role-info{background:#f8f7f4;border-radius:10px;padding:12px 16px;margin-top:14px;font-size:.8rem;}
.links{display:flex;justify-content:space-between;margin-top:14px;font-size:.86rem;flex-wrap:wrap;gap:6px;}
.links a{color:#C9A84C;font-weight:700;text-decoration:none;}

@media(max-width:767px){
    .lcard{flex-direction:column;}
    .lside{width:100%;padding:28px 24px;min-height:160px;}
    .lform{padding:28px 24px;}
}
</style>
</head>
<body>
<div class="lcard">

  <!-- Left panel -->
  <div class="lside">
    <i class="fas fa-gem fa-3x mb-3" style="color:#C9A84C;"></i>
    <h2><?= SITE_NAME ?></h2>
    <div class="lside-bar"></div>
    <p style="color:rgba(255,255,255,.6);font-size:.88rem;line-height:1.7;margin-bottom:20px;">
      Sign in to access all hotel features.
    </p>
    <?php foreach ([
        ['fas fa-user',        'User Login',  'Book rooms, order food, view bills'],
        ['fas fa-user-shield', 'Admin Login', 'Manage rooms, bookings & menu'],
    ] as $f): ?>
    <div class="feat">
      <i class="<?= $f[0] ?>"></i>
      <div>
        <strong style="color:#fff;display:block;font-size:.82rem;"><?= $f[1] ?></strong>
        <span style="font-size:.75rem;"><?= $f[2] ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Right panel -->
  <div class="lform">
    <h2>Welcome Back</h2>
    <div class="gold-bar"></div>

    <?php if ($error): ?>
    <div class="err">
      <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
      <?php if (str_contains($error, 'admin')): ?>
      &nbsp;<strong>(admin / admin123)</strong>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($notice): ?>
    <div class="inf"><i class="fas fa-info-circle me-2"></i><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <!-- Login As: ( ) User  ( ) Admin -->
    <span class="role-title"><i class="fas fa-user-circle me-1"></i>Login As:</span>

    <form method="POST" id="lf" autocomplete="on">
      <input type="hidden" name="login_role" id="loginRoleHidden" value="<?= htmlspecialchars($pre) ?>">

      <div class="role-opts">
        <!-- User option -->
        <div class="role-opt">
          <input type="radio" name="login_role" id="rUser" value="user"
                 <?= $pre !== 'admin' ? 'checked' : '' ?> onchange="setRole('user')">
          <label class="role-label" for="rUser">
            <i class="fas fa-user fa-lg u-ic"></i>
            <div class="rt"><strong>User</strong><small>Book rooms &amp; dining</small></div>
          </label>
        </div>
        <!-- Admin option -->
        <div class="role-opt admin-opt">
          <input type="radio" name="login_role" id="rAdmin" value="admin"
                 <?= $pre === 'admin' ? 'checked' : '' ?> onchange="setRole('admin')">
          <label class="role-label" for="rAdmin">
            <i class="fas fa-user-shield fa-lg a-ic"></i>
            <div class="rt"><strong>Admin</strong><small>Manage the hotel</small></div>
          </label>
        </div>
      </div>

      <div class="field">
        <i class="fas fa-envelope fi"></i>
        <input type="text" name="email" id="emailIn"
               placeholder="<?= $pre === 'admin' ? 'Username or email' : 'Your email address' ?>"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               autocomplete="username" required>
      </div>
      <div class="field">
        <i class="fas fa-lock fi"></i>
        <input type="password" name="password" placeholder="Password"
               autocomplete="current-password" required>
      </div>

      <button type="submit"
              class="lbtn <?= $pre === 'admin' ? 'a-btn' : 'u-btn' ?>" id="lbtn">
        <i class="fas fa-sign-in-alt me-2"></i>
        <span id="lbtxt"><?= $pre === 'admin' ? 'Sign In as Admin' : 'Sign In as User' ?></span>
      </button>
    </form>

    <!-- Admin credentials hint -->
    <div class="hint-box" id="adminHint"
         style="<?= $pre === 'admin' ? '' : 'display:none;' ?>">
      Default: <strong>admin</strong> / <strong>admin123</strong>
    </div>

    <!-- Role description -->
    <div class="role-info">
      <div id="userInfo" style="<?= $pre === 'admin' ? 'display:none;' : '' ?>">
        <strong style="color:#0D1B2A;">User can:</strong>
        <span style="color:#7a7a7a;">
          Book rooms · Order food · Book events · View bills &amp; history
        </span>
      </div>
      <div id="adminInfo" style="<?= $pre !== 'admin' ? 'display:none;' : '' ?>">
        <strong style="color:#0D1B2A;">Admin can:</strong>
        <span style="color:#7a7a7a;">
          Manage rooms · View all bookings · Manage menu · View all bills · Manage events
        </span>
      </div>
    </div>

    <div class="links">
      <span>No account? <a href="register.php">Register Now</a></span>
      <a href="index.php"><i class="fas fa-arrow-left me-1"></i>Back Home</a>
    </div>
  </div>

</div><!-- /.lcard -->

<script>
function setRole(r) {
    const admin = r === 'admin';
    document.getElementById('loginRoleHidden').value = r;
    document.getElementById('lbtn').className = 'lbtn ' + (admin ? 'a-btn' : 'u-btn');
    document.getElementById('lbtxt').textContent = admin ? 'Sign In as Admin' : 'Sign In as User';
    document.getElementById('adminHint').style.display = admin ? 'block' : 'none';
    document.getElementById('userInfo').style.display  = admin ? 'none'  : 'block';
    document.getElementById('adminInfo').style.display = admin ? 'block' : 'none';
    document.getElementById('emailIn').placeholder =
        admin ? 'Username or email' : 'Your email address';
}
// Sync on load
const ch = document.querySelector('input[name="login_role"]:checked');
if (ch) setRole(ch.value);
</script>
</body>
</html>