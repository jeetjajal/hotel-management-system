<?php
require_once 'config.php';
if (isLoggedIn()) redirect('index.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name  = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $addr  = sanitize($_POST['address']??'');
    $pass  = $_POST['password'];
    $cpass = $_POST['confirm_password'];
    if ($pass !== $cpass) { $error='Passwords do not match.'; }
    elseif (strlen($pass)<6) { $error='Password must be at least 6 characters.'; }
    else {
        $chk = mysqli_fetch_assoc(mysqli_query($conn,"SELECT user_id FROM users WHERE email='$email'"));
        if ($chk) { $error='Email already registered. Please login.'; }
        else {
            $hp = md5($pass);
            $ok = mysqli_query($conn,"INSERT INTO users(full_name,email,phone,password,address) VALUES('$name','$email','$phone','$hp','$addr')");
            if ($ok) { $_SESSION['success']='Account created! Please login.'; redirect('login.php'); }
            else { $error='Registration failed. '.mysqli_error($conn); }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register | <?=SITE_NAME?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Jost',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:linear-gradient(135deg,#0D1B2A 0%,#1E3A5C 100%);}
.auth-card{background:#fff;border-radius:24px;overflow:hidden;width:100%;max-width:960px;box-shadow:0 30px 80px rgba(0,0,0,.4);margin:30px auto;}
.auth-side{background:linear-gradient(rgba(13,27,42,.72),rgba(13,27,42,.72)),url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=900') center/cover;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;text-align:center;padding:50px 40px;}
.auth-side h2{font-family:'Cormorant Garamond',serif;font-size:2.6rem;color:#C9A84C;margin-bottom:14px;}
.auth-body{padding:44px 44px;}
.auth-body h2{font-family:'Cormorant Garamond',serif;font-size:2.2rem;color:#0D1B2A;margin-bottom:6px;}
.gold-line{width:55px;height:3px;background:#C9A84C;margin:12px 0 24px;}
.form-control{border:2px solid #ede8dc;border-radius:12px;padding:12px 16px;font-family:'Jost',sans-serif;width:100%;font-size:.93rem;}
.form-control:focus{outline:none;border-color:#C9A84C;}
.mb3{margin-bottom:14px;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.btn-auth{background:#C9A84C;color:#fff;border:none;padding:14px;border-radius:12px;font-size:1rem;font-weight:700;width:100%;cursor:pointer;transition:all .3s;margin-top:6px;}
.btn-auth:hover{background:#A8872E;}
.alt-link{background:#fafaf7;border-radius:12px;padding:14px;text-align:center;margin-top:16px;font-size:.88rem;}
.alt-link a{color:#C9A84C;font-weight:700;text-decoration:none;}
.back-link{text-align:center;margin-top:12px;font-size:.82rem;}
.back-link a{color:#C9A84C;text-decoration:none;}
.err{background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.88rem;}
</style>
</head><body>
<div class="auth-card">
  <div class="row g-0">
    <div class="col-md-5 d-none d-md-flex auth-side flex-column justify-content-center" style="min-height:640px;">
      <i class="fas fa-gem fa-3x mb-4" style="color:#C9A84C;"></i>
      <h2><?=SITE_NAME?></h2>
      <div style="width:40px;height:2px;background:#C9A84C;margin:14px auto;"></div>
      <p style="color:rgba(255,255,255,.65);font-size:.9rem;">Create your account to book rooms, order food, host events, and enjoy exclusive benefits.</p>
    </div>
    <div class="col-md-7 auth-body">
      <h2>Create Account</h2>
      <div class="gold-line"></div>
      <?php if ($error) echo "<div class='err'><i class='fas fa-exclamation-circle me-2'></i>$error</div>"; ?>
      <form method="POST">
        <div class="mb3"><input class="form-control" type="text" name="full_name" placeholder="Full Name *" required></div>
        <div class="row2 mb3">
          <input class="form-control" type="email" name="email" placeholder="Email Address *" required>
          <input class="form-control" type="tel" name="phone" placeholder="Phone Number *" required>
        </div>
        <div class="mb3"><input class="form-control" type="text" name="address" placeholder="Address (Optional)"></div>
        <div class="row2 mb3">
          <input class="form-control" type="password" name="password" placeholder="Password (min 6 chars) *" minlength="6" required>
          <input class="form-control" type="password" name="confirm_password" placeholder="Confirm Password *" required>
        </div>
        <button type="submit" class="btn-auth"><i class="fas fa-user-plus me-2"></i>Create Account</button>
      </form>
      <div class="alt-link">Already have an account? <a href="login.php">Login Here</a></div>
      <div class="back-link"><a href="index.php"><i class="fas fa-arrow-left me-1"></i>Back to Home</a></div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>