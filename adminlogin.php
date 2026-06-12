<?php
// ============================================================
// admin/login.php — Admin login page  (ALL BUGS FIXED)
//
// BUGS FIXED:
// 1. session_start() was called BEFORE require_once '../config.php'
//    config.php calls session_set_cookie_params() which MUST run
//    before session_start(). Old order: start → config (broke cookies).
//    Fixed order: config (sets params + starts session) → check admin_id.
// 2. CRLF line endings converted to LF.
// 3. Redundant/conflicting double session start eliminated.
// ============================================================

// CORRECT ORDER: config.php handles session_set_cookie_params + session_start
require_once '../config.php';

// Already logged in as admin — go directly to dashboard
if (isAdmin()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = sanitize($_POST['username'] ?? '');
    $pass = $_POST['password']          ?? '';

    if ($user === '' || $pass === '') {
        $error = 'Please fill in both fields.';
    } else {
        $hp  = md5($pass);
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM admin
             WHERE (username = '$user' OR email = '$user')
               AND password = '$hp'
             LIMIT 1"));
        if ($row) {
            // FIX: clear user session keys to prevent contamination
            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
            $_SESSION['admin_id']   = (int)$row['admin_id'];
            $_SESSION['admin_name'] = $row['full_name'];
            session_regenerate_id(true);
            header('Location: dashboard.php');
            exit();
        }
        $error = 'Invalid credentials. Default: admin / admin123';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{
    font-family:'Jost',sans-serif;min-height:100vh;
    display:flex;align-items:center;justify-content:center;
    padding:20px;background:linear-gradient(135deg,#0D1B2A 0%,#0a2540 100%);
}
h1,h2,h3{font-family:'Cormorant Garamond',serif;}

.card{
    background:#fff;border-radius:24px;overflow:hidden;
    width:100%;max-width:860px;
    box-shadow:0 30px 80px rgba(0,0,0,.5);
    display:flex;min-height:480px;
}

/* Left image side */
.side{
    width:340px;flex-shrink:0;
    background:
        linear-gradient(rgba(13,27,42,.82),rgba(13,27,42,.82)),
        url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=900') center/cover;
    display:flex;flex-direction:column;align-items:center;
    justify-content:center;padding:44px 32px;color:#fff;text-align:center;
}
.side h2{font-size:1.9rem;color:#C9A84C;margin-bottom:8px;}

/* Right form side */
.body{flex:1;padding:44px 40px;display:flex;flex-direction:column;justify-content:center;}
.body h2{font-size:2rem;color:#0D1B2A;}
.bar{width:48px;height:3px;background:#C9A84C;margin:10px 0 24px;}

.fi-wrap{position:relative;margin-bottom:16px;}
.fi-wrap .fi{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#bbb;}
.fi-wrap input{
    width:100%;border:2px solid #ede8dc;border-radius:12px;
    padding:12px 14px 12px 42px;font-family:'Jost',sans-serif;
    font-size:.93rem;outline:none;transition:border-color .2s;
}
.fi-wrap input:focus{border-color:#C9A84C;box-shadow:0 0 0 3px rgba(201,168,76,.12);}

.btn-sub{
    width:100%;padding:13px;border:none;border-radius:12px;
    background:#0D1B2A;color:#C9A84C;font-family:'Jost',sans-serif;
    font-size:1rem;font-weight:700;cursor:pointer;transition:all .3s;
}
.btn-sub:hover{background:#1E3A5C;transform:translateY(-2px);}

.hint{
    background:rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.3);
    border-radius:10px;padding:12px;text-align:center;
    margin-top:14px;font-size:.82rem;color:#7a7a7a;
}
.hint strong{color:#C9A84C;}

/* FIX: error uses htmlspecialchars in template */
.err{
    background:#f8d7da;color:#721c24;border-radius:10px;
    padding:12px 16px;margin-bottom:14px;font-size:.88rem;
    border-left:4px solid #721c24;
}

.links{display:flex;justify-content:space-between;margin-top:14px;font-size:.82rem;}
.links a{color:#C9A84C;text-decoration:none;}

@media(max-width:640px){
    .card{flex-direction:column;}
    .side{width:100%;min-height:130px;}
    .body{padding:28px 22px;}
}
</style>
</head>
<body>

<div class="card">

  <!-- Left panel -->
  <div class="side">
    <i class="fas fa-shield-alt fa-3x mb-3" style="color:#C9A84C;"></i>
    <h2><?= SITE_NAME ?></h2>
    <div style="width:36px;height:2px;background:#C9A84C;margin:10px auto 12px;"></div>
    <p style="color:rgba(255,255,255,.55);font-size:.85rem;">Admin Control Panel</p>
    <p style="color:rgba(255,255,255,.4);font-size:.82rem;margin-top:10px;line-height:1.6;">
      Manage rooms, bookings, dining, events and billing.
    </p>
  </div>

  <!-- Right panel -->
  <div class="body">
    <h2>
      <i class="fas fa-user-shield me-2" style="color:#C9A84C;font-size:1.3rem;"></i>
      Admin Login
    </h2>
    <div class="bar"></div>

    <!-- FIX: all error output through htmlspecialchars() -->
    <?php if ($error): ?>
    <div class="err">
      <i class="fas fa-exclamation-circle me-2"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
      <div class="fi-wrap">
        <i class="fas fa-user fi"></i>
        <input type="text" name="username"
               placeholder="Username or email"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               autocomplete="username" required>
      </div>
      <div class="fi-wrap">
        <i class="fas fa-lock fi"></i>
        <input type="password" name="password"
               placeholder="Password"
               autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn-sub">
        <i class="fas fa-sign-in-alt me-2"></i>Login to Admin Panel
      </button>
    </form>

    <div class="hint">
      Default: <strong>admin</strong> / <strong>admin123</strong>
    </div>

    <div class="links">
      <a href="../login.php">
        <i class="fas fa-user me-1"></i>User Login
      </a>
      <a href="../index.php">
        <i class="fas fa-home me-1"></i>Back to Website
      </a>
    </div>
  </div>

</div>

</body>
</html>